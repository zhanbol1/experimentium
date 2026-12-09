<?php

declare(strict_types=1);

namespace ChemLab\Rest;

use ChemLab\Groups\Comments;
use ChemLab\Groups\Groups;
use ChemLab\Quiz\Attempts;
use RuntimeException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Groups REST API under /wp-json/chemlab/v1 (PLAN.md section 5). Cookie auth with the
 * X-WP-Nonce header. Teacher routes need the chemlab_manage_groups capability AND
 * ownership of the group; another teacher's group answers 404, as if it didn't exist.
 */
final class GroupsController
{
    private const NS = 'chemlab/v1';

    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        $group = ['id' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint']];
        $name  = ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'validate_callback' => 'rest_validate_request_arg', 'sanitize_callback' => 'sanitize_text_field'];

        register_rest_route(self::NS, '/groups', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [self::class, 'listMine'],
                'permission_callback' => [self::class, 'isTeacher'],
            ],
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [self::class, 'create'],
                'permission_callback' => [self::class, 'isTeacher'],
                'args'                => ['name' => ['required' => true] + $name],
            ],
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [self::class, 'show'],
                'permission_callback' => [self::class, 'ownsGroup'],
                'args'                => $group,
            ],
            [
                'methods'             => 'PATCH',
                'callback'            => [self::class, 'update'],
                'permission_callback' => [self::class, 'ownsGroup'],
                'args'                => $group + ['name' => $name, 'invite_active' => ['type' => 'boolean']],
            ],
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)/invite/regenerate', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => static fn (WP_REST_Request $r): WP_REST_Response => new WP_REST_Response(Groups::regenerateCode((int) $r['id'])),
            'permission_callback' => [self::class, 'ownsGroup'],
            'args'                => $group,
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)/members/(?P<uid>\d+)', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [self::class, 'decide'],
                'permission_callback' => [self::class, 'ownsGroup'],
                'args'                => $group + [
                    'uid'    => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
                    'action' => ['type' => 'string', 'required' => true, 'enum' => ['accept', 'decline']],
                ],
            ],
            [
                'methods'             => WP_REST_Server::DELETABLE,
                'callback'            => [self::class, 'removeMember'],
                'permission_callback' => [self::class, 'ownsGroup'],
                'args'                => $group + ['uid' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint']],
            ],
        ]);

        // A teacher's private comment to one student about one quiz of the group; '' deletes it.
        $studentQuiz = $group + [
            'uid'  => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
            'quiz' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
        ];
        register_rest_route(self::NS, '/groups/(?P<id>\d+)/members/(?P<uid>\d+)/quizzes/(?P<quiz>\d+)/comment', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'comment'],
            'permission_callback' => [self::class, 'canReviewQuiz'],
            'args'                => $studentQuiz + [
                // validate_callback must be named: with a custom sanitize_callback, WordPress
                // otherwise skips the schema check, and maxLength isn't enforced.
                'comment' => ['type' => 'string', 'required' => true, 'maxLength' => Comments::MAX_LENGTH, 'validate_callback' => 'rest_validate_request_arg', 'sanitize_callback' => 'sanitize_textarea_field'],
            ],
        ]);

        // Allow (or take back) one retake: the student's next attempt replaces the saved result.
        register_rest_route(self::NS, '/groups/(?P<id>\d+)/members/(?P<uid>\d+)/quizzes/(?P<quiz>\d+)/retake', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'retake'],
            'permission_callback' => [self::class, 'canReviewQuiz'],
            'args'                => $studentQuiz + ['allow' => ['type' => 'boolean', 'required' => true]],
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)/results', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => static fn (WP_REST_Request $r): WP_REST_Response => new WP_REST_Response(Groups::results((int) $r['id'])),
            'permission_callback' => [self::class, 'ownsGroup'],
            'args'                => $group,
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)/items', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'addItem'],
            'permission_callback' => [self::class, 'ownsGroup'],
            'args'                => $group + ['lesson_id' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint']],
        ]);

        register_rest_route(self::NS, '/groups/(?P<id>\d+)/items/(?P<item>\d+)', [
            'methods'             => WP_REST_Server::DELETABLE,
            'callback'            => [self::class, 'removeItem'],
            'permission_callback' => [self::class, 'ownsGroup'],
            'args'                => $group + ['item' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint']],
        ]);

        register_rest_route(self::NS, '/join/(?P<code>[A-Za-z0-9-]{4,10})', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'join'],
            'permission_callback' => [self::class, 'canJoin'],
        ]);

        register_rest_route(self::NS, '/me/groups', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => static fn (): WP_REST_Response => new WP_REST_Response(Groups::forStudent(get_current_user_id())),
            'permission_callback' => static fn () => is_user_logged_in() ?: self::denied(401),
        ]);
    }

    // ------------------------------------------------------------------ permissions

    public static function isTeacher()
    {
        return current_user_can('chemlab_manage_groups') ?: self::denied(is_user_logged_in() ? 403 : 401);
    }

    public static function ownsGroup(WP_REST_Request $request)
    {
        $allowed = self::isTeacher();
        if ($allowed !== true) {
            return $allowed;
        }
        $group = Groups::find((int) $request['id']);
        if (! $group || $group['teacher_id'] !== get_current_user_id()) {
            return new WP_Error('chemlab_group_not_found', __('Group not found.', 'chemlab'), ['status' => 404]);
        }

        return true;
    }

    public static function canJoin()
    {
        return current_user_can('chemlab_join_groups') ?: self::denied(is_user_logged_in() ? 403 : 401);
    }

    /**
     * The group's teacher may review a quiz only for an approved member of the group and only
     * for a quiz of one of the group's lessons. Anything else answers 404.
     */
    public static function canReviewQuiz(WP_REST_Request $request)
    {
        $allowed = self::ownsGroup($request);
        if ($allowed !== true) {
            return $allowed;
        }
        $groupId = (int) $request['id'];
        $inGroup = in_array((int) $request['quiz'], array_column(Groups::items($groupId), 'quiz_id'), true);
        if (Groups::status($groupId, (int) $request['uid']) !== 'approved' || ! $inGroup) {
            return new WP_Error('chemlab_not_found', __('This student or quiz is not in the group.', 'chemlab'), ['status' => 404]);
        }

        return true;
    }

    private static function denied(int $status): WP_Error
    {
        $message = $status === 401 ? __('Please sign in first.', 'chemlab') : __('You are not allowed to do this.', 'chemlab');

        return new WP_Error('chemlab_forbidden', $message, ['status' => $status]);
    }

    // ------------------------------------------------------------------ callbacks

    public static function listMine(): WP_REST_Response
    {
        return new WP_REST_Response(Groups::forTeacher(get_current_user_id()));
    }

    public static function create(WP_REST_Request $request): WP_REST_Response
    {
        return new WP_REST_Response(Groups::create(get_current_user_id(), (string) $request['name']), 201);
    }

    public static function show(WP_REST_Request $request): WP_REST_Response
    {
        $id = (int) $request['id'];

        return new WP_REST_Response(Groups::find($id) + ['members' => Groups::members($id), 'lessons' => Groups::items($id)]);
    }

    public static function update(WP_REST_Request $request): WP_REST_Response
    {
        $fields = array_intersect_key($request->get_params(), ['name' => 1, 'invite_active' => 1]);

        return new WP_REST_Response(Groups::update((int) $request['id'], $fields));
    }

    public static function decide(WP_REST_Request $request)
    {
        try {
            Groups::decide((int) $request['id'], (int) $request['uid'], $request['action'] === 'accept' ? 'approved' : 'declined');
        } catch (RuntimeException $e) {
            return new WP_Error('chemlab_no_request', $e->getMessage(), ['status' => 404]);
        }

        return new WP_REST_Response(Groups::members((int) $request['id']));
    }

    public static function comment(WP_REST_Request $request): WP_REST_Response
    {
        $comment = trim((string) $request['comment']);
        Comments::set(get_current_user_id(), (int) $request['uid'], (int) $request['quiz'], $comment);

        return new WP_REST_Response(['comment' => $comment]);
    }

    public static function retake(WP_REST_Request $request)
    {
        $allow = (bool) $request['allow'];
        if (! Attempts::allowRetake((int) $request['uid'], (int) $request['quiz'], $allow)) {
            return new WP_Error('chemlab_no_attempt', __('The student hasn\'t taken this quiz yet, so there is nothing to retake.', 'chemlab'), ['status' => 400]);
        }

        return new WP_REST_Response(['retake_allowed' => $allow]);
    }

    public static function removeMember(WP_REST_Request $request)
    {
        return Groups::removeMember((int) $request['id'], (int) $request['uid'])
            ? new WP_REST_Response(['removed' => true])
            : new WP_Error('chemlab_not_member', __('This student is not in the group.', 'chemlab'), ['status' => 404]);
    }

    public static function addItem(WP_REST_Request $request)
    {
        try {
            return new WP_REST_Response(Groups::addItem((int) $request['id'], (int) $request['lesson_id'], get_current_user_id()), 201);
        } catch (RuntimeException $e) {
            return new WP_Error('chemlab_cannot_add', $e->getMessage(), ['status' => 400]);
        }
    }

    public static function removeItem(WP_REST_Request $request)
    {
        return Groups::removeItem((int) $request['id'], (int) $request['item'])
            ? new WP_REST_Response(['removed' => true])
            : new WP_Error('chemlab_item_not_found', __('This lesson is not in the group.', 'chemlab'), ['status' => 404]);
    }

    public static function join(WP_REST_Request $request)
    {
        $group = Groups::findByCode((string) $request['code']);
        if (! $group || ! $group['invite_active']) {
            return new WP_Error('chemlab_bad_invite', __('This invite link is not valid or has been turned off.', 'chemlab'), ['status' => 404]);
        }

        return new WP_REST_Response([
            'group'  => ['id' => $group['id'], 'name' => $group['name']],
            'status' => Groups::requestJoin($group['id'], get_current_user_id()),
        ]);
    }
}

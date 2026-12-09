<?php

declare(strict_types=1);

namespace ChemLab\Rest;

use ChemLab\Quiz\Attempts;
use ChemLab\Quiz\Quiz;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/chemlab/v1/quizzes/{id}/check and GET /wp-json/chemlab/v1/me/results
 *
 * Grades the answers on the server. Anyone may check a published lesson's quiz (guests too);
 * for a logged-in user (cookie + X-WP-Nonce) the first attempt is saved, or the next one after
 * the teacher allowed a retake (it replaces the saved result). The response says
 * only which answers were right, never which option is correct.
 */
final class QuizController
{
    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('chemlab/v1', '/quizzes/(?P<id>\d+)/check', [
                'methods'             => 'POST',
                'callback'            => [self::class, 'check'],
                'permission_callback' => [self::class, 'canCheck'],
                'args'                => [
                    'id'      => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
                    'answers' => [
                        'type'     => 'array',
                        'required' => true,
                        'items'    => ['type' => 'integer', 'minimum' => -1, 'maximum' => 3],
                        'maxItems' => 30,
                    ],
                ],
            ]);

            // The signed-in user's saved (first) attempts, newest first.
            register_rest_route('chemlab/v1', '/me/results', [
                'methods'             => 'GET',
                'callback'            => static fn (): WP_REST_Response => new WP_REST_Response(Attempts::forUser(get_current_user_id())),
                'permission_callback' => static fn () => is_user_logged_in()
                    ?: new WP_Error('chemlab_forbidden', __('Please sign in first.', 'chemlab'), ['status' => 401]),
            ]);
        });
    }

    /**
     * Guests may take quizzes (PLAN.md section 4), so the check is that the quiz exists
     * and belongs to a published lesson; drafts' quizzes can't be graded.
     */
    public static function canCheck(WP_REST_Request $request)
    {
        return Quiz::isOpen((int) $request['id'])
            ? true
            : new WP_Error('chemlab_quiz_not_found', __('Quiz not found.', 'chemlab'), ['status' => 404]);
    }

    public static function check(WP_REST_Request $request): WP_REST_Response
    {
        $quizId  = (int) $request['id'];
        $answers = array_map('intval', array_values((array) $request['answers']));
        $grade   = Quiz::grade($quizId, $answers);
        $userId  = get_current_user_id();

        $response = $grade + ['logged_in' => $userId > 0, 'saved' => false, 'retaken' => false, 'first_score' => null];

        if ($userId) {
            $saved                = Attempts::save($userId, $quizId, $grade, array_slice($answers, 0, $grade['total']));
            $response['saved']    = $saved !== '';
            $response['retaken']  = $saved === 'retake';
            if (! $response['saved']) {
                $first                   = Attempts::find($userId, $quizId);
                $response['first_score'] = $first['score_percent'] ?? null;
            }
        }

        return new WP_REST_Response($response);
    }
}

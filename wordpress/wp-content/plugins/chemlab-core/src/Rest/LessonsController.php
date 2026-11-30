<?php

declare(strict_types=1);

namespace ChemLab\Rest;

use ChemLab\Content\Views;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/chemlab/v1/lessons/{id}/view
 *
 * Counts one view of a published lesson. Anyone may call it (guests watch lessons too);
 * the lesson page calls it once per browser session (assets/js/lesson-view.js).
 * The count only ever goes up.
 */
final class LessonsController
{
    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('chemlab/v1', '/lessons/(?P<id>\d+)/view', [
                'methods'             => 'POST',
                'callback'            => [self::class, 'view'],
                'permission_callback' => [self::class, 'canView'],
                'args'                => [
                    'id' => ['type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint'],
                ],
            ]);
        });
    }

    /**
     * Only published lessons are counted; drafts, other post types and unknown IDs get a 404.
     */
    public static function canView(WP_REST_Request $request)
    {
        $id = (int) $request['id'];

        return get_post_type($id) === 'lesson' && get_post_status($id) === 'publish'
            ? true
            : new WP_Error('chemlab_lesson_not_found', __('Lesson not found.', 'chemlab'), ['status' => 404]);
    }

    public static function view(WP_REST_Request $request): WP_REST_Response
    {
        return new WP_REST_Response(['views' => Views::increment((int) $request['id'])]);
    }
}

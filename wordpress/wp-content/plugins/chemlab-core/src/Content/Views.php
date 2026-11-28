<?php

declare(strict_types=1);

namespace ChemLab\Content;

/**
 * Lesson view counter (the `views` meta, PLAN.md section 4). It drives "Popular experiments"
 * and the experiment-of-the-week fallback.
 *
 * The lesson page loads assets/js/lesson-view.js, which calls POST /lessons/{id}/view
 * (Rest\LessonsController) once per browser session.
 */
final class Views
{
    public const META = 'views';

    public static function register(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function enqueue(): void
    {
        if (! is_singular('lesson')) {
            return;
        }
        $lessonId = (int) get_queried_object_id();
        if (get_post_status($lessonId) !== 'publish') {
            return;
        }

        wp_enqueue_script(
            'chemlab-lesson-view',
            plugins_url('assets/js/lesson-view.js', CHEMLAB_CORE_FILE),
            [],
            '0.1.0',
            ['in_footer' => true, 'strategy' => 'defer']
        );
        wp_localize_script('chemlab-lesson-view', 'chemlabLessonView', [
            'id'       => $lessonId,
            'endpoint' => rest_url('chemlab/v1/lessons/' . $lessonId . '/view'),
            'nonce'    => wp_create_nonce('wp_rest'),
        ]);
    }

    /**
     * Adds one view in a single UPDATE, so two visitors at the same moment can't overwrite each other.
     *
     * @return int The new count.
     */
    public static function increment(int $lessonId): int
    {
        global $wpdb;

        $updated = $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s",
            $lessonId,
            self::META
        ));
        // Lessons created before the counter existed have no row yet.
        if (! $updated && ! add_post_meta($lessonId, self::META, 1, true)) {
            // Another request added the row in between; count on top of it.
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE post_id = %d AND meta_key = %s",
                $lessonId,
                self::META
            ));
        }
        wp_cache_delete($lessonId, 'post_meta');

        return self::count($lessonId);
    }

    public static function count(int $lessonId): int
    {
        return (int) get_post_meta($lessonId, self::META, true);
    }

    /**
     * WP_Query arguments for published lessons, most viewed first (newest first on a tie).
     * Lessons that have no `views` row yet are included and count as 0.
     *
     * @return array<string, mixed>
     */
    public static function popularQueryArgs(int $limit): array
    {
        return [
            'post_type'           => 'lesson',
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            'ignore_sticky_posts' => true,
            'meta_query'          => [
                'relation' => 'OR',
                'views'    => ['key' => self::META, 'type' => 'UNSIGNED'],
                'no_views' => ['key' => self::META, 'compare' => 'NOT EXISTS'],
            ],
            'orderby'             => ['views' => 'DESC', 'date' => 'DESC'],
        ];
    }

    public static function mostViewed(): int
    {
        $ids = get_posts(self::popularQueryArgs(1) + ['fields' => 'ids', 'no_found_rows' => true]);

        return $ids ? (int) $ids[0] : 0;
    }
}

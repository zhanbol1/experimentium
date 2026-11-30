<?php

declare(strict_types=1);

namespace ChemLab\Dashboard;

use ChemLab\Users\Auth;
use WP_Post;

/**
 * /admin-panel/ (PLAN.md section 5, design p.9): site numbers and the list of lessons, for
 * administrators only. Lessons are still created, edited and deleted in wp-admin; this page
 * links there. The theme's admin-panel.php lays out the page and calls AdminPanel::render().
 */
final class AdminPanel
{
    private const QUERY_VAR  = 'chemlab_admin_panel';
    private const CAPABILITY = 'manage_options';

    public static function register(): void
    {
        // Priority 9: the rule must exist before Auth flushes the rules (priority 10).
        add_action('init', [self::class, 'addRewriteRule'], 9);
        add_filter('query_vars', static fn (array $vars): array => [...$vars, self::QUERY_VAR]);
        add_action('template_redirect', [self::class, 'route'], 5);
        add_filter('template_include', [self::class, 'template']);
    }

    public static function addRewriteRule(): void
    {
        add_rewrite_rule('^admin-panel/?$', 'index.php?' . self::QUERY_VAR . '=1', 'top');
    }

    public static function url(): string
    {
        return get_option('permalink_structure')
            ? home_url('/admin-panel/')
            : add_query_arg(self::QUERY_VAR, '1', home_url('/'));
    }

    private static function isPage(): bool
    {
        return (string) get_query_var(self::QUERY_VAR) !== '';
    }

    /**
     * Guests are asked to sign in; signed-in users who aren't administrators get a 404,
     * as if the page didn't exist.
     */
    public static function route(): void
    {
        if (! self::isPage()) {
            return;
        }
        if (! is_user_logged_in()) {
            wp_safe_redirect(Auth::url('sign-in', self::url()));
            exit;
        }
        if (! current_user_can(self::CAPABILITY)) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
        }
    }

    public static function template(string $template): string
    {
        if (! self::isPage() || is_404()) {
            return $template;
        }
        status_header(200);

        return locate_template('admin-panel.php') ?: CHEMLAB_CORE_DIR . 'templates/admin-panel.php';
    }

    public static function render(): void
    {
        if (! current_user_can(self::CAPABILITY)) {
            return;
        }
        wp_enqueue_script_module('chemlab-admin-panel', plugins_url('assets/js/admin-panel.js', CHEMLAB_CORE_FILE), [], '0.1.0');

        $lessons = get_posts([
            'post_type'   => 'lesson',
            'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
            'numberposts' => -1,
            'orderby'     => 'modified',
            'order'       => 'DESC',
        ]);
        $published = array_filter($lessons, static fn (WP_Post $l): bool => $l->post_status === 'publish');
        $withVideo = array_filter($published, static fn (WP_Post $l): bool => self::videoId($l->ID) !== '');
        $users     = count_users();
        $students  = (int) ($users['avail_roles']['student'] ?? 0);
        $teachers  = (int) ($users['avail_roles']['teacher'] ?? 0);
        $groups    = self::groupCount();
        $grades    = get_terms(['taxonomy' => 'grade', 'hide_empty' => false, 'orderby' => 'name']);
        ?>
        <div class="chemlab-admin" data-chemlab-admin-panel
            data-i18n="<?php echo esc_attr((string) wp_json_encode([
                /* translators: %d: number of lessons */
                'count' => __('%d lessons', 'chemlab'),
                /* translators: %d: number of lessons */
                'one'   => __('%d lesson', 'chemlab'),
            ])); ?>">

            <header class="chemlab-admin__head">
                <div>
                    <p class="chemlab-admin__eyebrow"><?php esc_html_e('Administrator', 'chemlab'); ?></p>
                    <h1><?php esc_html_e('Admin panel', 'chemlab'); ?></h1>
                </div>
                <div class="chemlab-admin__actions">
                    <a class="chemlab-dash__btn" href="<?php echo esc_url(admin_url()); ?>"><?php esc_html_e('Open wp-admin', 'chemlab'); ?></a>
                    <a class="chemlab-dash__btn chemlab-dash__btn--green" href="<?php echo esc_url(admin_url('post-new.php?post_type=lesson')); ?>"><?php esc_html_e('Upload lesson', 'chemlab'); ?></a>
                </div>
            </header>

            <ul class="chemlab-dash__stats chemlab-admin__stats" aria-label="<?php esc_attr_e('Site numbers', 'chemlab'); ?>">
                <li>
                    <strong><?php echo (int) count($published); ?></strong>
                    <span><?php esc_html_e('Published lessons', 'chemlab'); ?></span>
                    <small><?php /* translators: %d: number of lessons */ echo esc_html(sprintf(_n('%d with a video', '%d with a video', count($withVideo), 'chemlab'), count($withVideo))); ?></small>
                </li>
                <li>
                    <strong><?php echo (int) ($students + $teachers); ?></strong>
                    <span><?php esc_html_e('Users', 'chemlab'); ?></span>
                    <small>
                        <?php /* translators: %d: number of students */ echo esc_html(sprintf(_n('%d student', '%d students', $students, 'chemlab'), $students)); ?>
                        · <?php /* translators: %d: number of teachers */ echo esc_html(sprintf(_n('%d teacher', '%d teachers', $teachers, 'chemlab'), $teachers)); ?>
                    </small>
                </li>
                <li>
                    <strong><?php echo (int) $groups; ?></strong>
                    <span><?php esc_html_e('Groups', 'chemlab'); ?></span>
                    <small><?php esc_html_e('Created by teachers', 'chemlab'); ?></small>
                </li>
            </ul>

            <section class="chemlab-dash__card" aria-labelledby="chemlab-admin-lessons-title">
                <div class="chemlab-dash__card-head chemlab-admin__table-head">
                    <h2 id="chemlab-admin-lessons-title"><?php esc_html_e('Lessons', 'chemlab'); ?>
                        <span class="chemlab-admin__count" data-count aria-live="polite"><?php /* translators: %d: number of lessons */ echo esc_html(sprintf(_n('%d lesson', '%d lessons', count($lessons), 'chemlab'), count($lessons))); ?></span>
                    </h2>
                    <div class="chemlab-admin__filters">
                        <label class="screen-reader-text" for="chemlab-admin-search"><?php esc_html_e('Search lessons', 'chemlab'); ?></label>
                        <input id="chemlab-admin-search" type="search" placeholder="<?php esc_attr_e('Search lessons…', 'chemlab'); ?>" data-filter="search" autocomplete="off">
                        <label class="screen-reader-text" for="chemlab-admin-grade"><?php esc_html_e('Grade', 'chemlab'); ?></label>
                        <select id="chemlab-admin-grade" data-filter="grade">
                            <option value=""><?php esc_html_e('All grades', 'chemlab'); ?></option>
                            <?php foreach (is_array($grades) ? $grades : [] as $term) : ?>
                                <option value="<?php echo esc_attr($term->slug); ?>"><?php /* translators: %s: grade */ echo esc_html(sprintf(__('Grade %s', 'chemlab'), $term->name)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if (! $lessons) : ?>
                    <p class="chemlab-dash__empty"><?php esc_html_e('No lessons yet. Click "Upload lesson" to add the first one.', 'chemlab'); ?></p>
                <?php else : ?>
                    <div class="chemlab-dash__table-wrap">
                        <table class="chemlab-dash__table chemlab-admin__table">
                            <thead>
                                <tr>
                                    <th scope="col"><?php esc_html_e('Lesson', 'chemlab'); ?></th>
                                    <th scope="col"><?php esc_html_e('Grade', 'chemlab'); ?></th>
                                    <th scope="col"><?php esc_html_e('Materials', 'chemlab'); ?></th>
                                    <th scope="col"><?php esc_html_e('Updated', 'chemlab'); ?></th>
                                    <th scope="col"><span class="screen-reader-text"><?php esc_html_e('Actions', 'chemlab'); ?></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lessons as $lesson) : self::row($lesson); endforeach; ?>
                                <tr data-no-match hidden>
                                    <td colspan="5" class="chemlab-dash__muted"><?php esc_html_e('No lessons match the search.', 'chemlab'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <p class="chemlab-dash__hint"><?php esc_html_e('To delete a lesson, open it in wp-admin and move it to the trash.', 'chemlab'); ?></p>
            </section>
        </div>
        <?php
    }

    private static function row(WP_Post $lesson): void
    {
        $grades    = wp_get_object_terms($lesson->ID, 'grade', ['fields' => 'all']);
        $grade     = is_array($grades) && $grades ? $grades[0] : null;
        $topics    = wp_get_object_terms($lesson->ID, 'topic', ['fields' => 'names']);
        $title     = get_the_title($lesson) ?: __('(no title)', 'chemlab');
        $video     = self::videoId($lesson->ID);
        $materials = self::materials($lesson->ID);
        $search    = mb_strtolower(implode(' ', array_merge([$title], is_array($topics) ? $topics : [])));
        ?>
        <tr data-row data-grade="<?php echo esc_attr($grade ? $grade->slug : ''); ?>" data-search="<?php echo esc_attr($search); ?>">
            <th scope="row">
                <span class="chemlab-admin__lesson">
                    <?php if ($video !== '') : ?>
                        <img src="<?php echo esc_url('https://i.ytimg.com/vi/' . rawurlencode($video) . '/mqdefault.jpg'); ?>" alt="" width="64" height="36" loading="lazy" decoding="async">
                    <?php else : ?>
                        <span class="chemlab-admin__noimg" aria-hidden="true"></span>
                    <?php endif; ?>
                    <span>
                        <?php if ($lesson->post_status === 'publish') : ?>
                            <a href="<?php echo esc_url((string) get_permalink($lesson)); ?>"><?php echo esc_html($title); ?></a>
                        <?php else : ?>
                            <?php echo esc_html($title); ?>
                            <span class="chemlab-dash__pill is-pending"><?php echo esc_html(self::statusLabel($lesson->post_status)); ?></span>
                        <?php endif; ?>
                    </span>
                </span>
            </th>
            <td><?php echo $grade ? esc_html($grade->name) : '<span class="chemlab-dash__muted">—</span>'; ?></td>
            <td><?php echo $materials ? esc_html(implode(' · ', $materials)) : '<span class="chemlab-dash__muted">—</span>'; ?></td>
            <td><?php echo esc_html(get_the_modified_date('', $lesson)); ?></td>
            <td>
                <?php $edit = get_edit_post_link($lesson->ID, 'url'); ?>
                <?php if ($edit) : ?>
                    <a class="chemlab-dash__btn" href="<?php echo esc_url($edit); ?>" aria-label="<?php /* translators: %s: lesson title */ echo esc_attr(sprintf(__('Edit %s', 'chemlab'), $title)); ?>"><?php esc_html_e('Edit', 'chemlab'); ?></a>
                <?php endif; ?>
            </td>
        </tr>
        <?php
    }

    private static function videoId(int $lessonId): string
    {
        return (string) (get_post_meta($lessonId, 'youtube_id_ru', true) ?: get_post_meta($lessonId, 'youtube_id_ky', true));
    }

    /**
     * "Video · Quiz · …" from the lesson's `material` terms, in a fixed order.
     *
     * @return string[]
     */
    private static function materials(int $lessonId): array
    {
        $names = [
            'video'        => __('Video', 'chemlab'),
            'quiz'         => __('Quiz', 'chemlab'),
            'simulator'    => __('Simulator', 'chemlab'),
            'presentation' => __('Presentation', 'chemlab'),
            'document'     => __('Document', 'chemlab'),
        ];
        $have = wp_get_object_terms($lessonId, 'material', ['fields' => 'slugs']);

        return array_values(array_intersect_key($names, array_flip(is_array($have) ? $have : [])));
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            'draft'   => __('Draft', 'chemlab'),
            'pending' => __('Pending review', 'chemlab'),
            'future'  => __('Scheduled', 'chemlab'),
            'private' => __('Private', 'chemlab'),
            default   => $status,
        };
    }

    private static function groupCount(): int
    {
        global $wpdb;

        return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'chemlab_groups');
    }
}

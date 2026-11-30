<?php

declare(strict_types=1);

namespace ChemLab\Content;

/**
 * Experiment of the week (home page hero, design p.1).
 *
 * The administrator picks a lesson in wp-admin → Lessons → Experiment of the week.
 * The choice is one option holding the lesson ID. When nothing is chosen, or the chosen
 * lesson is no longer published, the most-viewed lesson is shown instead.
 */
final class FeaturedLesson
{
    public const OPTION  = 'chemlab_featured_lesson';
    private const SLUG   = 'chemlab-featured-lesson';
    private const ACTION = 'chemlab_featured_lesson';

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            add_submenu_page(
                'edit.php?post_type=lesson',
                __('Experiment of the week', 'chemlab'),
                __('Experiment of the week', 'chemlab'),
                'manage_options',
                self::SLUG,
                [self::class, 'render']
            );
        });
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
    }

    /**
     * The lesson to show on the home page, or 0 when there are no published lessons.
     */
    public static function current(): int
    {
        $chosen = self::chosen();

        return $chosen ?: Views::mostViewed();
    }

    /**
     * The administrator's choice, if it is still a published lesson; otherwise 0.
     */
    public static function chosen(): int
    {
        $id = absint(get_option(self::OPTION, 0));

        return $id && get_post_type($id) === 'lesson' && get_post_status($id) === 'publish' ? $id : 0;
    }

    public static function handle(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to change the experiment of the week.', 'chemlab'), 403);
        }
        check_admin_referer(self::ACTION);

        $id = absint($_POST['lesson_id'] ?? 0);
        if ($id && (get_post_type($id) !== 'lesson' || get_post_status($id) !== 'publish')) {
            $id = 0;
        }
        update_option(self::OPTION, $id, false);

        wp_safe_redirect(admin_url('edit.php?post_type=lesson&page=' . self::SLUG . '&saved=1'));
        exit;
    }

    public static function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $lessons = get_posts([
            'post_type'      => 'lesson',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);
        $chosen   = self::chosen();
        $fallback = Views::mostViewed();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Experiment of the week', 'chemlab'); ?></h1>
            <p><?php esc_html_e('This lesson is shown in the big card at the top of the home page.', 'chemlab'); ?></p>

            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Saved.', 'chemlab'); ?></p></div>
            <?php endif; ?>

            <?php if (! $lessons) : ?>
                <p><?php esc_html_e('There are no published lessons yet.', 'chemlab'); ?></p>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                    <?php wp_nonce_field(self::ACTION); ?>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="chemlab-featured"><?php esc_html_e('Lesson', 'chemlab'); ?></label></th>
                            <td>
                                <select id="chemlab-featured" name="lesson_id">
                                    <option value="0" <?php selected($chosen, 0); ?>>
                                        <?php
                                        echo esc_html(sprintf(
                                            /* translators: %s: title of the most-viewed lesson */
                                            __('Automatic: the most-viewed lesson (now: %s)', 'chemlab'),
                                            $fallback ? get_the_title($fallback) : '—'
                                        ));
                                        ?>
                                    </option>
                                    <?php foreach ($lessons as $lesson) : ?>
                                        <option value="<?php echo esc_attr((string) $lesson->ID); ?>" <?php selected($chosen, $lesson->ID); ?>>
                                            <?php
                                            echo esc_html(sprintf(
                                                /* translators: 1: lesson title, 2: number of views */
                                                _n('%1$s (%2$d view)', '%1$s (%2$d views)', Views::count($lesson->ID), 'chemlab'),
                                                get_the_title($lesson),
                                                Views::count($lesson->ID)
                                            ));
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(__('Save', 'chemlab')); ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
}

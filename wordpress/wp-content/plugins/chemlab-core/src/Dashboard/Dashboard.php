<?php

declare(strict_types=1);

namespace ChemLab\Dashboard;

use ChemLab\Groups\Groups;
use ChemLab\Users\Auth;

/**
 * /dashboard/ and /dashboard/groups/{id}/ (PLAN.md section 5). Teachers manage their groups
 * here (design p.8). The theme's dashboard.php lays out the page and calls Dashboard::render().
 */
final class Dashboard
{
    private const PAGE  = 'chemlab_dashboard';
    private const GROUP = 'chemlab_group';

    public static function register(): void
    {
        // Priority 9: the rules must exist before Auth flushes them (priority 10).
        add_action('init', [self::class, 'addRewriteRules'], 9);
        add_filter('query_vars', static fn (array $vars): array => [...$vars, self::PAGE, self::GROUP]);
        add_action('template_redirect', [self::class, 'route'], 5);
        add_filter('template_include', [self::class, 'template']);
    }

    public static function addRewriteRules(): void
    {
        add_rewrite_rule('^dashboard/?$', 'index.php?' . self::PAGE . '=home', 'top');
        add_rewrite_rule('^dashboard/groups/([0-9]+)/?$', 'index.php?' . self::PAGE . '=group&' . self::GROUP . '=$matches[1]', 'top');
    }

    public static function url(int $groupId = 0): string
    {
        if (! get_option('permalink_structure')) {
            return $groupId
                ? add_query_arg([self::PAGE => 'group', self::GROUP => $groupId], home_url('/'))
                : add_query_arg(self::PAGE, 'home', home_url('/'));
        }

        return home_url($groupId ? '/dashboard/groups/' . $groupId . '/' : '/dashboard/');
    }

    private static function page(): string
    {
        return (string) get_query_var(self::PAGE);
    }

    public static function groupId(): int
    {
        return absint(get_query_var(self::GROUP));
    }

    /**
     * Sends everyone to the right place before the page is drawn.
     */
    public static function route(): void
    {
        $page = self::page();
        if ($page === '') {
            return;
        }

        if (! is_user_logged_in()) {
            wp_safe_redirect(Auth::url('sign-in', self::url(self::groupId())));
            exit;
        }

        $isTeacher = current_user_can('chemlab_manage_groups');
        if (! $isTeacher && current_user_can('edit_posts')) {
            wp_safe_redirect(admin_url()); // Admins and editors work in wp-admin.
            exit;
        }

        if ($isTeacher && $page === 'home') {
            $groups = Groups::forTeacher(get_current_user_id());
            if ($groups) {
                wp_safe_redirect(self::url($groups[0]['id']));
                exit;
            }
        }

        if ($page === 'group') {
            $group = Groups::find(self::groupId());
            if (! $isTeacher || ! $group || $group['teacher_id'] !== get_current_user_id()) {
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
            }
        }
    }

    public static function template(string $template): string
    {
        if (self::page() === '' || is_404()) {
            return $template;
        }
        status_header(200);

        return locate_template('dashboard.php') ?: CHEMLAB_CORE_DIR . 'templates/dashboard.php';
    }

    public static function render(): void
    {
        if (current_user_can('chemlab_manage_groups')) {
            TeacherView::render(self::groupId());
            return;
        }

        // Students: their own dashboard (results, groups) is issue #15.
        ?>
        <div class="chemlab-dash-empty">
            <h1><?php /* translators: %s: first name */ echo esc_html(sprintf(__('Hello, %s', 'chemlab'), wp_get_current_user()->first_name ?: wp_get_current_user()->display_name)); ?></h1>
            <p><?php esc_html_e('Your results and groups will appear here soon. Meanwhile, keep watching experiments and taking quizzes: your first attempts are saved.', 'chemlab'); ?></p>
            <a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url((string) get_post_type_archive_link('lesson')); ?>"><?php esc_html_e('Watch experiments', 'chemlab'); ?></a>
        </div>
        <?php
    }
}

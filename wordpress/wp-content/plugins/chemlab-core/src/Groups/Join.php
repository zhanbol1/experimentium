<?php

declare(strict_types=1);

namespace ChemLab\Groups;

use ChemLab\Users\Auth;

/**
 * The invite link page /join/{code}/ (PLAN.md section 5): shows the group, sends a student
 * to sign in or sign up first, then lets them send the join request. The theme's join.php
 * lays out the page and calls Join::render().
 */
final class Join
{
    private const QUERY_VAR = 'chemlab_join';

    /** Result of a request sent from this page, for render(). */
    private static string $notice = '';

    public static function register(): void
    {
        // Priority 9: the rule must exist before Auth flushes the rules (priority 10).
        add_action('init', [self::class, 'addRewriteRule'], 9);
        add_filter('query_vars', static fn (array $vars): array => [...$vars, self::QUERY_VAR]);
        add_action('template_redirect', [self::class, 'handle']);
        add_filter('template_include', [self::class, 'template']);
    }

    public static function addRewriteRule(): void
    {
        add_rewrite_rule('^join/([A-Za-z0-9-]{4,10})/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
    }

    public static function url(string $code): string
    {
        return get_option('permalink_structure')
            ? home_url('/join/' . rawurlencode($code) . '/')
            : add_query_arg(self::QUERY_VAR, rawurlencode($code), home_url('/'));
    }

    /**
     * The invite code in an address like /join/7KQ2-XM/, or ''.
     */
    public static function codeFromUrl(string $url): string
    {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        if (preg_match('~/join/([A-Za-z0-9-]{4,10})/?$~', $path, $m)) {
            return strtoupper($m[1]);
        }
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $query);

        return isset($query[self::QUERY_VAR]) ? strtoupper((string) $query[self::QUERY_VAR]) : '';
    }

    private static function code(): string
    {
        return strtoupper((string) get_query_var(self::QUERY_VAR));
    }

    public static function handle(): void
    {
        if (self::code() === '' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $group = Groups::findByCode(self::code());
        $nonce = isset($_POST['chemlab_join_nonce']) ? sanitize_text_field(wp_unslash($_POST['chemlab_join_nonce'])) : '';
        if (! $group || ! $group['invite_active'] || ! current_user_can('chemlab_join_groups') || ! wp_verify_nonce($nonce, 'chemlab_join_' . $group['id'])) {
            return;
        }
        Groups::requestJoin($group['id'], get_current_user_id());
        self::$notice = 'sent';
    }

    public static function template(string $template): string
    {
        if (self::code() === '') {
            return $template;
        }
        status_header(200);

        return locate_template('join.php') ?: CHEMLAB_CORE_DIR . 'templates/join.php';
    }

    public static function render(): void
    {
        $group = Groups::findByCode(self::code());
        echo '<div class="chemlab-join">';

        if (! $group || ! $group['invite_active']) {
            echo '<h1>' . esc_html__('This invite link doesn\'t work', 'chemlab') . '</h1>';
            echo '<p>' . esc_html__('It may be mistyped, or the teacher turned it off. Ask your teacher for a new link.', 'chemlab') . '</p>';
            echo '</div>';
            return;
        }

        $teacher = get_userdata($group['teacher_id']);
        ?>
        <p class="chemlab-join__eyebrow"><?php esc_html_e('Invitation to a group', 'chemlab'); ?></p>
        <h1><?php echo esc_html($group['name']); ?></h1>
        <?php if ($teacher) : ?>
            <p class="chemlab-join__teacher"><?php /* translators: %s: teacher's name */ echo esc_html(sprintf(__('Teacher: %s', 'chemlab'), $teacher->display_name)); ?></p>
        <?php endif; ?>
        <?php

        if (! is_user_logged_in()) {
            $here = self::url($group['invite_code']);
            ?>
            <p><?php esc_html_e('Sign in or create a student account. Then send your request; the teacher approves it.', 'chemlab'); ?></p>
            <p class="chemlab-join__actions">
                <a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url(Auth::url('sign-up', $here)); ?>"><?php esc_html_e('Sign up', 'chemlab'); ?></a>
                <a class="chemlab-btn chemlab-btn--ghost" href="<?php echo esc_url(Auth::url('sign-in', $here)); ?>"><?php esc_html_e('Sign in', 'chemlab'); ?></a>
            </p>
            <?php
        } elseif (! current_user_can('chemlab_join_groups')) {
            echo '<p>' . esc_html__('Only student accounts can join groups.', 'chemlab') . '</p>';
        } else {
            self::renderStatus($group);
        }

        echo '</div>';
    }

    private static function renderStatus(array $group): void
    {
        $status = Groups::status($group['id'], get_current_user_id());

        if ($status === 'approved') {
            echo '<p class="chemlab-join__status is-approved">' . esc_html__('You are in this group.', 'chemlab') . '</p>';
            $lessons = Groups::items($group['id']);
            if ($lessons) {
                echo '<h2>' . esc_html__('Group lessons', 'chemlab') . '</h2><ul class="chemlab-join__lessons">';
                foreach ($lessons as $lesson) {
                    echo '<li><a href="' . esc_url($lesson['url']) . '">' . esc_html($lesson['title']) . '</a></li>';
                }
                echo '</ul>';
            }
            return;
        }

        if ($status === 'pending') {
            $message = self::$notice === 'sent'
                ? __('Your request was sent. The teacher will approve it soon.', 'chemlab')
                : __('Your request is waiting for the teacher\'s approval.', 'chemlab');
            echo '<p class="chemlab-join__status is-pending" role="status">' . esc_html($message) . '</p>';
            return;
        }

        if ($status === 'declined') {
            echo '<p class="chemlab-join__status is-declined">' . esc_html__('The teacher declined your earlier request. You can ask again.', 'chemlab') . '</p>';
        }
        ?>
        <form method="post" action="<?php echo esc_url(self::url($group['invite_code'])); ?>">
            <?php wp_nonce_field('chemlab_join_' . $group['id'], 'chemlab_join_nonce', false); ?>
            <button type="submit" class="chemlab-btn chemlab-btn--green"><?php esc_html_e('Send join request', 'chemlab'); ?></button>
        </form>
        <?php
    }
}

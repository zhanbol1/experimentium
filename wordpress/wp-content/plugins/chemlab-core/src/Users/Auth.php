<?php

declare(strict_types=1);

namespace ChemLab\Users;

use ChemLab\Content\LessonData;

/**
 * Sign-in and sign-up pages (/sign-in/, /sign-up/), open to students and teachers (PLAN.md
 * section 4). The plugin handles the forms; the theme's auth.php lays out the page and calls
 * AuthView::render(). Students and teachers never see wp-admin.
 */
final class Auth
{
    private const QUERY_VAR = 'chemlab_auth';
    private const PAGES     = ['sign-in', 'sign-up'];
    // Bump when the rewrite rules change, so existing sites rebuild them once.
    private const RULES_VERSION = 1;

    // Sign-ups allowed per IP address per hour.
    private const SIGN_UP_LIMIT = 5;

    /** Errors and submitted values of a form that failed, for AuthView to show again. */
    private static array $state = ['errors' => [], 'old' => []];

    public static function register(): void
    {
        add_action('init', [self::class, 'addRewriteRules']);
        add_filter('query_vars', static fn (array $vars): array => [...$vars, self::QUERY_VAR]);
        add_action('template_redirect', [self::class, 'handle']);
        add_filter('template_include', [self::class, 'template']);
        add_action('admin_init', [self::class, 'keepOutOfAdmin']);
        add_filter('show_admin_bar', static fn (bool $show): bool => $show && current_user_can('edit_posts'));
    }

    public static function addRewriteRules(): void
    {
        foreach (self::PAGES as $page) {
            add_rewrite_rule('^' . $page . '/?$', 'index.php?' . self::QUERY_VAR . '=' . $page, 'top');
        }
        if ((int) get_option('chemlab_rewrite_version') !== self::RULES_VERSION) {
            flush_rewrite_rules(false);
            update_option('chemlab_rewrite_version', self::RULES_VERSION);
        }
    }

    /**
     * Address of the sign-in or sign-up page, optionally returning to $redirect afterwards.
     */
    public static function url(string $page, string $redirect = ''): string
    {
        $url = get_option('permalink_structure')
            ? home_url('/' . $page . '/')
            : add_query_arg(self::QUERY_VAR, $page, home_url('/'));

        return $redirect !== '' ? add_query_arg('redirect_to', rawurlencode($redirect), $url) : $url;
    }

    public static function currentPage(): string
    {
        $page = (string) get_query_var(self::QUERY_VAR);

        return in_array($page, self::PAGES, true) ? $page : '';
    }

    public static function state(): array
    {
        return self::$state;
    }

    /**
     * Where to go after signing in: the page the user came from (same site only), else home.
     */
    public static function redirectTarget(): string
    {
        $requested = isset($_REQUEST['redirect_to']) ? esc_url_raw(wp_unslash((string) $_REQUEST['redirect_to'])) : '';

        // wp_validate_redirect() returns '' (not the fallback) for an empty address,
        // and redirecting to '' does nothing, leaving a blank page.
        return wp_validate_redirect($requested, home_url('/')) ?: home_url('/');
    }

    public static function handle(): void
    {
        $page = self::currentPage();
        if ($page === '') {
            return;
        }
        if (is_user_logged_in()) {
            wp_safe_redirect(self::redirectTarget());
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $in = wp_unslash($_POST);
        if (! wp_verify_nonce((string) ($in['chemlab_auth_nonce'] ?? ''), 'chemlab_' . $page)) {
            self::$state['errors'][] = __('The form expired. Please try again.', 'chemlab');
            return;
        }

        $page === 'sign-up' ? self::signUp($in) : self::signIn($in);
    }

    private static function signIn(array $in): void
    {
        $email = sanitize_email((string) ($in['email'] ?? ''));
        self::$state['old'] = ['email' => $email];

        $user = wp_signon([
            'user_login'    => $email,
            'user_password' => (string) ($in['password'] ?? ''),
            'remember'      => ! empty($in['remember']),
        ], is_ssl());

        if (is_wp_error($user)) {
            // Same message whether the email or the password is wrong, so emails can't be probed.
            self::$state['errors'][] = __('The email or password is incorrect.', 'chemlab');
            return;
        }

        wp_safe_redirect(self::redirectTarget());
        exit;
    }

    private static function signUp(array $in): void
    {
        $role  = sanitize_key((string) ($in['role'] ?? ''));
        $first = sanitize_text_field((string) ($in['first_name'] ?? ''));
        $last  = sanitize_text_field((string) ($in['last_name'] ?? ''));
        $email = sanitize_email((string) ($in['email'] ?? ''));
        $pass  = (string) ($in['password'] ?? '');
        $grade = absint($in['grade'] ?? 0);

        self::$state['old'] = ['role' => $role, 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'grade' => $grade];
        $errors = [];

        if (! in_array($role, Roles::SIGN_UP_ROLES, true)) {
            $errors[] = __('Choose whether you are a student or a teacher.', 'chemlab');
        }
        if ($first === '' || $last === '') {
            $errors[] = __('Enter your first and last name.', 'chemlab');
        }
        if (! is_email($email)) {
            $errors[] = __('Enter a valid email address.', 'chemlab');
        } elseif (email_exists($email)) {
            $errors[] = __('An account with this email already exists. Sign in instead.', 'chemlab');
        }
        if (strlen($pass) < 8) {
            $errors[] = __('The password must have at least 8 characters.', 'chemlab');
        }
        if ($role === 'student' && ! in_array($grade, LessonData::GRADES, true)) {
            $errors[] = __('Choose your grade.', 'chemlab');
        }
        if (! $errors && ! self::underSignUpLimit()) {
            $errors[] = __('Too many accounts were created from this network. Please try again later.', 'chemlab');
        }
        if ($errors) {
            self::$state['errors'] = $errors;
            return;
        }

        $userId = wp_insert_user([
            'user_login'   => self::loginFor($email),
            'user_email'   => $email,
            'user_pass'    => $pass,
            'first_name'   => $first,
            'last_name'    => $last,
            'display_name' => trim($first . ' ' . $last),
            'role'         => $role,
        ]);
        if (is_wp_error($userId)) {
            self::$state['errors'][] = $userId->get_error_message();
            return;
        }
        if ($role === 'student') {
            update_user_meta($userId, 'grade', $grade);
        }

        wp_set_current_user($userId);
        wp_set_auth_cookie($userId, true, is_ssl());
        wp_safe_redirect(self::redirectTarget());
        exit;
    }

    /**
     * The email is the login; if that login is taken (or too long), a numbered variant is used.
     */
    private static function loginFor(string $email): string
    {
        $base  = substr(sanitize_user($email, true), 0, 50);
        $login = $base;
        for ($n = 2; username_exists($login); $n++) {
            $login = $base . '-' . $n;
        }

        return $login;
    }

    private static function underSignUpLimit(): bool
    {
        $ip    = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $key   = 'chemlab_signups_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= self::SIGN_UP_LIMIT) {
            return false;
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);

        return true;
    }

    /**
     * Sign-in and sign-up use the theme's auth.php; without it, a plain fallback.
     */
    public static function template(string $template): string
    {
        if (self::currentPage() === '') {
            return $template;
        }
        status_header(200);

        return locate_template('auth.php') ?: CHEMLAB_CORE_DIR . 'templates/auth.php';
    }

    /**
     * Students and teachers work on the website; only staff (who can edit posts) use wp-admin.
     */
    public static function keepOutOfAdmin(): void
    {
        if (wp_doing_ajax() || ! is_user_logged_in() || current_user_can('edit_posts')) {
            return;
        }
        if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin-post.php') {
            return;
        }
        wp_safe_redirect(home_url('/'));
        exit;
    }
}

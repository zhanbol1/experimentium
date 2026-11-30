<?php

declare(strict_types=1);

namespace ChemLab\I18n;

use WP_User;

/**
 * The site language switch (EN / RU / KY). A link with ?lang=ru saves the choice in a cookie
 * (and in the user's `locale` meta when signed in, PLAN.md section 4) and reloads the page
 * without the parameter. The `locale` filter then serves the site in that language; the
 * interface texts come from languages/chemlab-{locale}.mo. Lesson content stays as entered.
 */
final class Language
{
    public const LOCALES = ['en' => 'en_US', 'ru' => 'ru_RU', 'ky' => 'ky_KY'];

    private const PARAM  = 'lang';
    private const COOKIE = 'chemlab_lang';
    private const META   = 'locale';

    public static function register(): void
    {
        add_filter('locale', [self::class, 'filterLocale']);
        // After the theme registers the shared 'chemlab' text domain with its own (empty) folder.
        add_action('after_setup_theme', [self::class, 'loadTranslations'], 100);
        add_action('init', [self::class, 'handleSwitch'], 1);
        add_action('wp_login', [self::class, 'restoreOnLogin'], 10, 2);
    }

    /**
     * Plugin and theme share the 'chemlab' text domain; all translations live in
     * chemlab-core/languages/chemlab-{locale}.mo.
     */
    public static function loadTranslations(): void
    {
        $file = CHEMLAB_CORE_DIR . 'languages/chemlab-' . determine_locale() . '.mo';
        if (is_readable($file)) {
            load_textdomain('chemlab', $file);
        }
    }

    /**
     * The chosen language code: en, ru or ky.
     */
    public static function current(): string
    {
        $code = isset($_COOKIE[self::COOKIE]) ? sanitize_key(wp_unslash($_COOKIE[self::COOKIE])) : '';

        return isset(self::LOCALES[$code]) ? $code : 'en';
    }

    /**
     * Address of the current page in another language.
     */
    public static function url(string $code): string
    {
        return add_query_arg(self::PARAM, $code);
    }

    /**
     * Front end and REST only: wp-admin keeps each user's own admin language.
     */
    public static function filterLocale(string $locale): string
    {
        if (is_admin() && ! wp_doing_ajax()) {
            return $locale;
        }
        $code = self::current();

        return $code === 'en' ? $locale : self::LOCALES[$code];
    }

    public static function handleSwitch(): void
    {
        if (is_admin() || ! isset($_GET[self::PARAM])) {
            return;
        }
        $code = sanitize_key(wp_unslash($_GET[self::PARAM]));
        if (! isset(self::LOCALES[$code])) {
            return;
        }

        self::remember($code);
        if (is_user_logged_in()) {
            update_user_meta(get_current_user_id(), self::META, $code === 'en' ? '' : self::LOCALES[$code]);
        }

        wp_safe_redirect(remove_query_arg(self::PARAM));
        exit;
    }

    /**
     * After signing in on a new device, use the language saved in the user's profile.
     */
    public static function restoreOnLogin(string $login, WP_User $user): void
    {
        $code = array_search((string) get_user_meta($user->ID, self::META, true), self::LOCALES, true);
        if ($code !== false) {
            self::remember((string) $code);
        }
    }

    private static function remember(string $code): void
    {
        setcookie(self::COOKIE, $code, [
            'expires'  => time() + YEAR_IN_SECONDS,
            'path'     => COOKIEPATH ?: '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $code;
    }
}

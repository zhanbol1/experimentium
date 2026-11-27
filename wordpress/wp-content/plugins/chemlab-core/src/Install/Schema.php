<?php

declare(strict_types=1);

namespace ChemLab\Install;

/**
 * Custom tables (PLAN.md section 4). Created on activation and, for sites where the plugin is
 * already active, the first time WordPress loads after the version below changes.
 */
final class Schema
{
    // Bump when a table changes; dbDelta then updates existing tables.
    private const VERSION = 1;
    private const OPTION  = 'chemlab_db_version';

    public static function register(): void
    {
        add_action('init', static function (): void {
            if ((int) get_option(self::OPTION) !== self::VERSION) {
                self::install();
            }
        });
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();

        // Only the first attempt per user and quiz is stored (UNIQUE user_quiz).
        dbDelta("CREATE TABLE {$wpdb->prefix}chemlab_quiz_attempts (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            quiz_id bigint(20) unsigned NOT NULL,
            group_id bigint(20) unsigned DEFAULT NULL,
            score_percent tinyint(3) unsigned NOT NULL,
            correct smallint(5) unsigned NOT NULL,
            total smallint(5) unsigned NOT NULL,
            answers longtext NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_quiz (user_id,quiz_id),
            KEY quiz_id (quiz_id)
        ) $charset;");

        update_option(self::OPTION, self::VERSION);
    }
}

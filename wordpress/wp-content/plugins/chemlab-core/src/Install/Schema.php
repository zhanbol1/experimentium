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
    private const VERSION = 3;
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

        // One saved attempt per user and quiz (UNIQUE user_quiz): the first one, unless the
        // teacher allowed a retake (retake_allowed = 1); then the next attempt replaces it.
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
            retake_allowed tinyint(1) unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY user_quiz (user_id,quiz_id),
            KEY quiz_id (quiz_id)
        ) $charset;");

        dbDelta("CREATE TABLE {$wpdb->prefix}chemlab_groups (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            teacher_id bigint(20) unsigned NOT NULL,
            name varchar(100) NOT NULL,
            invite_code varchar(10) NOT NULL,
            invite_active tinyint(1) unsigned NOT NULL DEFAULT 1,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY invite_code (invite_code),
            KEY teacher_id (teacher_id)
        ) $charset;");

        // One row per student and group; a declined student can ask again (status back to pending).
        dbDelta("CREATE TABLE {$wpdb->prefix}chemlab_group_members (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            group_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            status varchar(10) NOT NULL DEFAULT 'pending',
            requested_at datetime NOT NULL,
            decided_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY group_user (group_id,user_id),
            KEY user_id (user_id)
        ) $charset;");

        dbDelta("CREATE TABLE {$wpdb->prefix}chemlab_group_items (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            group_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned NOT NULL,
            added_by bigint(20) unsigned NOT NULL,
            position int(10) unsigned NOT NULL DEFAULT 0,
            added_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY group_lesson (group_id,lesson_id)
        ) $charset;");

        // A teacher's private comment to one student about one quiz; only that student sees it.
        dbDelta("CREATE TABLE {$wpdb->prefix}chemlab_quiz_comments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            quiz_id bigint(20) unsigned NOT NULL,
            student_id bigint(20) unsigned NOT NULL,
            teacher_id bigint(20) unsigned NOT NULL,
            comment text NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY teacher_student_quiz (teacher_id,student_id,quiz_id),
            KEY student_id (student_id)
        ) $charset;");

        update_option(self::OPTION, self::VERSION);
    }
}

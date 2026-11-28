<?php

declare(strict_types=1);

namespace ChemLab\Users;

/**
 * The student and teacher roles (PLAN.md section 4). Neither can create or edit lessons
 * or quizzes; teachers get the capability to manage their own groups.
 */
final class Roles
{
    // Bump when a role's capabilities change, so existing sites update them.
    private const VERSION = 2;
    private const OPTION  = 'chemlab_roles_version';

    public const SIGN_UP_ROLES = ['student', 'teacher'];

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
        remove_role('student');
        remove_role('teacher');
        add_role('student', __('Student', 'chemlab'), ['read' => true, 'chemlab_join_groups' => true]);
        add_role('teacher', __('Teacher', 'chemlab'), ['read' => true, 'chemlab_manage_groups' => true]);

        update_option(self::OPTION, self::VERSION);
    }
}

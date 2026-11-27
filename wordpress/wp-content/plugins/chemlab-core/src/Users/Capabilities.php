<?php

declare(strict_types=1);

namespace ChemLab\Users;

/**
 * Only administrators may create or edit lessons and quizzes (PLAN.md section 4).
 * The lesson and quiz post types use their own capabilities, granted here to the
 * administrator role only.
 */
final class Capabilities
{
    // Bump when the granted capabilities change, so existing sites pick them up.
    private const VERSION = 1;
    private const OPTION  = 'chemlab_caps_version';

    public static function register(): void
    {
        add_action('admin_init', static function (): void {
            if ((int) get_option(self::OPTION) !== self::VERSION) {
                self::grant();
            }
        });
    }

    public static function grant(): void
    {
        $admin = get_role('administrator');
        if ($admin === null) {
            return;
        }

        foreach (['lesson', 'quiz'] as $postType) {
            $object = get_post_type_object($postType);
            if ($object === null) {
                continue;
            }
            foreach ((array) $object->cap as $generic => $cap) {
                // edit_post, read_post and delete_post are meta capabilities mapped per post; 'read' everyone has.
                if (in_array($generic, ['edit_post', 'read_post', 'delete_post', 'read'], true)) {
                    continue;
                }
                $admin->add_cap($cap);
            }
        }

        update_option(self::OPTION, self::VERSION);
    }
}

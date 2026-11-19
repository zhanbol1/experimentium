<?php

declare(strict_types=1);

namespace ChemLab\Content;

/**
 * Tools → ChemLab import: one button that runs the Importer.
 */
final class ImportPage
{
    private const SLUG   = 'chemlab-import';
    private const ACTION = 'chemlab_import';

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            add_management_page(
                __('ChemLab import', 'chemlab'),
                __('ChemLab import', 'chemlab'),
                'manage_options',
                self::SLUG,
                [self::class, 'render']
            );
        });
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
    }

    public static function handle(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to import content.', 'chemlab'), 403);
        }
        check_admin_referer(self::ACTION);

        $report = (new Importer())->run();
        set_transient(self::reportKey(), $report, MINUTE_IN_SECONDS * 5);

        wp_safe_redirect(admin_url('tools.php?page=' . self::SLUG . '&done=1'));
        exit;
    }

    public static function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $report = isset($_GET['done']) ? get_transient(self::reportKey()) : false;
        delete_transient(self::reportKey());
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('ChemLab import', 'chemlab'); ?></h1>
            <p>
                <?php esc_html_e('Creates or updates lessons and quizzes from the JSON files in chemlab-core/content/lessons/. Run it after every git pull. Running it again never creates duplicates.', 'chemlab'); ?>
            </p>

            <?php if (is_array($report)) : ?>
                <?php self::notice('success', __('Created', 'chemlab'), $report['created']); ?>
                <?php self::notice('info', __('Updated', 'chemlab'), $report['updated']); ?>
                <?php self::notice('error', __('Errors', 'chemlab'), $report['errors']); ?>
                <?php if (! $report['created'] && ! $report['updated'] && ! $report['errors']) : ?>
                    <div class="notice notice-warning"><p><?php esc_html_e('No lesson files found.', 'chemlab'); ?></p></div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                <?php wp_nonce_field(self::ACTION); ?>
                <?php submit_button(__('Import', 'chemlab')); ?>
            </form>
        </div>
        <?php
    }

    private static function notice(string $type, string $label, array $items): void
    {
        if (! $items) {
            return;
        }
        ?>
        <div class="notice notice-<?php echo esc_attr($type); ?>">
            <p><strong><?php echo esc_html($label); ?> (<?php echo count($items); ?>)</strong></p>
            <ul>
                <?php foreach ($items as $item) : ?>
                    <li><?php echo esc_html($item); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }

    private static function reportKey(): string
    {
        return 'chemlab_import_report_' . get_current_user_id();
    }
}

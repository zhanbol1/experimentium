<?php

declare(strict_types=1);

namespace ChemLab;

use ChemLab\Content\ImportPage;
use ChemLab\Content\PostTypes;
use ChemLab\Rest\QuizRoutes;

final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [PostTypes::class, 'register']);
        add_action('init', static function (): void {
            load_plugin_textdomain('chemlab', false, dirname(plugin_basename(CHEMLAB_CORE_FILE)) . '/languages');
        });
        add_action('rest_api_init', [QuizRoutes::class, 'register']);

        if (is_admin()) {
            ImportPage::register();
        }
    }

    public static function activate(): void
    {
        // Post types must exist before rewrite rules are rebuilt, or /experiments/ returns 404.
        PostTypes::register();
        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }
}

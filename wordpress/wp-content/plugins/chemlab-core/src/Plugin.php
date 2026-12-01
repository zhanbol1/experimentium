<?php

declare(strict_types=1);

namespace ChemLab;

use ChemLab\Content\FeaturedLesson;
use ChemLab\Content\ImportPage;
use ChemLab\Content\Library;
use ChemLab\Content\LessonEditor;
use ChemLab\Content\LessonExport;
use ChemLab\Content\PostTypes;
use ChemLab\Content\Slugs;
use ChemLab\Content\Views;
use ChemLab\Dashboard\AdminPanel;
use ChemLab\Dashboard\Dashboard;
use ChemLab\Groups\Join;
use ChemLab\I18n\Language;
use ChemLab\Install\Schema;
use ChemLab\Rest\GroupsController;
use ChemLab\Rest\LessonsController;
use ChemLab\Rest\QuizController;
use ChemLab\Users\Auth;
use ChemLab\Users\Capabilities;
use ChemLab\Users\Roles;

final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [PostTypes::class, 'register']);
        Slugs::register();
        Schema::register();
        Language::register();
        Roles::register();
        Auth::register();
        Join::register();
        Dashboard::register();
        AdminPanel::register();
        QuizController::register();
        GroupsController::register();
        LessonsController::register();
        Views::register();
        Library::register();
        add_action('init', static function (): void {
            load_plugin_textdomain('chemlab', false, dirname(plugin_basename(CHEMLAB_CORE_FILE)) . '/languages');
        });

        if (is_admin()) {
            Capabilities::register();
            ImportPage::register();
            LessonEditor::register();
            LessonExport::register();
            FeaturedLesson::register();
        }
    }

    public static function activate(): void
    {
        // Post types must exist before rewrite rules are rebuilt, or /experiments/ returns 404.
        PostTypes::register();
        Schema::install();
        Roles::install();
        Capabilities::grant();
        Join::addRewriteRule();
        Dashboard::addRewriteRules();
        AdminPanel::addRewriteRule();
        Auth::addRewriteRules();
        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }
}

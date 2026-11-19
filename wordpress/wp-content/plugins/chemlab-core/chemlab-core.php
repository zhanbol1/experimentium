<?php
/**
 * Plugin Name: ChemLab Core
 * Description: Lessons, quizzes, groups and the demo content importer for ChemLab.
 * Version:     0.1.0
 * Requires PHP: 8.1
 * Text Domain: chemlab
 * Domain Path: /languages
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('CHEMLAB_CORE_FILE', __FILE__);
define('CHEMLAB_CORE_DIR', plugin_dir_path(__FILE__));

// ChemLab\Foo\Bar -> src/Foo/Bar.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'ChemLab\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }
    $file = CHEMLAB_CORE_DIR . 'src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

register_activation_hook(__FILE__, [ChemLab\Plugin::class, 'activate']);
register_deactivation_hook(__FILE__, [ChemLab\Plugin::class, 'deactivate']);

ChemLab\Plugin::boot();

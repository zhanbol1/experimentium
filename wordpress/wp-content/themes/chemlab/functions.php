<?php
/**
 * ChemLab theme — display helpers only.
 * Business logic belongs in the chemlab-core plugin.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

define('CHEMLAB_THEME_VERSION', '0.2.1');

add_action('after_setup_theme', static function (): void {
	add_theme_support('wp-block-styles');
	add_theme_support('editor-styles');
	add_editor_style('assets/css/main.css');
	load_theme_textdomain('chemlab', get_template_directory() . '/languages');

	register_nav_menus([
		'primary' => __('Primary', 'chemlab'),
	]);
});

/**
 * Ensure the About Us page exists at /about/.
 */
add_action('init', static function (): void {
	$existing = get_page_by_path('about');
	if ($existing instanceof WP_Post) {
		return;
	}

	wp_insert_post([
		'post_type'    => 'page',
		'post_name'    => 'about',
		'post_title'   => __('About us', 'chemlab'),
		'post_status'  => 'publish',
		'post_content' => '',
	]);
}, 20);

add_action('wp_enqueue_scripts', static function (): void {
	wp_enqueue_style(
		'chemlab-fonts',
		'https://fonts.bunny.net/css?family=space-grotesk:500,600,700|source-sans-3:400,500,600,700&display=swap',
		[],
		null
	);

	wp_enqueue_style(
		'chemlab-main',
		get_template_directory_uri() . '/assets/css/main.css',
		['chemlab-fonts'],
		CHEMLAB_THEME_VERSION
	);

	if (is_singular('lesson')) {
		wp_enqueue_script(
			'chemlab-lesson-tabs',
			get_template_directory_uri() . '/assets/js/lesson-tabs.js',
			[],
			CHEMLAB_THEME_VERSION,
			true
		);
	}
});

add_action('init', static function (): void {
	register_block_pattern_category('chemlab', [
		'label' => __('ChemLab', 'chemlab'),
	]);
});

/**
 * @param int|null $post_id
 * @return array{symbol:string,number:int}
 */
function chemlab_lesson_element(?int $post_id = null): array
{
	$post_id = $post_id ?: get_the_ID();
	return [
		'symbol' => (string) get_post_meta($post_id, 'element_symbol', true),
		'number' => (int) get_post_meta($post_id, 'element_number', true),
	];
}

/**
 * @return list<string>
 */
function chemlab_lesson_materials_labels(?int $post_id = null): array
{
	$post_id   = $post_id ?: get_the_ID();
	$materials = get_post_meta($post_id, 'materials', true);
	$labels    = ['Video', 'Quiz'];

	if (is_array($materials)) {
		foreach ($materials as $item) {
			$type = is_array($item) ? ($item['type'] ?? '') : '';
			if ($type === 'simulator') {
				$labels[] = 'Simulator';
			} elseif ($type === 'presentation') {
				$labels[] = 'Presentation';
			} elseif ($type === 'model') {
				$labels[] = '3D Model';
			} elseif ($type === 'document') {
				$labels[] = 'Document';
			}
		}
	}

	return array_values(array_unique($labels));
}

function chemlab_term_name(string $taxonomy, ?int $post_id = null): string
{
	$post_id = $post_id ?: get_the_ID();
	$terms   = get_the_terms($post_id, $taxonomy);
	if (! is_array($terms) || $terms === []) {
		return '';
	}
	return $terms[0]->name;
}

require get_template_directory() . '/inc/template-tags.php';

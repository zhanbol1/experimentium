<?php
/**
 * ChemLab theme — display helpers only.
 * Business logic belongs in the chemlab-core plugin.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

define('CHEMLAB_THEME_VERSION', '0.1.0');

add_action('after_setup_theme', static function (): void {
	add_theme_support('wp-block-styles');
	add_theme_support('editor-styles');
	add_editor_style('assets/css/main.css');
	load_theme_textdomain('chemlab', get_template_directory() . '/languages');

	register_nav_menus([
		'primary' => __('Primary', 'chemlab'),
	]);
});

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

		if (chemlab_lesson_has_pdf((int) get_queried_object_id())) {
			wp_enqueue_script_module(
				'chemlab-pdf-viewer',
				get_template_directory_uri() . '/assets/js/pdf-viewer.js',
				[],
				CHEMLAB_THEME_VERSION
			);
		}
	}
});

/**
 * The header is a static block part; this fills its "chemlab:dashboard" menu spot (signed-in
 * users only) and its "chemlab:account" spot with
 * Sign in for guests, or the user's name and Sign out.
 */
add_filter('render_block_core/html', static function (string $html): string {
	if (! str_contains($html, '<!-- chemlab:account -->')) {
		return $html;
	}

	// The Dashboard menu item is only for signed-in users.
	$dashboard = '';
	if (is_user_logged_in()) {
		$url       = class_exists(\ChemLab\Dashboard\Dashboard::class) ? \ChemLab\Dashboard\Dashboard::url() : home_url('/dashboard/');
		$dashboard = sprintf('<li><a href="%s">%s</a></li>', esc_url($url), esc_html__('Dashboard', 'chemlab'));
	}
	$html = str_replace('<!-- chemlab:dashboard -->', $dashboard, $html);
	if (is_user_logged_in()) {
		$account = sprintf(
			'<span class="chemlab-header__user">%s</span> <a class="chemlab-btn chemlab-btn--ghost" href="%s">%s</a>',
			esc_html(wp_get_current_user()->display_name),
			esc_url(wp_logout_url(home_url('/'))),
			esc_html__('Sign out', 'chemlab')
		);
	} else {
		$sign_in = class_exists(\ChemLab\Users\Auth::class) ? \ChemLab\Users\Auth::url('sign-in') : wp_login_url();
		$account = sprintf('<a class="chemlab-btn chemlab-btn--yellow" href="%s">%s</a>', esc_url($sign_in), esc_html__('Sign in', 'chemlab'));
	}

	return str_replace('<!-- chemlab:account -->', $account, $html);
});

add_action('init', static function (): void {
	register_block_pattern_category('chemlab', [
		'label' => __('ChemLab', 'chemlab'),
	]);
});

/**
 * Preview picture for a lesson card: the YouTube thumbnail of its video, or else the
 * first page of its first PDF (WordPress makes that picture when the PDF is uploaded).
 */
function chemlab_lesson_preview(?int $post_id = null): string
{
	$post_id = $post_id ?: get_the_ID();

	foreach (['youtube_id_ru', 'youtube_id_ky'] as $key) {
		$video = (string) get_post_meta($post_id, $key, true);
		if ($video !== '') {
			return 'https://i.ytimg.com/vi/' . rawurlencode($video) . '/hqdefault.jpg';
		}
	}

	foreach ((array) get_post_meta($post_id, 'materials', true) as $item) {
		$attachment = is_array($item) ? (int) ($item['attachment_id'] ?? 0) : 0;
		$url        = $attachment ? wp_get_attachment_image_url($attachment, 'large') : false;
		if ($url) {
			return $url;
		}
	}

	return '';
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

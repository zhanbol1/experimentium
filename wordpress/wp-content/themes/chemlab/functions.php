<?php
/**
 * ChemLab theme — display helpers only.
 * Business logic belongs in the chemlab-core plugin.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

define('CHEMLAB_THEME_VERSION', '0.3.3');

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

	wp_enqueue_script(
		'chemlab-header',
		get_template_directory_uri() . '/assets/js/header.js',
		[],
		CHEMLAB_THEME_VERSION,
		true
	);

	if (is_post_type_archive('lesson')) {
		wp_enqueue_script(
			'chemlab-library',
			get_template_directory_uri() . '/assets/js/library.js',
			[],
			CHEMLAB_THEME_VERSION,
			true
		);
	}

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
 * What a lesson offers ("Video · Quiz · Simulator"), from its `material` terms. chemlab-core sets
 * those terms from the lesson's real content on save, so the labels match the library's
 * Materials filter.
 *
 * @return list<string>
 */
function chemlab_lesson_materials_labels(?int $post_id = null): array
{
	$post_id = $post_id ?: get_the_ID();
	$names   = [
		'video'        => __('Video', 'chemlab'),
		'quiz'         => __('Quiz', 'chemlab'),
		'simulator'    => __('Simulator', 'chemlab'),
		'presentation' => __('Presentation', 'chemlab'),
		'document'     => __('Document', 'chemlab'),
	];
	$terms = get_the_terms($post_id, 'material');
	$have  = is_array($terms) ? wp_list_pluck($terms, 'slug') : [];

	// Fixed order (Video first), only the known materials.
	return array_values(array_intersect_key($names, array_flip($have)));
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

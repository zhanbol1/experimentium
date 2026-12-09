<?php
/**
 * ChemLab theme — display helpers only.
 * Business logic belongs in the chemlab-core plugin.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

define('CHEMLAB_THEME_VERSION', '0.3.5');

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
	if (str_contains($html, 'chemlab-footer')) {
		return chemlab_translate_static($html, [
			'>Chemistry experiments for grades 10–12. Watch, practise, and prepare for the ORT exam.<' => __('Chemistry experiments for grades 10–12. Watch, practise, and prepare for the ORT exam.', 'chemlab'),
			'>Explore<'             => __('Explore', 'chemlab'),
			'>Experiments library<' => __('Experiments library', 'chemlab'),
			'>About us<'            => __('About us', 'chemlab'),
			'>Create an account<'   => __('Create an account', 'chemlab'),
			'>Dashboard<'           => __('Dashboard', 'chemlab'),
			'>Contact<'             => __('Contact', 'chemlab'),
			'>© ChemistryLab · Demo build for class<' => __('© ChemistryLab · Demo build for class', 'chemlab'),
		]);
	}
	if (! str_contains($html, '<!-- chemlab:account -->')) {
		return $html;
	}

	$html = chemlab_translate_static($html, [
		'>Home<'                => __('Home', 'chemlab'),
		'>Experiments<'         => __('Experiments', 'chemlab'),
		'>About us<'            => __('About us', 'chemlab'),
		'aria-label="Menu"'     => 'aria-label="' . esc_attr__('Menu', 'chemlab') . '"',
		'aria-label="Primary"'  => 'aria-label="' . esc_attr__('Main menu', 'chemlab') . '"',
	]);
	$html = str_replace('<!-- chemlab:lang -->', chemlab_language_switch(), $html);

	// The Dashboard menu item is only for signed-in users.
	$dashboard = '';
	if (is_user_logged_in()) {
		$url       = class_exists(\ChemLab\Dashboard\Dashboard::class) ? \ChemLab\Dashboard\Dashboard::url() : home_url('/dashboard/');
		$dashboard = sprintf('<li><a href="%s">%s</a></li>', esc_url($url), esc_html__('Dashboard', 'chemlab'));
	}
	$html = str_replace('<!-- chemlab:dashboard -->', $dashboard, $html);
	$who  = '';
	if (is_user_logged_in()) {
		// Only the first name fits next to the role badge; the full name is on the dashboard.
		$user    = wp_get_current_user();
		$name    = esc_html($user->first_name !== '' ? $user->first_name : $user->display_name);
		$role    = chemlab_current_role();
		$badge   = $role ? sprintf('<span class="chemlab-role chemlab-role--%s">%s</span>', esc_attr($role['key']), esc_html($role['label'])) : '';
		$account = sprintf(
			'<span class="chemlab-header__user">%s</span> %s <a class="chemlab-btn chemlab-btn--ghost" href="%s">%s</a>',
			$name,
			$badge,
			esc_url(wp_logout_url(home_url('/'))),
			esc_html__('Sign out', 'chemlab')
		);
		// Phones have no room for the name in the bar, so the open menu shows it.
		$who = sprintf(
			'<p class="chemlab-header__who"><span>%s</span> <strong>%s</strong> %s</p>',
			esc_html__('Signed in as', 'chemlab'),
			$name,
			$badge
		);
	} else {
		$sign_in = class_exists(\ChemLab\Users\Auth::class) ? \ChemLab\Users\Auth::url('sign-in') : wp_login_url();
		$account = sprintf('<a class="chemlab-btn chemlab-btn--yellow" href="%s">%s</a>', esc_url($sign_in), esc_html__('Sign in', 'chemlab'));
	}
	$html = str_replace('<!-- chemlab:who -->', $who, $html);

	return str_replace('<!-- chemlab:account -->', $account, $html);
});

/**
 * Swaps the English texts of a static block part (header, footer) for their translations.
 * Keys include the surrounding markup ('>Home<') so only whole texts are replaced.
 *
 * @param array<string, string> $texts English markup => translated markup.
 */
function chemlab_translate_static(string $html, array $texts): string
{
	foreach ($texts as $english => $translated) {
		if (str_starts_with($english, '>')) {
			$translated = '>' . esc_html($translated) . '<';
		}
		$html = str_replace($english, $translated, $html);
	}

	return $html;
}

/**
 * EN / RU / KY links. chemlab-core remembers the choice (ChemLab\I18n\Language).
 */
function chemlab_language_switch(): string
{
	if (! class_exists(\ChemLab\I18n\Language::class)) {
		return '';
	}
	$names   = [
		'en' => 'English',
		'ru' => 'Русский',
		'ky' => 'Кыргызча',
	];
	$current = \ChemLab\I18n\Language::current();
	$links   = '';
	foreach ($names as $code => $name) {
		$links .= sprintf(
			'<a href="%s" lang="%s" hreflang="%s" title="%s"%s>%s</a>',
			esc_url(\ChemLab\I18n\Language::url($code)),
			esc_attr($code),
			esc_attr($code),
			esc_attr($name),
			$code === $current ? ' class="is-active" aria-current="true"' : '',
			esc_html(strtoupper($code))
		);
	}

	return sprintf('<div class="chemlab-lang" role="group" aria-label="%s">%s</div>', esc_attr__('Language', 'chemlab'), $links);
}

/**
 * The signed-in user's ChemLab role for the header badge, or null for other roles.
 *
 * @return array{key: string, label: string}|null
 */
function chemlab_current_role(): ?array
{
	$user = wp_get_current_user();
	if (user_can($user, 'manage_options')) {
		return ['key' => 'admin', 'label' => __('Admin', 'chemlab')];
	}
	if (in_array('teacher', (array) $user->roles, true)) {
		return ['key' => 'teacher', 'label' => __('Teacher', 'chemlab')];
	}
	if (in_array('student', (array) $user->roles, true)) {
		return ['key' => 'student', 'label' => __('Student', 'chemlab')];
	}

	return null;
}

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

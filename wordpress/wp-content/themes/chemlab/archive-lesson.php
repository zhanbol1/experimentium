<?php
/**
 * Experiments library — /experiments/ (design p.3): filters, search, sort.
 * The query itself is built in chemlab-core (Content\Library); this template only shows it.
 * The whole page is one GET form, so it works without JS; assets/js/library.js applies
 * changes right away and keeps the address short (?grade=10,11).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

$library   = class_exists(\ChemLab\Content\Library::class);
$selection = $library
	? \ChemLab\Content\Library::selection()
	: ['grade' => [], 'topic' => [], 'material' => [], 's' => '', 'sort' => 'newest'];
$base      = (string) (get_post_type_archive_link('lesson') ?: home_url('/experiments/'));
$found     = (int) $GLOBALS['wp_query']->found_posts;

$options = [
	'grade'    => [],
	'material' => [
		'video'        => __('Video', 'chemlab'),
		'quiz'         => __('Quiz', 'chemlab'),
		'simulator'    => __('Simulator', 'chemlab'),
		'presentation' => __('Presentation', 'chemlab'),
		'document'     => __('Document', 'chemlab'),
	],
	'topic'    => [],
];
foreach (['10', '11', '12'] as $grade) {
	/* translators: %s: grade number */
	$options['grade'][$grade] = sprintf(__('Grade %s', 'chemlab'), $grade);
}
$topics = get_terms(['taxonomy' => 'topic', 'hide_empty' => true, 'orderby' => 'name']);
foreach (is_array($topics) ? $topics : [] as $term) {
	$options['topic'][$term->slug] = $term->name;
}
// Keep a chosen topic visible even if it has no lessons right now.
foreach ($selection['topic'] as $slug) {
	if (! isset($options['topic'][$slug])) {
		$term                     = get_term_by('slug', $slug, 'topic');
		$options['topic'][$slug] = $term ? $term->name : $slug;
	}
}

// Removable chips for the active filters and search.
$chips = [];
if ($library) {
	foreach (['grade', 'material', 'topic'] as $taxonomy) {
		foreach ($selection[$taxonomy] as $slug) {
			$without            = $selection;
			$without[$taxonomy] = array_values(array_diff($selection[$taxonomy], [$slug]));
			$chips[]            = [$options[$taxonomy][$slug] ?? $slug, \ChemLab\Content\Library::url($without)];
		}
	}
	if ($selection['s'] !== '') {
		/* translators: %s: search words */
		$chips[] = [sprintf(__('“%s”', 'chemlab'), $selection['s']), \ChemLab\Content\Library::url(['s' => ''] + $selection)];
	}
}
$filtered = $chips !== [];
?>

<main class="chemlab-library">
	<form class="chemlab-wrap" method="get" action="<?php echo esc_url($base); ?>" data-chemlab-library>
		<header class="chemlab-library__head">
			<div>
				<h1><?php esc_html_e('Experiments library', 'chemlab'); ?></h1>
				<p><?php esc_html_e('Chemistry experiment videos and quizzes for grades 10–12.', 'chemlab'); ?></p>
			</div>
			<div class="chemlab-search" role="search">
				<label class="screen-reader-text" for="chemlab-library-search"><?php esc_html_e('Search experiments', 'chemlab'); ?></label>
				<svg class="chemlab-search__icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
				<input id="chemlab-library-search" type="search" name="s" value="<?php echo esc_attr($selection['s']); ?>" placeholder="<?php esc_attr_e('Experiment name or topic', 'chemlab'); ?>">
				<button class="chemlab-btn chemlab-btn--green" type="submit"><?php esc_html_e('Search', 'chemlab'); ?></button>
			</div>
		</header>

		<div class="chemlab-library__layout">
			<details class="chemlab-filters" open data-chemlab-filters>
				<summary class="chemlab-filters__toggle">
					<?php esc_html_e('Filters', 'chemlab'); ?>
					<?php if ($filtered) : ?>
						<span class="chemlab-filters__badge"><?php echo esc_html((string) count($chips)); ?></span>
					<?php endif; ?>
				</summary>

				<div class="chemlab-filters__body">
					<?php
					chemlab_render_filter_group('grade', __('Grade', 'chemlab'), $options['grade'], $selection['grade']);
					chemlab_render_filter_group('material', __('Materials', 'chemlab'), $options['material'], $selection['material']);
					chemlab_render_filter_group('topic', __('Topic', 'chemlab'), $options['topic'], $selection['topic']);
					?>

					<div class="chemlab-filters__actions">
						<button type="submit" class="chemlab-btn chemlab-btn--green chemlab-filters__apply"><?php esc_html_e('Apply filters', 'chemlab'); ?></button>
						<a class="chemlab-filters__reset" href="<?php echo esc_url($base); ?>"><?php esc_html_e('Reset filters', 'chemlab'); ?></a>
					</div>
				</div>
			</details>

			<section class="chemlab-library__results" aria-labelledby="chemlab-library-found">
				<div class="chemlab-library__toolbar">
					<div class="chemlab-library__found">
						<p id="chemlab-library-found" role="status">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: %s: number of lessons, wrapped in <strong> */
									_n('Found: %s experiment', 'Found: %s experiments', $found, 'chemlab'),
									'<strong>' . esc_html(number_format_i18n($found)) . '</strong>'
								),
								['strong' => []]
							);
							?>
						</p>
						<?php if ($chips) : ?>
							<ul class="chemlab-chips" aria-label="<?php esc_attr_e('Active filters', 'chemlab'); ?>">
								<?php foreach ($chips as [$label, $url]) : ?>
									<li>
										<a class="chemlab-chips__chip" href="<?php echo esc_url($url); ?>">
											<span><?php echo esc_html($label); ?></span>
											<span class="screen-reader-text"><?php esc_html_e('(remove filter)', 'chemlab'); ?></span>
											<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17"/></svg>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>

					<div class="chemlab-sort">
						<label for="chemlab-library-sort"><?php esc_html_e('Sort by', 'chemlab'); ?></label>
						<select id="chemlab-library-sort" name="sort">
							<option value="newest" <?php selected($selection['sort'], 'newest'); ?>><?php esc_html_e('Newest', 'chemlab'); ?></option>
							<option value="popular" <?php selected($selection['sort'], 'popular'); ?>><?php esc_html_e('Popular', 'chemlab'); ?></option>
						</select>
					</div>
				</div>

				<?php if (have_posts()) : ?>
					<div class="chemlab-card-grid chemlab-library__grid">
						<?php
						while (have_posts()) {
							the_post();
							chemlab_render_lesson_card(get_the_ID());
						}
						?>
					</div>
					<div class="chemlab-library__pages">
						<?php the_posts_pagination(['mid_size' => 1]); ?>
					</div>
				<?php else : ?>
					<div class="chemlab-library__empty">
						<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3"/><path d="M7.5 15h9"/></svg>
						<?php if ($filtered) : ?>
							<h2><?php esc_html_e('No experiments match these filters', 'chemlab'); ?></h2>
							<p><?php esc_html_e('Try removing a filter or searching for a different word.', 'chemlab'); ?></p>
							<a class="chemlab-btn chemlab-btn--green" href="<?php echo esc_url($base); ?>"><?php esc_html_e('Show all experiments', 'chemlab'); ?></a>
						<?php else : ?>
							<h2><?php esc_html_e('No experiments yet', 'chemlab'); ?></h2>
							<p><?php esc_html_e('Lessons will appear here once they are added.', 'chemlab'); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>
		</div>
	</form>
</main>

<?php
chemlab_document_end();

<?php
/**
 * Experiments library — /experiments/
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

$grades = get_terms([
	'taxonomy'   => 'grade',
	'hide_empty' => false,
]);
$topics = get_terms([
	'taxonomy'   => 'topic',
	'hide_empty' => false,
]);
$materials = get_terms([
	'taxonomy'   => 'material',
	'hide_empty' => false,
]);
?>

<main class="chemlab-library">
	<div class="chemlab-wrap">
		<header class="chemlab-section__head" style="margin-top:0.5rem">
			<div>
				<h1><?php esc_html_e('Experiments library', 'chemlab'); ?></h1>
				<p><?php esc_html_e('Browse chemistry lessons by grade, topic, and materials.', 'chemlab'); ?></p>
			</div>
		</header>

		<div class="chemlab-library__layout">
			<aside class="chemlab-filters" aria-label="<?php esc_attr_e('Filters', 'chemlab'); ?>">
				<h2><?php esc_html_e('Filters', 'chemlab'); ?></h2>

				<div class="chemlab-filters__group">
					<h3><?php esc_html_e('Grade', 'chemlab'); ?></h3>
					<?php if (! is_wp_error($grades) && $grades) : ?>
						<?php foreach ($grades as $term) : ?>
							<label>
								<input type="checkbox" disabled>
								<?php echo esc_html($term->name); ?>
							</label>
						<?php endforeach; ?>
					<?php else : ?>
						<label><input type="checkbox" disabled> 10</label>
						<label><input type="checkbox" disabled> 11</label>
						<label><input type="checkbox" disabled> 12</label>
					<?php endif; ?>
					<p style="margin:0.5rem 0 0;font-size:0.8rem;color:var(--chemlab-muted)">
						<?php esc_html_e('Interactive filters come next (JS + query).', 'chemlab'); ?>
					</p>
				</div>

				<div class="chemlab-filters__group">
					<h3><?php esc_html_e('Topic', 'chemlab'); ?></h3>
					<?php if (! is_wp_error($topics) && $topics) : ?>
						<?php foreach ($topics as $term) : ?>
							<label>
								<input type="checkbox" disabled>
								<?php echo esc_html($term->name); ?>
							</label>
						<?php endforeach; ?>
					<?php else : ?>
						<p style="margin:0;color:var(--chemlab-muted);font-size:0.9rem"><?php esc_html_e('No topics yet', 'chemlab'); ?></p>
					<?php endif; ?>
				</div>

				<div class="chemlab-filters__group">
					<h3><?php esc_html_e('Materials', 'chemlab'); ?></h3>
					<?php if (! is_wp_error($materials) && $materials) : ?>
						<?php foreach ($materials as $term) : ?>
							<label>
								<input type="checkbox" disabled>
								<?php echo esc_html($term->name); ?>
							</label>
						<?php endforeach; ?>
					<?php else : ?>
						<label><input type="checkbox" disabled> Video</label>
						<label><input type="checkbox" disabled> Quiz</label>
					<?php endif; ?>
				</div>
			</aside>

			<section>
				<div class="chemlab-library__toolbar">
					<p>
						<?php
						printf(
							/* translators: %d: number of lessons */
							esc_html(_n('%d experiment', '%d experiments', (int) $GLOBALS['wp_query']->found_posts, 'chemlab')),
							(int) $GLOBALS['wp_query']->found_posts
						);
						?>
					</p>
					<form class="chemlab-search" role="search" method="get" action="<?php echo esc_url(get_post_type_archive_link('lesson') ?: home_url('/experiments/')); ?>">
						<label class="screen-reader-text" for="chemlab-library-search"><?php esc_html_e('Search experiments', 'chemlab'); ?></label>
						<input id="chemlab-library-search" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="<?php esc_attr_e('Search…', 'chemlab'); ?>">
						<button class="chemlab-btn chemlab-btn--green" type="submit"><?php esc_html_e('Search', 'chemlab'); ?></button>
					</form>
				</div>

				<?php if (have_posts()) : ?>
					<div class="chemlab-card-grid">
						<?php
						while (have_posts()) {
							the_post();
							chemlab_render_lesson_card(get_the_ID());
						}
						?>
					</div>
					<div style="margin-top:1.5rem">
						<?php the_posts_pagination(); ?>
					</div>
				<?php else : ?>
					<div class="chemlab-panel">
						<p><?php esc_html_e('No experiments found. Import demo content from Tools → ChemLab import.', 'chemlab'); ?></p>
					</div>
				<?php endif; ?>
			</section>
		</div>
	</div>
</main>

<?php
chemlab_document_end();

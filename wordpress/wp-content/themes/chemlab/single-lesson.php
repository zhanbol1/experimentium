<?php
/**
 * Single lesson — material switcher (presentation / video / 3D / simulator / quiz).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

the_post();

$grade   = chemlab_term_name('grade');
$topic   = chemlab_term_name('topic');
$element = chemlab_lesson_element();
?>

<main class="chemlab-lesson">
	<div class="chemlab-wrap">
		<header class="chemlab-lesson__header">
			<div class="chemlab-lesson__meta">
				<?php if ($grade !== '') : ?>
					<span class="chemlab-chip"><?php echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
				<?php endif; ?>
				<?php if ($topic !== '') : ?>
					<span class="chemlab-chip"><?php echo esc_html($topic); ?></span>
				<?php endif; ?>
			</div>
			<div class="chemlab-lesson__title-row">
				<div>
					<h1><?php the_title(); ?></h1>
					<p class="chemlab-lesson__materials-line">
						<?php esc_html_e('Materials:', 'chemlab'); ?>
						<?php echo esc_html(implode(' · ', chemlab_lesson_materials_labels())); ?>
					</p>
				</div>
				<?php
				chemlab_render_element_tile(
					$element['symbol'] !== '' ? $element['symbol'] : '?',
					$element['number'] > 0 ? $element['number'] : 0,
					'',
					'yellow'
				);
				?>
			</div>
		</header>

		<?php chemlab_render_lesson_activity_switcher(get_the_ID()); ?>
	</div>
</main>

<?php
chemlab_document_end();

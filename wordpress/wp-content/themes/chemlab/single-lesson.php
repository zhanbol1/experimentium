<?php
/**
 * Single lesson — video, About / Quiz tabs, materials & safety.
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

the_post();

$grade = chemlab_term_name('grade');
$topic = chemlab_term_name('topic');
$element = chemlab_lesson_element();
?>

<main class="chemlab-lesson">
	<div class="chemlab-wrap">
		<div class="chemlab-lesson__top">
			<div>
				<div class="chemlab-lesson__meta">
					<?php if ($grade !== '') : ?>
						<span class="chemlab-chip"><?php echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
					<?php endif; ?>
					<?php if ($topic !== '') : ?>
						<span class="chemlab-chip"><?php echo esc_html($topic); ?></span>
					<?php endif; ?>
				</div>

				<h1><?php the_title(); ?></h1>
				<?php chemlab_render_lesson_video(get_the_ID()); ?>
			</div>

			<aside class="chemlab-side-card">
				<h2><?php esc_html_e('Element', 'chemlab'); ?></h2>
				<?php
				chemlab_render_element_tile(
					$element['symbol'] !== '' ? $element['symbol'] : '?',
					$element['number'] > 0 ? $element['number'] : 0,
					'',
					'yellow'
				);
				?>
				<p style="margin:1rem 0 0;color:var(--chemlab-muted);font-size:0.92rem">
					<?php esc_html_e('Materials:', 'chemlab'); ?>
					<?php echo esc_html(implode(' · ', chemlab_lesson_materials_labels())); ?>
				</p>
			</aside>
		</div>

		<div data-chemlab-tabs>
			<div class="chemlab-tabs" role="tablist" aria-label="<?php esc_attr_e('Lesson sections', 'chemlab'); ?>">
				<button type="button" role="tab" class="is-active" aria-selected="true" data-tab="about"><?php esc_html_e('About', 'chemlab'); ?></button>
				<button type="button" role="tab" aria-selected="false" data-tab="quiz"><?php esc_html_e('Quiz', 'chemlab'); ?></button>
			</div>

			<div class="chemlab-panel" data-panel="about" role="tabpanel">
				<?php chemlab_render_lesson_about(get_the_ID()); ?>
			</div>

			<div class="chemlab-panel" data-panel="quiz" role="tabpanel" hidden>
				<div class="chemlab-quiz-placeholder">
					<p><?php esc_html_e('Quiz tab is ready for the quiz UI (Person B / backend).', 'chemlab'); ?></p>
					<p><?php esc_html_e('This lesson already has 5 imported questions in ChemLab Core.', 'chemlab'); ?></p>
				</div>
			</div>
		</div>
	</div>
</main>

<?php
chemlab_document_end();

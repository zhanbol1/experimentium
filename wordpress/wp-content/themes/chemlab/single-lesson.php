<?php
/**
 * Single lesson — video, About (extra materials) / Quiz tabs.
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

the_post();

$grade = chemlab_term_name('grade');
?>

<main class="chemlab-lesson">
	<div class="chemlab-wrap">
		<div class="chemlab-lesson__top">
			<div>
				<div class="chemlab-lesson__meta">
					<?php if ($grade !== '') : ?>
						<span class="chemlab-chip"><?php echo esc_html(sprintf(__('Grade %s', 'chemlab'), $grade)); ?></span>
					<?php endif; ?>
				</div>

				<h1><?php the_title(); ?></h1>
				<?php chemlab_render_lesson_video(get_the_ID()); ?>
			</div>

			<aside class="chemlab-side-card">
				<h2><?php esc_html_e('In this lesson', 'chemlab'); ?></h2>
				<p style="margin:0;color:var(--chemlab-muted);font-size:0.92rem">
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
				<?php if (class_exists(\ChemLab\Quiz\QuizView::class)) : ?>
					<?php \ChemLab\Quiz\QuizView::render(get_the_ID()); ?>
				<?php else : ?>
					<p class="chemlab-quiz-placeholder"><?php esc_html_e('The quiz needs the ChemLab Core plugin.', 'chemlab'); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</main>

<?php
chemlab_document_end();

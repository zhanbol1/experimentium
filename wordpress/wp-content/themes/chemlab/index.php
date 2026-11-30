<?php
/**
 * Fallback index template.
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();
?>

<main class="chemlab-section">
	<div class="chemlab-wrap">
		<?php if (have_posts()) : ?>
			<div class="chemlab-card-grid">
				<?php
				while (have_posts()) {
					the_post();
					if (get_post_type() === 'lesson') {
						chemlab_render_lesson_card(get_the_ID());
					} else {
						?>
						<article class="chemlab-panel">
							<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<?php the_excerpt(); ?>
						</article>
						<?php
					}
				}
				?>
			</div>
		<?php else : ?>
			<div class="chemlab-panel">
				<p><?php esc_html_e('Nothing found.', 'chemlab'); ?></p>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
chemlab_document_end();

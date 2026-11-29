<?php
/**
 * Single lesson — breadcrumb, title with previous/next lesson, and big tabs:
 * Video / Presentations / Simulators / Quiz (only the ones the lesson has).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();

the_post();
?>

<main class="chemlab-lesson">
	<div class="chemlab-wrap">
		<?php chemlab_render_lesson_breadcrumb(get_the_ID()); ?>

		<header class="chemlab-lesson__head">
			<h1><?php the_title(); ?></h1>
			<?php chemlab_render_lesson_pager(); ?>
		</header>

		<?php chemlab_render_lesson_tabs(get_the_ID()); ?>
	</div>
</main>

<?php
chemlab_document_end();

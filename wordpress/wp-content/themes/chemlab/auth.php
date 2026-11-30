<?php
/**
 * Sign in / Sign up (design p.6). The form itself comes from chemlab-core (AuthView).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();
?>

<main class="chemlab-auth-page">
	<div class="chemlab-wrap chemlab-auth-page__grid">
		<section class="chemlab-auth-page__intro" aria-labelledby="chemlab-auth-title">
			<h1 id="chemlab-auth-title"><?php esc_html_e('Your chemistry progress — all in one dashboard', 'chemlab'); ?></h1>
			<ul class="chemlab-auth-page__benefits">
				<li><?php esc_html_e('Quiz results are saved', 'chemlab'); ?></li>
				<li><?php esc_html_e('Join your teacher\'s groups with an invite link', 'chemlab'); ?></li>
				<li><?php esc_html_e('Teachers add lessons to their groups and follow results', 'chemlab'); ?></li>
			</ul>
			<?php echo do_blocks('<!-- wp:pattern {"slug":"chemlab/element-tiles"} /-->'); ?>
		</section>

		<section class="chemlab-auth-page__card">
			<?php \ChemLab\Users\AuthView::render(); ?>
		</section>
	</div>
</main>

<?php
chemlab_document_end();

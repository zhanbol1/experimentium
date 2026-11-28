<?php
/**
 * Invite link page /join/{code}/. The content comes from chemlab-core (Join::render).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();
?>

<main class="chemlab-join-page">
	<div class="chemlab-wrap">
		<section class="chemlab-join-page__card">
			<?php \ChemLab\Groups\Join::render(); ?>
		</section>
	</div>
</main>

<?php
chemlab_document_end();

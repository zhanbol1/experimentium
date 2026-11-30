<?php
/**
 * /admin-panel/. The content comes from chemlab-core (AdminPanel::render).
 */

declare(strict_types=1);

require get_template_directory() . '/inc/layout.php';

chemlab_document_start();
?>

<main class="chemlab-dash-page">
	<div class="chemlab-wrap">
		<?php \ChemLab\Dashboard\AdminPanel::render(); ?>
	</div>
</main>

<?php
chemlab_document_end();

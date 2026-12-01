<?php
/**
 * Fallback admin panel page, used only when the active theme has no admin-panel.php.
 */

declare(strict_types=1);

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<main style="max-width:72rem;margin:2rem auto;padding:0 1rem">
		<?php \ChemLab\Dashboard\AdminPanel::render(); ?>
	</main>
	<?php wp_footer(); ?>
</body>
</html>

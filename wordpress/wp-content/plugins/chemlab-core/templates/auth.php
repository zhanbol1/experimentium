<?php
/**
 * Fallback sign-in / sign-up page, used only when the active theme has no auth.php.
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
	<main style="max-width:32rem;margin:2rem auto;padding:0 1rem">
		<?php \ChemLab\Users\AuthView::render(); ?>
	</main>
	<?php wp_footer(); ?>
</body>
</html>

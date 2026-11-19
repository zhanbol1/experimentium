<?php
/**
 * Shared HTML chrome for hybrid PHP templates.
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
	exit;
}

function chemlab_document_start(): void
{
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php block_template_part('header'); ?>
	<?php
}

function chemlab_document_end(): void
{
	block_template_part('footer');
	wp_footer();
	?>
</body>
</html>
	<?php
}

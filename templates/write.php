<?php
/**
 * Blank write desk template — no theme / Elementor header or footer.
 *
 * @package TheITBearBlogWriter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'tibbw-write-shell' ); ?>>
<?php wp_body_open(); ?>
<div class="tibbw-app">
	<?php TIBBW_Shell::render_topbar(); ?>
	<main class="tibbw-main">
		<?php
		while ( have_posts() ) {
			the_post();
			the_content();
		}
		?>
	</main>
	<?php TIBBW_Credit::render(); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>

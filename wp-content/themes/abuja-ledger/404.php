<?php get_header(); ?>
<main id="main" class="wrap page-main">
	<h1><?php esc_html_e( 'Page not found', 'abuja-ledger' ); ?></h1>
	<p><?php esc_html_e( 'The address may be wrong, or the page has moved.', 'abuja-ledger' ); ?></p>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the front page', 'abuja-ledger' ); ?></a></p>
</main>
<?php
get_footer();

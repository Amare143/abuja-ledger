<?php
get_header();
the_post();
$has_directory = has_shortcode( get_post()->post_content, 'ledger_directory' );
?>
<main id="main" class="wrap page-main">
	<article class="<?php echo $has_directory ? 'article-wide' : 'article'; ?>">
		<h1><?php the_title(); ?></h1>
		<?php if ( is_single() ) : ?>
			<p class="meta"><?php echo esc_html( get_the_date() ); ?></p>
		<?php endif; ?>
		<div class="entry"><?php the_content(); ?></div>
	</article>
</main>
<?php
get_footer();

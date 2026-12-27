<?php
get_header();
?>
<main id="main" class="wrap page-main">
	<h1>
		<?php
		if ( is_post_type_archive() ) {
			post_type_archive_title();
		} elseif ( is_search() ) {
			/* translators: %s: search words */
			echo esc_html( sprintf( __( 'Results for “%s”', 'abuja-ledger' ), get_search_query( false ) ) );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} else {
			esc_html_e( 'News', 'abuja-ledger' );
		}
		?>
	</h1>
	<?php if ( have_posts() ) : ?>
		<ul class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt() ); ?></p>
					<p class="meta"><?php echo esc_html( 'ledger_award' === get_post_type() ? abuja_ledger_closing_text( get_the_ID() ) : get_the_date() ); ?></p>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing has been published here yet.', 'abuja-ledger' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();

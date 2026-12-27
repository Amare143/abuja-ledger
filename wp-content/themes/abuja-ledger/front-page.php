<?php
get_header();
$stories = get_posts( array( 'numberposts' => 4 ) );
$lead    = array_shift( $stories );
$award   = abuja_ledger_open_award();
$page    = get_page_by_path( 'directory' );
?>
<main id="main">
	<div class="wrap">
		<div class="lead">
			<?php if ( $lead ) : ?>
				<article class="lead-story">
					<h1><a href="<?php echo esc_url( get_permalink( $lead ) ); ?>"><?php echo esc_html( get_the_title( $lead ) ); ?></a></h1>
					<p><?php echo esc_html( get_the_excerpt( $lead ) ); ?></p>
				</article>
			<?php endif; ?>
			<?php if ( class_exists( 'Ledger_Businesses' ) && $page ) : ?>
				<aside class="lead-side">
					<h2><?php esc_html_e( 'Find a business', 'abuja-ledger' ); ?></h2>
					<ul class="rows">
						<?php foreach ( Ledger_Businesses::categories() as $category ) : ?>
							<li><a href="<?php echo esc_url( add_query_arg( 'dir_category', $category['slug'], get_permalink( $page ) ) ); ?>">
								<span><?php echo esc_html( $category['name'] ); ?></span><span><?php echo (int) $category['total']; ?></span>
							</a></li>
						<?php endforeach; ?>
					</ul>
				</aside>
			<?php endif; ?>
		</div>
		<div class="stories">
			<?php foreach ( $stories as $story ) : ?>
				<article class="story">
					<h2><a href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php echo esc_html( get_the_title( $story ) ); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt( $story ) ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
	<?php if ( $award ) : ?>
		<section class="award-band">
			<div class="wrap">
				<div>
					<h2><?php echo esc_html( get_the_title( $award ) ); ?></h2>
					<p><?php echo esc_html( get_the_excerpt( $award ) ); ?> <?php echo esc_html( abuja_ledger_closing_text( $award->ID ) ); ?>.</p>
				</div>
				<a class="button" href="<?php echo esc_url( get_permalink( $award ) ); ?>"><?php esc_html_e( 'Nominate a business', 'abuja-ledger' ); ?></a>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();

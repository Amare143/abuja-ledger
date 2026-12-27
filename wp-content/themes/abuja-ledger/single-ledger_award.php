<?php
get_header();
the_post();
$shortlist = class_exists( 'Ledger_Nominations' ) ? Ledger_Nominations::shortlist( get_the_ID() ) : array();
?>
<main id="main" class="wrap page-main">
	<div class="award-layout">
		<article class="article">
			<h1><?php the_title(); ?></h1>
			<p class="meta"><?php echo esc_html( abuja_ledger_closing_text( get_the_ID() ) ); ?></p>
			<div class="entry"><?php the_content(); ?></div>
		</article>
		<aside class="shortlist">
			<h2 class="section-head"><?php esc_html_e( 'Most nominated', 'abuja-ledger' ); ?></h2>
			<?php if ( $shortlist ) : ?>
				<ol>
					<?php foreach ( $shortlist as $row ) : ?>
						<li><span><?php echo esc_html( $row['name'] ); ?></span><strong><?php echo (int) $row['total']; ?></strong></li>
					<?php endforeach; ?>
				</ol>
			<?php else : ?>
				<p><?php esc_html_e( 'No approved nominations yet.', 'abuja-ledger' ); ?></p>
			<?php endif; ?>
		</aside>
	</div>
</main>
<?php
get_footer();

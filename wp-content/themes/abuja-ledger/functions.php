<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		register_nav_menus( array( 'main' => __( 'Main menu', 'abuja-ledger' ) ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'abuja-ledger', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);

add_filter( 'excerpt_length', fn() => 26 );
add_filter( 'excerpt_more', fn() => '…' );

/** The newest award that still takes nominations, or null. Safe when the plugin is off. */
function abuja_ledger_open_award(): ?WP_Post {
	if ( ! class_exists( 'Ledger_Awards' ) ) {
		return null;
	}
	$awards = get_posts( array( 'post_type' => Ledger_Awards::POST_TYPE, 'numberposts' => 10 ) );
	foreach ( $awards as $award ) {
		if ( Ledger_Awards::is_open( $award->ID ) ) {
			return $award;
		}
	}
	return null;
}

/** "Nominations close 30 January 2027", or an empty string when no date is set. */
function abuja_ledger_closing_text( int $award_id ): string {
	$date = class_exists( 'Ledger_Awards' ) ? Ledger_Awards::closing_date( $award_id ) : '';
	if ( ! $date ) {
		return '';
	}
	$shown = date_i18n( 'j F Y', strtotime( $date ) );
	/* translators: %s: date */
	$text = Ledger_Awards::is_open( $award_id ) ? __( 'Nominations close %s', 'abuja-ledger' ) : __( 'Nominations closed %s', 'abuja-ledger' );
	return sprintf( $text, $shown );
}

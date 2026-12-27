<?php
/**
 * Fills a fresh local install with demo content.
 *
 *   php tools/seed.php
 *
 * Set LEDGER_ADMIN_PASSWORD to choose the admin password. Otherwise a random
 * one is written to .local-admin.txt, which Git ignores.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST'] = 'localhost';
define( 'WP_INSTALLING', true );
require dirname( __DIR__ ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

if ( is_blog_installed() ) {
	exit( "Already installed. Nothing changed.\n" );
}
$password = getenv( 'LEDGER_ADMIN_PASSWORD' );
if ( ! $password ) {
	$password = wp_generate_password( 20, false );
	file_put_contents( ABSPATH . '.local-admin.txt', "user: editor\npassword: {$password}\n" );
}
wp_install( 'Abuja Ledger', 'editor', 'editor@example.test', false, '', $password );
update_option( 'siteurl', WP_SITEURL );
update_option( 'home', WP_HOME );
update_option( 'blogdescription', 'Business news and a searchable directory' );
update_option( 'timezone_string', 'Africa/Lagos' );
update_option( 'default_comment_status', 'closed' );

// Remove only WordPress's own sample post and pages from this new install.
foreach ( array( 1, 2, 3 ) as $sample ) {
	wp_delete_post( $sample, true );
}

switch_theme( 'abuja-ledger' );
$error = activate_plugin( 'ledger-directory/ledger-directory.php' );
if ( is_wp_error( $error ) ) {
	exit( $error->get_error_message() . "\n" );
}
Ledger_Awards::register_post_type();

global $wpdb;
$categories = array();
foreach ( array( 'Construction', 'Food and drink', 'Health', 'Logistics', 'Professional services', 'Technology' ) as $name ) {
	$wpdb->insert( Ledger_Schema::table( 'categories' ), array( 'slug' => sanitize_title( $name ), 'name' => $name ) );
	$categories[ $name ] = (int) $wpdb->insert_id;
}

$businesses = array(
	array( 'Gwari Hill Roofing', 'Abuja', 'Construction', 2014, 'Roof repairs and new long-span roofing for homes and small offices.' ),
	array( 'Kubwa Block Works', 'Abuja', 'Construction', 2009, 'Moulds and delivers sandcrete blocks and interlocking paving stones.' ),
	array( 'Lekki Line Interiors', 'Lagos', 'Construction', 2018, 'Office partitioning, ceilings and flooring for growing companies.' ),
	array( 'Amina and Daughters Kitchen', 'Abuja', 'Food and drink', 2016, 'Office lunches and event catering with a weekly northern menu.' ),
	array( 'Coal City Bakery', 'Enugu', 'Food and drink', 2003, 'Bread, meat pies and birthday cakes baked twice a day.' ),
	array( 'Third Mainland Foods', 'Lagos', 'Food and drink', 2012, 'Packs garri, beans and yam flour for shops and supermarkets.' ),
	array( 'Wuse Family Clinic', 'Abuja', 'Health', 2007, 'General practice, antenatal care and a small on-site laboratory.' ),
	array( 'Garden City Physio', 'Port Harcourt', 'Health', 2019, 'Physiotherapy for sports injuries, back pain and stroke recovery.' ),
	array( 'Clearview Eye Centre', 'Ibadan', 'Health', 2011, 'Eye tests, glasses and referrals for schools and factories.' ),
	array( 'Bonny Freight', 'Port Harcourt', 'Logistics', 2010, 'Customs clearing and container haulage from Onne port.' ),
	array( 'Quickstep Riders', 'Lagos', 'Logistics', 2020, 'Same-day motorcycle delivery for online shops.' ),
	array( 'Plateau Cold Chain', 'Jos', 'Logistics', 2017, 'Refrigerated trucks moving vegetables from Jos to Abuja markets.' ),
	array( 'Maitama Tax Desk', 'Abuja', 'Professional services', 2013, 'Bookkeeping, tax filing and payroll for companies under 50 staff.' ),
	array( 'Okafor Surveyors', 'Enugu', 'Professional services', 1998, 'Land surveys, valuations and building condition reports.' ),
	array( 'Sabon Gari Print House', 'Kano', 'Professional services', 2005, 'Business cards, packaging and signs, printed in Kano.' ),
	array( 'Jabi Lake Software', 'Abuja', 'Technology', 2018, 'Builds booking and payment systems for clinics and schools.' ),
	array( 'Northgate Solar', 'Kano', 'Technology', 2015, 'Designs and installs solar power systems for shops and farms.' ),
	array( 'Yaba Repair Lab', 'Lagos', 'Technology', 2016, 'Laptop and phone repairs, with refurbished machines for sale.' ),
);
$ids = array();
foreach ( $businesses as $row ) {
	$result = Ledger_Businesses::create(
		array(
			'name'        => $row[0],
			'city'        => $row[1],
			'category_id' => $categories[ $row[2] ],
			'founded'     => $row[3],
			'description' => $row[4],
		)
	);
	if ( is_wp_error( $result ) ) {
		exit( $row[0] . ': ' . $result->get_error_message() . "\n" );
	}
	$ids[ $row[0] ] = $result;
}

$posts = array(
	array( 'What to put in a quote so clients do not come back to argue', 'List what is included, what is not, when you get paid and how long the price holds. A clear quote prevents most disputes.', array( 'A quote is the first document a client will point to when something goes wrong. Write it for that day.', 'Say exactly what is included. Then say what is not. If transport, diesel or installation cost extra, put that on the page with a figure.', 'Give the price an end date. Materials change price quickly, and an old quote can turn a good job into a loss.', 'Finish with the payment stages. Tie each one to something both sides can see, such as delivery to the site.' ) ),
	array( 'A simple way to keep business and personal money apart', 'Open a second account, pay yourself a fixed amount and write down every transfer between the two.', array( 'Many small businesses cannot say whether they made money last month, because school fees and stock left from the same account.', 'Start with a second account. All sales go in and all business costs come out.', 'Then choose a fixed amount to pay yourself, on a fixed day. If you must take more, record it as a loan from the business.' ) ),
	array( 'Before you print 1,000 flyers, try 50', 'Test the offer on a small group first. If nobody replies to 50, the other 950 will not fix it.', array( 'Printing costs less per piece when you order more, so it is tempting to order a lot.', 'Give 50 flyers to the people you most want as customers. Put a code on them so you can count replies.', 'No replies means the offer or the audience is wrong. Change one of them and test again.' ) ),
	array( 'How the directory chooses what to list', 'Every listing has a name, a city, a category and a plain description. An editor adds each one by hand.', array( 'A directory is useful only when the entries can be compared. Each listing here has the same fields.', 'Descriptions say what the business does. Claims such as “the best in Nigeria” are removed.', 'The same business cannot be listed twice in one city.' ) ),
);
foreach ( array_reverse( $posts ) as $i => $post ) {
	wp_insert_post(
		array(
			'post_title'   => $post[0],
			'post_excerpt' => $post[1],
			'post_content' => implode( "\n\n", array_map( fn( $p ) => "<!-- wp:paragraph -->\n<p>{$p}</p>\n<!-- /wp:paragraph -->", $post[2] ) ),
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_date'    => wp_date( 'Y-m-d H:i:s', time() - ( count( $posts ) - $i ) * DAY_IN_SECONDS ),
		)
	);
}

$shortcode = fn( $tag ) => "\n\n<!-- wp:shortcode -->\n[{$tag}]\n<!-- /wp:shortcode -->";
$award     = wp_insert_post(
	array(
		'post_type'    => Ledger_Awards::POST_TYPE,
		'post_title'   => 'Small Business of the Year',
		'post_excerpt' => 'For a business that has served its customers well over the past year.',
		'post_content' => "<!-- wp:paragraph -->\n<p>Tell us about a business in the directory that did good work for you this year. One nomination per person for each business. An editor reads every nomination before it counts.</p>\n<!-- /wp:paragraph -->" . $shortcode( 'ledger_nomination_form' ),
		'post_status'  => 'publish',
	)
);
update_post_meta( $award, Ledger_Awards::CLOSES, wp_date( 'Y-m-d', time() + 60 * DAY_IN_SECONDS ) );
$closed = wp_insert_post(
	array(
		'post_type'    => Ledger_Awards::POST_TYPE,
		'post_title'   => 'Best New Business',
		'post_excerpt' => 'For a business that opened in the last three years.',
		'post_content' => "<!-- wp:paragraph -->\n<p>This award recognised a business that opened in the last three years.</p>\n<!-- /wp:paragraph -->" . $shortcode( 'ledger_nomination_form' ),
		'post_status'  => 'publish',
		'post_date'    => wp_date( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS ),
	)
);
update_post_meta( $closed, Ledger_Awards::CLOSES, wp_date( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) );

$nominations = array(
	array( 'Northgate Solar', 'approved' ), array( 'Northgate Solar', 'approved' ), array( 'Northgate Solar', 'approved' ),
	array( 'Coal City Bakery', 'approved' ), array( 'Coal City Bakery', 'approved' ),
	array( 'Quickstep Riders', 'approved' ), array( 'Wuse Family Clinic', 'pending' ),
);
foreach ( $nominations as $i => $row ) {
	$id = Ledger_Nominations::create(
		array(
			'award_id'        => $award,
			'business_id'     => $ids[ $row[0] ],
			'nominator_name'  => 'Demo Reader ' . ( $i + 1 ),
			'nominator_email' => 'reader' . ( $i + 1 ) . '@example.test',
			'reason'          => 'Demo nomination: they finished the work on time and explained the cost clearly.',
		)
	);
	if ( is_wp_error( $id ) ) {
		exit( $id->get_error_message() . "\n" );
	}
	Ledger_Nominations::set_status( $id, $row[1] );
}

$directory = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_title'   => 'Directory',
		'post_name'    => 'directory',
		'post_content' => trim( $shortcode( 'ledger_directory' ) ),
		'post_status'  => 'publish',
	)
);
$news      = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'News', 'post_name' => 'news', 'post_status' => 'publish' ) );
$home      = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home', 'post_status' => 'publish' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );
update_option( 'page_for_posts', $news );

$menu = wp_create_nav_menu( 'Main' );
foreach ( array( $news, $directory ) as $page_id ) {
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
}
wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => 'Awards', 'menu-item-url' => home_url( '/awards/' ), 'menu-item-status' => 'publish' ) );
set_theme_mod( 'nav_menu_locations', array( 'main' => $menu ) );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
delete_option( 'rewrite_rules' );
echo "Done.\n";

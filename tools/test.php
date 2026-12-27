<?php
/**
 * Checks the plugin against a running, seeded local site:  php tools/test.php
 * Rows it creates use the address suffix @test.invalid and are removed at the end.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname( __DIR__ ) . '/wp-load.php';

$failed = 0;
function check( string $name, bool $ok ): void {
	global $failed;
	echo ( $ok ? 'ok    ' : 'FAIL  ' ) . $name . "\n";
	$failed += $ok ? 0 : 1;
}
function page( string $path, array $args = array() ): array {
	$response = wp_remote_request( home_url( $path ), $args + array( 'timeout' => 20, 'redirection' => 0 ) );
	if ( is_wp_error( $response ) ) {
		exit( $response->get_error_message() . "\n" );
	}
	return array( wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ), (string) wp_remote_retrieve_header( $response, 'location' ), $response );
}

global $wpdb;
$nominations = Ledger_Schema::table( 'nominations' );
$count       = fn() => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$nominations}" );
$award       = get_page_by_path( 'small-business-of-the-year', OBJECT, Ledger_Awards::POST_TYPE );
$closed      = get_page_by_path( 'best-new-business', OBJECT, Ledger_Awards::POST_TYPE );
$business    = Ledger_Businesses::search( array( 'search' => 'Jabi Lake' ) )['items'][0];

// Search.
check( 'all 18 businesses are counted', 18 === Ledger_Businesses::search()['total'] );
check( 'the first page has 8', 8 === count( Ledger_Businesses::search()['items'] ) );
check( 'the last page has 2', 2 === count( Ledger_Businesses::search( array( 'page' => 3 ) )['items'] ) );
check( 'a page past the end shows the last page', 3 === Ledger_Businesses::search( array( 'page' => 99 ) )['page'] );
check( 'city and category work together', 1 === Ledger_Businesses::search( array( 'city' => 'Abuja', 'category' => 'technology' ) )['total'] );
check( 'part of a word matches', 1 === Ledger_Businesses::search( array( 'search' => 'refriger' ) )['total'] );
check( 'every word must match', 0 === Ledger_Businesses::search( array( 'search' => 'solar bakery' ) )['total'] );
check( 'common words do not hide results', 1 === Ledger_Businesses::search( array( 'search' => 'solar for the farms' ) )['total'] );
check( 'boolean operators are harmless', 1 === Ledger_Businesses::search( array( 'search' => '+solar* -("' ) )['total'] );
check( 'a % sign is not a wildcard', 0 === Ledger_Businesses::search( array( 'search' => '%' ) )['total'] );
check( 'SQL in the city finds nothing', 0 === Ledger_Businesses::search( array( 'city' => "Abuja' OR '1'='1" ) )['total'] );
check( 'no database error so far', '' === $wpdb->last_error );

// Pages and API.
[ $code, $html ] = page( '/directory/?dir_search=' . rawurlencode( '"><script>alert(1)</script>' ) );
check( 'search text cannot add a script', 200 === $code && ! str_contains( $html, '<script>alert(1)' ) );
[ $code ] = page( '/directory/?dir_search[]=x&dir_city[]=y' );
check( 'array parameters do not break the page', 200 === $code );
[ $code, $html ] = page( '/directory/?dir_city=Lagos' );
check( 'the page filters by city', str_contains( $html, '4 businesses found' ) && ! str_contains( $html, '<h3>Coal City Bakery' ) );
[ $code, $body, , $response ] = page( '/wp-json/ledger/v1/businesses?city=Lagos' );
check( 'the API filters by city', 200 === $code && 4 === count( json_decode( $body, true ) ) && '4' === wp_remote_retrieve_header( $response, 'x-wp-total' ) );
[ $code ] = page( '/wp-json/ledger/v1/businesses?page=0' );
check( 'the API refuses page 0', 400 === $code );

// Nomination form, sent the way a browser sends it.
[ , $html ] = page( '/awards/small-business-of-the-year/' );
preg_match( '/name="ledger_nonce" value="([^"]+)"/', $html, $match );
$fields = array(
	'action'          => 'ledger_nominate',
	'award_id'        => $award->ID,
	'business_id'     => $business['id'],
	'nominator_name'  => 'Test Person',
	'nominator_email' => 'one@test.invalid',
	'reason'          => 'They fixed our booking system in one <b>afternoon</b> and it still works.',
	'ledger_nonce'    => $match[1] ?? '',
	'company_fax'     => '',
);
$send   = function ( array $change = array() ) use ( $fields ) {
	[ , , $location ] = page( '/wp-admin/admin-post.php', array( 'method' => 'POST', 'body' => array_merge( $fields, $change ) ) );
	preg_match( '/nomination=([a-z]+)/', $location, $found );
	return $found[1] ?? 'none';
};
$before = $count();
check( 'no nonce is refused', 'expired' === $send( array( 'ledger_nonce' => '' ) ) );
check( 'a bad email is refused', 'person' === $send( array( 'nominator_email' => 'nope' ) ) );
check( 'a short reason is refused', 'reason' === $send( array( 'reason' => 'Good' ) ) );
check( 'an unknown business is refused', 'business' === $send( array( 'business_id' => 999999 ) ) );
check( 'the bot trap saves nothing', 'sent' === $send( array( 'company_fax' => '123' ) ) );
check( 'nothing was saved by those five', $count() === $before );
check( 'a good nomination is accepted', 'sent' === $send() );
check( 'the same nomination twice is refused', 'duplicate' === $send( array( 'nominator_email' => 'ONE@test.invalid' ) ) );
check( 'exactly one row was saved', $count() === $before + 1 );
$row = $wpdb->get_row( "SELECT * FROM {$nominations} WHERE nominator_email = 'one@test.invalid'", ARRAY_A );
check( 'it waits for an editor, with HTML removed', 'pending' === $row['status'] && ! str_contains( $row['reason'], '<b>' ) );
$result = Ledger_Nominations::create( array_merge( $fields, array( 'award_id' => $closed->ID ) ) );
check( 'a closed award refuses nominations', is_wp_error( $result ) && 'closed' === $result->get_error_code() );

// Shortlist and permissions.
$total = fn() => array_column( Ledger_Nominations::shortlist( $award->ID, 50 ), 'total', 'name' )[ $business['name'] ] ?? 0;
check( 'a pending nomination does not count', 0 === (int) $total() );
Ledger_Nominations::set_status( (int) $row['id'], 'approved' );
check( 'an approved one does', 1 === (int) $total() );
check( 'an unknown status is refused', false === Ledger_Nominations::set_status( (int) $row['id'], 'winner' ) );
page( '/wp-admin/admin-post.php', array( 'method' => 'POST', 'body' => array( 'action' => 'ledger_review', 'id' => $row['id'], 'decision' => 'rejected' ) ) );
check( 'a visitor cannot review nominations', 'approved' === $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$nominations} WHERE id = %d", $row['id'] ) ) );
[ $code ] = page( '/wp-admin/admin.php?page=ledger' );
check( 'the admin screen needs a login', 302 === $code );
$copy = Ledger_Businesses::create( array( 'name' => 'Jabi Lake Software', 'city' => 'Abuja', 'category_id' => 6, 'description' => 'Copy' ) );
check( 'a business cannot be listed twice', is_wp_error( $copy ) && 'ledger_duplicate' === $copy->get_error_code() );

$wpdb->query( "DELETE FROM {$nominations} WHERE nominator_email LIKE '%@test.invalid'" );
check( 'test rows were removed', $count() === $before );
echo $failed ? "\n{$failed} failed\n" : "\nAll checks passed\n";
exit( $failed ? 1 : 0 );

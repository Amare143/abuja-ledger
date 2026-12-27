<?php
defined( 'ABSPATH' ) || exit;

/**
 * Every query on the businesses table lives here.
 */
class Ledger_Businesses {

	const PER_PAGE = 8;

	/** Words MySQL's full-text index skips. Requiring one would return nothing. */
	const STOPWORDS = array( 'about', 'and', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'www' );

	/**
	 * Search the published directory.
	 *
	 * @param array $args search, city, category (slug) and page.
	 * @return array{items: array, total: int, pages: int, page: int}
	 */
	public static function search( array $args = array() ): array {
		global $wpdb;

		$search   = trim( (string) ( $args['search'] ?? '' ) );
		$city     = trim( (string) ( $args['city'] ?? '' ) );
		$category = sanitize_title( (string) ( $args['category'] ?? '' ) );
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );

		$cache_key = 'ledger_' . md5( wp_json_encode( array( self::cache_version(), $search, $city, $category, $page ) ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$where  = array( "b.status = 'published'" );
		$params = array();

		if ( '' !== $city ) {
			$where[]  = 'b.city = %s';
			$params[] = $city;
		}
		if ( '' !== $category ) {
			$where[]  = 'c.slug = %s';
			$params[] = $category;
		}
		if ( '' !== $search ) {
			$terms = self::fulltext_terms( $search );
			if ( '' !== $terms ) {
				$where[]  = 'MATCH(b.name, b.description) AGAINST (%s IN BOOLEAN MODE)';
				$params[] = $terms;
			} else {
				// Too short for the full-text index, so match on the name.
				$where[]  = 'b.name LIKE %s';
				$params[] = '%' . $wpdb->esc_like( $search ) . '%';
			}
		}

		$from = 'FROM ' . Ledger_Schema::table( 'businesses' ) . ' b
			INNER JOIN ' . Ledger_Schema::table( 'categories' ) . ' c ON c.id = b.category_id
			WHERE ' . implode( ' AND ', $where );

		// $from holds only fixed SQL and placeholders. Values go through prepare().
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
		$count_sql = "SELECT COUNT(*) {$from}";
		$total     = (int) $wpdb->get_var( $params ? $wpdb->prepare( $count_sql, $params ) : $count_sql );
		$pages     = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$page      = min( $page, $pages );

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.id, b.slug, b.name, b.city, b.description, b.website, b.founded,
					c.name AS category, c.slug AS category_slug
				{$from}
				ORDER BY b.name ASC
				LIMIT %d OFFSET %d",
				array_merge( $params, array( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) )
			),
			ARRAY_A
		);
		// phpcs:enable

		$result = array(
			'items' => $items ? $items : array(),
			'total' => $total,
			'pages' => $pages,
			'page'  => $page,
		);
		set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );
		return $result;
	}

	/** Turn "solar power" into "+solar* +power*" and drop boolean operators. */
	private static function fulltext_terms( string $search ): string {
		$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $search ), -1, PREG_SPLIT_NO_EMPTY );
		$words = array_filter(
			$words ? $words : array(),
			fn( $word ) => mb_strlen( $word ) >= 3 && ! in_array( $word, self::STOPWORDS, true )
		);
		return implode( ' ', array_map( fn( $word ) => "+{$word}*", array_slice( $words, 0, 6 ) ) );
	}

	public static function cities(): array {
		global $wpdb;
		return $wpdb->get_col( 'SELECT DISTINCT city FROM ' . Ledger_Schema::table( 'businesses' ) . " WHERE status = 'published' ORDER BY city" );
	}

	/** Categories with how many published businesses each one has. */
	public static function categories(): array {
		global $wpdb;
		return $wpdb->get_results(
			'SELECT c.id, c.slug, c.name, COUNT(b.id) AS total
			FROM ' . Ledger_Schema::table( 'categories' ) . ' c
			LEFT JOIN ' . Ledger_Schema::table( 'businesses' ) . " b ON b.category_id = c.id AND b.status = 'published'
			GROUP BY c.id, c.slug, c.name
			ORDER BY c.name",
			ARRAY_A
		);
	}

	/** Id and name of every published business, for the nomination form. */
	public static function options(): array {
		global $wpdb;
		return $wpdb->get_results( 'SELECT id, name, city FROM ' . Ledger_Schema::table( 'businesses' ) . " WHERE status = 'published' ORDER BY name", ARRAY_A );
	}

	public static function is_published( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare( 'SELECT 1 FROM ' . Ledger_Schema::table( 'businesses' ) . " WHERE id = %d AND status = 'published'", $id )
		);
	}

	/**
	 * Add a business.
	 *
	 * @return int|WP_Error New id, or the reason it was refused.
	 */
	public static function create( array $data ) {
		global $wpdb;

		$name        = sanitize_text_field( $data['name'] ?? '' );
		$city        = sanitize_text_field( $data['city'] ?? '' );
		$description = sanitize_textarea_field( $data['description'] ?? '' );
		$category_id = absint( $data['category_id'] ?? 0 );
		$founded     = absint( $data['founded'] ?? 0 );

		if ( '' === $name || '' === $city || '' === $description ) {
			return new WP_Error( 'ledger_missing', __( 'Name, city and description are required.', 'ledger-directory' ) );
		}
		$category_exists = $wpdb->get_var(
			$wpdb->prepare( 'SELECT 1 FROM ' . Ledger_Schema::table( 'categories' ) . ' WHERE id = %d', $category_id )
		);
		if ( ! $category_exists ) {
			return new WP_Error( 'ledger_category', __( 'Choose a category from the list.', 'ledger-directory' ) );
		}

		$row     = array(
			'category_id' => $category_id,
			'slug'        => sanitize_title( $name . '-' . $city ),
			'name'        => $name,
			'city'        => $city,
			'description' => $description,
			'website'     => esc_url_raw( $data['website'] ?? '' ),
			'status'      => 'draft' === ( $data['status'] ?? '' ) ? 'draft' : 'published',
		);
		$formats = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' );
		if ( $founded ) {
			$row['founded'] = $founded;
			$formats[]      = '%d';
		}

		// The unique key on slug stops the same business being listed twice.
		$suppressed = $wpdb->suppress_errors( true );
		$ok         = $wpdb->insert( Ledger_Schema::table( 'businesses' ), $row, $formats );
		$wpdb->suppress_errors( $suppressed );
		if ( ! $ok && ! str_contains( $wpdb->last_error, 'Duplicate entry' ) ) {
			return new WP_Error( 'ledger_database', __( 'The business was not saved. Please try again.', 'ledger-directory' ) );
		}
		if ( ! $ok ) {
			return new WP_Error( 'ledger_duplicate', __( 'That business is already listed in this city.', 'ledger-directory' ) );
		}
		self::flush_cache();
		return (int) $wpdb->insert_id;
	}

	/** Old cache entries stop matching as soon as this number changes. */
	private static function cache_version(): int {
		return (int) get_option( 'ledger_cache_version', 1 );
	}

	public static function flush_cache(): void {
		update_option( 'ledger_cache_version', self::cache_version() + 1 );
	}
}

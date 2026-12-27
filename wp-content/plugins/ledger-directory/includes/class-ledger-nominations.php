<?php
defined( 'ABSPATH' ) || exit;

/**
 * Award nominations: saving, moderating and counting them.
 */
class Ledger_Nominations {

	const STATUSES = array( 'pending', 'approved', 'rejected' );

	/** @return int|WP_Error */
	public static function create( array $data ) {
		global $wpdb;

		$award_id    = absint( $data['award_id'] ?? 0 );
		$business_id = absint( $data['business_id'] ?? 0 );
		$name        = sanitize_text_field( $data['nominator_name'] ?? '' );
		$email       = strtolower( sanitize_email( $data['nominator_email'] ?? '' ) );
		$reason      = sanitize_textarea_field( $data['reason'] ?? '' );

		if ( ! Ledger_Awards::is_open( $award_id ) ) {
			return new WP_Error( 'closed', __( 'Nominations for this award are closed.', 'ledger-directory' ) );
		}
		if ( ! Ledger_Businesses::is_published( $business_id ) ) {
			return new WP_Error( 'business', __( 'Choose a business from the list.', 'ledger-directory' ) );
		}
		if ( '' === $name || mb_strlen( $name ) > 100 || ! is_email( $email ) ) {
			return new WP_Error( 'person', __( 'Enter your name and a valid email address.', 'ledger-directory' ) );
		}
		if ( mb_strlen( $reason ) < 30 || mb_strlen( $reason ) > 1500 ) {
			return new WP_Error( 'reason', __( 'Give a reason between 30 and 1,500 characters.', 'ledger-directory' ) );
		}

		// Two quick clicks can both pass a "does it exist?" check in PHP. The
		// unique key cannot be raced, so MySQL makes the final decision.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . Ledger_Schema::table( 'nominations' ) . '
				(award_id, business_id, nominator_name, nominator_email, reason)
				VALUES (%d, %d, %s, %s, %s)',
				$award_id,
				$business_id,
				$name,
				$email,
				$reason
			)
		);
		if ( false === $inserted ) {
			return new WP_Error( 'database', __( 'Your nomination was not saved. Please try again.', 'ledger-directory' ) );
		}
		if ( 0 === $inserted ) {
			return new WP_Error( 'duplicate', __( 'You have already nominated this business for this award.', 'ledger-directory' ) );
		}
		return (int) $wpdb->insert_id;
	}

	public static function set_status( int $id, string $status ): bool {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}
		return false !== $wpdb->update( Ledger_Schema::table( 'nominations' ), array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	public static function by_status( string $status, int $limit = 50 ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT n.*, b.name AS business, p.post_title AS award
				FROM ' . Ledger_Schema::table( 'nominations' ) . ' n
				INNER JOIN ' . Ledger_Schema::table( 'businesses' ) . " b ON b.id = n.business_id
				INNER JOIN {$wpdb->posts} p ON p.ID = n.award_id
				WHERE n.status = %s
				ORDER BY n.created_at DESC
				LIMIT %d",
				$status,
				$limit
			),
			ARRAY_A
		);
	}

	/** Approved nominations per business for one award, highest first. */
	public static function shortlist( int $award_id, int $limit = 5 ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT b.name, b.city, COUNT(*) AS total
				FROM ' . Ledger_Schema::table( 'nominations' ) . ' n
				INNER JOIN ' . Ledger_Schema::table( 'businesses' ) . " b ON b.id = n.business_id
				WHERE n.award_id = %d AND n.status = 'approved'
				GROUP BY b.id, b.name, b.city
				ORDER BY total DESC, b.name ASC
				LIMIT %d",
				$award_id,
				$limit
			),
			ARRAY_A
		);
	}
}

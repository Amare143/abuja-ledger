<?php
defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the plugin's own tables.
 *
 * The directory lives in its own tables, not in wp_postmeta. Post meta keeps
 * every field in a separate row, so "businesses in Abuja, in Technology" needs
 * one join per field. Here it is one row per business and one index lookup.
 */
class Ledger_Schema {

	const DB_VERSION = '1';

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'ledger_' . $name;
	}

	public static function maybe_upgrade(): void {
		if ( get_option( 'ledger_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset     = $wpdb->get_charset_collate();
		$categories  = self::table( 'categories' );
		$businesses  = self::table( 'businesses' );
		$nominations = self::table( 'nominations' );

		// dbDelta() is strict about layout: one field per line and two spaces
		// after PRIMARY KEY. It does not support foreign keys, so category_id
		// and business_id are checked in PHP before each insert.
		dbDelta(
			"CREATE TABLE {$categories} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  slug varchar(60) NOT NULL,
  name varchar(80) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$businesses} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category_id bigint(20) unsigned NOT NULL,
  slug varchar(140) NOT NULL,
  name varchar(140) NOT NULL,
  city varchar(80) NOT NULL,
  description text NOT NULL,
  website varchar(255) NOT NULL DEFAULT '',
  founded smallint(5) unsigned DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug),
  KEY status_city_name (status,city,name),
  KEY status_category_name (status,category_id,name),
  FULLTEXT KEY search_text (name,description)
) ENGINE=InnoDB {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$nominations} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  award_id bigint(20) unsigned NOT NULL,
  business_id bigint(20) unsigned NOT NULL,
  nominator_name varchar(100) NOT NULL,
  nominator_email varchar(190) NOT NULL,
  reason text NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY one_per_person (award_id,business_id,nominator_email),
  KEY status_created (status,created_at)
) ENGINE=InnoDB {$charset};"
		);

		update_option( 'ledger_db_version', self::DB_VERSION );
	}
}

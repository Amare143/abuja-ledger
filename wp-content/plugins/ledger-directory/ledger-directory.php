<?php
/**
 * Plugin Name: Ledger Directory
 * Description: A searchable business directory and awards nominations, stored in custom MySQL tables.
 * Version:     1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author:      Micheal Osagie
 * Author URI:  https://micheal-portfolio.padii.com.ng
 * License:     GPL-2.0-or-later
 * Text Domain: ledger-directory
 */

defined( 'ABSPATH' ) || exit;

define( 'LEDGER_VERSION', '1.0.0' );
define( 'LEDGER_FILE', __FILE__ );
define( 'LEDGER_DIR', plugin_dir_path( __FILE__ ) );

require_once LEDGER_DIR . 'includes/class-ledger-schema.php';
require_once LEDGER_DIR . 'includes/class-ledger-businesses.php';
require_once LEDGER_DIR . 'includes/class-ledger-nominations.php';
require_once LEDGER_DIR . 'includes/class-ledger-awards.php';
require_once LEDGER_DIR . 'includes/class-ledger-directory.php';
require_once LEDGER_DIR . 'includes/class-ledger-rest.php';
require_once LEDGER_DIR . 'includes/class-ledger-admin.php';

register_activation_hook(
	__FILE__,
	function () {
		Ledger_Schema::install();
		Ledger_Awards::register_post_type();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'plugins_loaded', array( 'Ledger_Schema', 'maybe_upgrade' ) );
Ledger_Awards::hooks();
Ledger_Directory::hooks();
Ledger_Rest::hooks();
if ( is_admin() ) {
	Ledger_Admin::hooks();
}

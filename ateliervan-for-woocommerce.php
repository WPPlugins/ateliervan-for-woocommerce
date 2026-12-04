<?php
/**
 * Plugin Name:       AtelierVan for WooCommerce
 * Plugin URI:        https://ateliervan.com/espace-revendeur
 * Description:       Connect your WooCommerce store to AtelierVan in one click: approve the connection in WooCommerce, without copying any key. Orders for your AtelierVan products are then printed and shipped for you.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            AtelierVan
 * Author URI:        https://ateliervan.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ateliervan-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package AtelierVan_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ATELIERVAN_WC_VERSION', '1.0.0' );
define( 'ATELIERVAN_WC_FILE', __FILE__ );
define( 'ATELIERVAN_WC_DIR', plugin_dir_path( __FILE__ ) );
define( 'ATELIERVAN_WC_URL', plugin_dir_url( __FILE__ ) );

require_once ATELIERVAN_WC_DIR . 'includes/class-ateliervan-wc-connection.php';
require_once ATELIERVAN_WC_DIR . 'includes/class-ateliervan-wc-admin.php';

/**
 * Declares compatibility with WooCommerce High-Performance Order Storage (the plugin does not read orders).
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ATELIERVAN_WC_FILE, true );
		}
	}
);

/**
 * Starts the admin screen once WooCommerce is loaded.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		if ( is_admin() ) {
			( new AtelierVan_WC_Admin( new AtelierVan_WC_Connection() ) )->hooks();
		}
	}
);

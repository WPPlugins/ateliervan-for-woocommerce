<?php
/**
 * Connection state between this WooCommerce store and AtelierVan.
 *
 * The plugin never sends data by itself. The connection uses the standard WooCommerce
 * "wc-auth" approval screen: the store owner approves it, then WooCommerce creates the
 * API key and the order webhook. This class only reads and removes what WooCommerce created.
 *
 * @package AtelierVan_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads, checks and removes the AtelierVan connection.
 */
class AtelierVan_WC_Connection {

	/**
	 * Name sent by AtelierVan as "app_name" on the WooCommerce approval screen.
	 * WooCommerce stores the key description as "AtelierVan - API (date)".
	 */
	const APP_NAME = 'AtelierVan';

	/**
	 * AtelierVan merchant space, where the store owner starts the one-click connection.
	 */
	const CONNECT_URL = 'https://ateliervan.com/espace-revendeur';

	/**
	 * Host names that receive the order webhook.
	 *
	 * @var string[]
	 */
	const WEBHOOK_HOSTS = array( 'ateliervan.com', 'www.ateliervan.com' );

	/**
	 * Address of the AtelierVan merchant space, with this store address so it can be prefilled.
	 *
	 * @return string
	 */
	public function connect_url() {
		return add_query_arg(
			array(
				'ecran'        => 'integrations',
				'woo_boutique' => rawurlencode( home_url( '/' ) ),
			),
			self::CONNECT_URL
		);
	}

	/**
	 * API keys that WooCommerce created for AtelierVan through the approval screen.
	 *
	 * @return array[] Rows with key_id, description, permissions, truncated_key, last_access.
	 */
	public function api_keys() {
		global $wpdb;
		$like = $wpdb->esc_like( self::APP_NAME . ' - API (' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce offers no API to list REST keys; read-only, admin screen only.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT key_id, description, permissions, truncated_key, last_access FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s ORDER BY key_id DESC",
				$like
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Webhooks that deliver this store's orders to AtelierVan.
	 *
	 * @return WC_Webhook[]
	 */
	public function webhooks() {
		$found = array();
		if ( ! class_exists( 'WC_Data_Store' ) ) {
			return $found;
		}
		$store = WC_Data_Store::load( 'webhook' );
		$ids   = $store->search_webhooks( array( 'limit' => -1 ) );
		foreach ( (array) $ids as $id ) {
			$webhook = wc_get_webhook( $id );
			if ( $webhook && $this->is_atelier_url( $webhook->get_delivery_url() ) ) {
				$found[] = $webhook;
			}
		}
		return $found;
	}

	/**
	 * True when the address belongs to AtelierVan (https, known host).
	 *
	 * @param string $url Delivery address.
	 * @return bool
	 */
	public function is_atelier_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return false;
		}
		return in_array( strtolower( $parts['host'] ), self::WEBHOOK_HOSTS, true );
	}

	/**
	 * Connection summary for the admin screen.
	 *
	 * @return array{connected: bool, keys: array, webhooks: WC_Webhook[], active_webhooks: int}
	 */
	public function status() {
		$keys     = $this->api_keys();
		$webhooks = $this->webhooks();
		$active   = 0;
		foreach ( $webhooks as $webhook ) {
			if ( 'active' === $webhook->get_status() ) {
				++$active;
			}
		}
		return array(
			'connected'       => ! empty( $keys ) && $active > 0,
			'keys'            => $keys,
			'webhooks'        => $webhooks,
			'active_webhooks' => $active,
		);
	}

	/**
	 * Store requirements for the one-click connection.
	 *
	 * @return array[] Each item: label, ok (bool), help.
	 */
	public function requirements() {
		$https      = 0 === strpos( strtolower( home_url() ), 'https://' );
		$permalinks = '' !== (string) get_option( 'permalink_structure' );
		return array(
			array(
				'label' => __( 'Your store uses a secure address (https).', 'ateliervan-for-woocommerce' ),
				'ok'    => $https,
				'help'  => __( 'Install an SSL certificate with your host, then set the site address to https in Settings > General.', 'ateliervan-for-woocommerce' ),
			),
			array(
				'label' => __( 'Readable permalinks are turned on.', 'ateliervan-for-woocommerce' ),
				'ok'    => $permalinks,
				'help'  => __( 'In Settings > Permalinks, choose any option other than "Plain", then save.', 'ateliervan-for-woocommerce' ),
			),
		);
	}

	/**
	 * Removes the AtelierVan API keys and order webhooks from this store.
	 *
	 * @return array{keys: int, webhooks: int} Number of items removed.
	 */
	public function disconnect() {
		global $wpdb;
		$removed = array(
			'keys'     => 0,
			'webhooks' => 0,
		);
		foreach ( $this->webhooks() as $webhook ) {
			if ( $webhook->delete( true ) ) {
				++$removed['webhooks'];
			}
		}
		foreach ( $this->api_keys() as $key ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Same deletion WooCommerce performs when a key is revoked in its own screen.
			$done = $wpdb->delete(
				$wpdb->prefix . 'woocommerce_api_keys',
				array( 'key_id' => absint( $key['key_id'] ) ),
				array( '%d' )
			);
			if ( $done ) {
				++$removed['keys'];
			}
		}
		return $removed;
	}
}

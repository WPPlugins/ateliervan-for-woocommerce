<?php
/**
 * Admin screen: WooCommerce > AtelierVan.
 *
 * @package AtelierVan_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the connection screen and handles the disconnect action.
 */
class AtelierVan_WC_Admin {

	const PAGE       = 'ateliervan-for-woocommerce';
	const CAPABILITY = 'manage_woocommerce';
	const ACTION     = 'ateliervan_wc_disconnect';

	/**
	 * Connection service.
	 *
	 * @var AtelierVan_WC_Connection
	 */
	private $connection;

	/**
	 * Constructor.
	 *
	 * @param AtelierVan_WC_Connection $connection Connection service.
	 */
	public function __construct( AtelierVan_WC_Connection $connection ) {
		$this->connection = $connection;
	}

	/**
	 * Registers WordPress hooks.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_disconnect' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ATELIERVAN_WC_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds WooCommerce > AtelierVan.
	 */
	public function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'AtelierVan', 'ateliervan-for-woocommerce' ),
			__( 'AtelierVan', 'ateliervan-for-woocommerce' ),
			self::CAPABILITY,
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Loads the local stylesheet on this screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'ateliervan-wc-admin', ATELIERVAN_WC_URL . 'assets/admin.css', array(), ATELIERVAN_WC_VERSION );
	}

	/**
	 * "Settings" link in the plugins list.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'ateliervan-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Disconnect: removes the AtelierVan keys and webhooks, then returns to the screen.
	 */
	public function handle_disconnect() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage this store.', 'ateliervan-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		$removed = $this->connection->disconnect();
		$url     = add_query_arg(
			array(
				'page'       => self::PAGE,
				'av_removed' => absint( $removed['keys'] ) + absint( $removed['webhooks'] ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Formats a WooCommerce date for display, or a dash.
	 *
	 * @param string|null $mysql_date Date stored by WooCommerce (site time zone).
	 * @return string
	 */
	private function date_label( $mysql_date ) {
		if ( empty( $mysql_date ) ) {
			return __( 'Never', 'ateliervan-for-woocommerce' );
		}
		// WooCommerce stores last_access in the site time zone (current_time( 'mysql' )): no conversion.
		$label = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (string) $mysql_date );
		return $label ? $label : __( 'Never', 'ateliervan-for-woocommerce' );
	}

	/**
	 * Renders the screen.
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage this store.', 'ateliervan-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
		$status       = $this->connection->status();
		$requirements = $this->connection->requirements();
		$ready        = true;
		foreach ( $requirements as $item ) {
			$ready = $ready && $item['ok'];
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only counter set by our own redirect after a nonce-checked action.
		$removed = isset( $_GET['av_removed'] ) ? absint( wp_unslash( $_GET['av_removed'] ) ) : null;
		?>
		<div class="wrap av-wrap">
			<h1><?php esc_html_e( 'AtelierVan', 'ateliervan-for-woocommerce' ); ?></h1>
			<p class="av-lead"><?php esc_html_e( 'Sell your AtelierVan products in this store: each order is printed and shipped for you.', 'ateliervan-for-woocommerce' ); ?></p>

			<?php if ( null !== $removed ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Your store is disconnected from AtelierVan. The access key and the order webhook were removed.', 'ateliervan-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<div class="av-card">
				<div class="av-card-head">
					<h2><?php esc_html_e( 'Connection', 'ateliervan-for-woocommerce' ); ?></h2>
					<?php if ( $status['connected'] ) : ?>
						<span class="av-pill av-pill-ok"><?php esc_html_e( 'Connected', 'ateliervan-for-woocommerce' ); ?></span>
					<?php else : ?>
						<span class="av-pill"><?php esc_html_e( 'Not connected', 'ateliervan-for-woocommerce' ); ?></span>
					<?php endif; ?>
				</div>

				<?php if ( $status['connected'] ) : ?>
					<?php $key = $status['keys'][0]; ?>
					<dl class="av-facts">
						<dt><?php esc_html_e( 'Access key', 'ateliervan-for-woocommerce' ); ?></dt>
						<dd><?php echo esc_html( '...' . $key['truncated_key'] . ' (' . $key['permissions'] . ')' ); ?></dd>
						<dt><?php esc_html_e( 'Last used by AtelierVan', 'ateliervan-for-woocommerce' ); ?></dt>
						<dd><?php echo esc_html( $this->date_label( $key['last_access'] ) ); ?></dd>
						<dt><?php esc_html_e( 'Orders sent to AtelierVan', 'ateliervan-for-woocommerce' ); ?></dt>
						<dd>
							<?php
							/* translators: %d: number of active webhooks. */
							echo esc_html( sprintf( _n( '%d active webhook', '%d active webhooks', $status['active_webhooks'], 'ateliervan-for-woocommerce' ), $status['active_webhooks'] ) );
							?>
						</dd>
					</dl>
					<p><?php esc_html_e( 'Publish your products to this store from your AtelierVan merchant space.', 'ateliervan-for-woocommerce' ); ?></p>
					<p class="av-actions">
						<a class="button button-primary" href="<?php echo esc_url( AtelierVan_WC_Connection::CONNECT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open my merchant space', 'ateliervan-for-woocommerce' ); ?></a>
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="av-disconnect">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
						<?php wp_nonce_field( self::ACTION ); ?>
						<button type="submit" class="button" onclick="return window.confirm(this.getAttribute('data-confirm'));" data-confirm="<?php echo esc_attr__( 'Disconnect this store? New orders will no longer reach AtelierVan.', 'ateliervan-for-woocommerce' ); ?>"><?php esc_html_e( 'Disconnect', 'ateliervan-for-woocommerce' ); ?></button>
					</form>
				<?php else : ?>
					<?php if ( ! empty( $status['keys'] ) || ! empty( $status['webhooks'] ) ) : ?>
						<div class="notice notice-warning inline"><p><?php esc_html_e( 'An earlier connection is incomplete. Disconnect it, then connect again.', 'ateliervan-for-woocommerce' ); ?></p></div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="av-disconnect">
							<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
							<?php wp_nonce_field( self::ACTION ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'Disconnect', 'ateliervan-for-woocommerce' ); ?></button>
						</form>
					<?php endif; ?>
					<ol class="av-steps">
						<li><?php esc_html_e( 'Click "Connect to AtelierVan". Your merchant space opens with this store address already filled in.', 'ateliervan-for-woocommerce' ); ?></li>
						<li><?php esc_html_e( 'Click "Connect with WooCommerce". You come back to this store, on the WooCommerce approval screen.', 'ateliervan-for-woocommerce' ); ?></li>
						<li><?php esc_html_e( 'Click "Approve". WooCommerce creates the access for AtelierVan: you never copy a key.', 'ateliervan-for-woocommerce' ); ?></li>
					</ol>
					<ul class="av-checks">
						<?php foreach ( $requirements as $item ) : ?>
							<li class="<?php echo esc_attr( $item['ok'] ? 'av-ok' : 'av-ko' ); ?>">
								<strong><?php echo esc_html( $item['ok'] ? __( 'Ready', 'ateliervan-for-woocommerce' ) : __( 'To do', 'ateliervan-for-woocommerce' ) ); ?></strong>
								<?php echo esc_html( $item['label'] ); ?>
								<?php if ( ! $item['ok'] ) : ?>
									<span class="av-help"><?php echo esc_html( $item['help'] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="av-actions">
						<?php if ( $ready ) : ?>
							<a class="button button-primary button-hero" href="<?php echo esc_url( $this->connection->connect_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Connect to AtelierVan', 'ateliervan-for-woocommerce' ); ?></a>
						<?php else : ?>
							<button type="button" class="button button-primary button-hero" disabled="disabled"><?php esc_html_e( 'Connect to AtelierVan', 'ateliervan-for-woocommerce' ); ?></button>
						<?php endif; ?>
					</p>
					<p class="description"><?php esc_html_e( 'You need an AtelierVan merchant account. No account yet? You can create one on the page that opens.', 'ateliervan-for-woocommerce' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}

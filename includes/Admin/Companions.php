<?php
/**
 * Other Vanquish plugins that work with this one.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * A small box in Settings naming another Vanquish plugin that this one works
 * with, next to the settings the integration builds on.
 *
 * Kept within what WordPress.org allows (guideline 11): only on the plugin's own
 * settings page, never on the dashboard or as a notice; gone for good once the
 * merchant closes it (per user), and gone by itself once the other plugin is
 * active. The link opens WordPress's own plugin details window, so the plugin
 * installs from the admin like any other; a user who cannot install plugins
 * gets its WordPress.org page instead.
 *
 * Since 1.5.6.
 */
class Companions {

	/**
	 * User meta listing the boxes this user closed.
	 */
	const DISMISSED = 'vanstr_dismissed_companions';

	/**
	 * AJAX action closing a box.
	 */
	const ACTION = 'vanstr_dismiss_companion';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'vanstr_settings_order_screen', array( $this, 'render_order_screen' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax_dismiss' ) );
	}

	/**
	 * The plugins suggested, by the settings row they show in.
	 *
	 * Built on demand rather than in the constructor: the texts are translated,
	 * and the constructor runs before translations may load.
	 *
	 * @return array[] id, row, slug (on WordPress.org), name, text.
	 */
	private static function companions() {
		return array(
			array(
				'id'   => 'multiple-addresses',
				'row'  => 'order_screen',
				'slug' => 'vanquish-multiple-addresses-for-woocommerce',
				'name' => 'Vanquish Multiple Addresses',
				'text' => __( 'Let customers ship one order to several addresses. An order split by destination opens here with one shipment per address, products already assigned; that part needs the Premium edition of both plugins.', 'vanquish-shipping-tracking-for-woocommerce' ),
			),
		);
	}

	/**
	 * Whether a plugin basename belongs to a suggested plugin, free or premium.
	 *
	 * Matched on the folder name, so the premium build - installed in a
	 * folder of its own, with a suffix - counts too.
	 *
	 * @param string $plugin Plugin basename, folder/file.php.
	 * @param string $slug   WordPress.org slug.
	 * @return bool
	 */
	public static function matches( $plugin, $slug ) {
		return 0 === strpos( (string) $plugin, $slug . '/' ) || 0 === strpos( (string) $plugin, $slug . '-premium/' );
	}

	/**
	 * Whether a plugin is active, free or premium.
	 *
	 * @param string $slug WordPress.org slug.
	 * @return bool
	 */
	private static function is_active( $slug ) {
		$active = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		foreach ( $active as $plugin ) {
			if ( self::matches( $plugin, $slug ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The boxes of one row that are still due.
	 *
	 * @param string $row Settings row.
	 * @return array[]
	 */
	private static function due( $row ) {
		$dismissed = (array) get_user_meta( get_current_user_id(), self::DISMISSED, true );
		$due       = array();

		foreach ( self::companions() as $companion ) {
			if ( $row === $companion['row'] && ! in_array( $companion['id'], $dismissed, true ) && ! self::is_active( $companion['slug'] ) ) {
				$due[] = $companion;
			}
		}

		return $due;
	}

	/**
	 * The script closing the boxes, on Settings when there is one.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, SettingsPage::SLUG ) || ! self::due( 'order_screen' ) ) {
			return;
		}

		wp_enqueue_script(
			'vanstr-admin-notices',
			VANSTR_URL . 'assets/js/admin-notices.js',
			array(),
			VANSTR_VERSION,
			true
		);

		if ( current_user_can( 'install_plugins' ) ) {
			add_thickbox();
		}
	}

	/**
	 * Boxes under "Order screen": Multiple Addresses lays out one shipment per
	 * address on that screen.
	 *
	 * @return void
	 */
	public function render_order_screen() {
		foreach ( self::due( 'order_screen' ) as $companion ) {
			$this->render_box( $companion );
		}
	}

	/**
	 * One box.
	 *
	 * @param array $companion The plugin suggested.
	 * @return void
	 */
	private function render_box( array $companion ) {
		if ( current_user_can( 'install_plugins' ) ) {
			$url   = self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $companion['slug'] ) . '&TB_iframe=true&width=772&height=700' );
			$attrs = 'class="button thickbox open-plugin-details-modal"';
		} else {
			$url   = 'https://wordpress.org/plugins/' . rawurlencode( $companion['slug'] ) . '/';
			$attrs = 'class="button" target="_blank" rel="noopener noreferrer"';
		}
		?>
		<div class="vanstr-companion" data-vanstr-companion="<?php echo esc_attr( $companion['id'] ); ?>">
			<button type="button" class="vanstr-companion__close" data-vanstr-companion-close
				data-nonce="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>"
				aria-label="<?php esc_attr_e( 'Do not show this again', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">&times;</button>
			<p class="vanstr-companion__text">
				<strong><?php echo esc_html( $companion['name'] ); ?></strong>
				<?php echo esc_html( $companion['text'] ); ?>
			</p>
			<p class="vanstr-companion__actions">
				<?php // $attrs is a fixed string built above. ?>
				<a href="<?php echo esc_url( $url ); ?>" <?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php
					/* translators: %s: plugin name. */
					echo esc_html( sprintf( __( 'Get %s', 'vanquish-shipping-tracking-for-woocommerce' ), $companion['name'] ) );
					?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * AJAX: close a box for good, for this user.
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( self::ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		$id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$known = wp_list_pluck( self::companions(), 'id' );

		if ( ! in_array( $id, $known, true ) ) {
			wp_send_json_error( null, 400 );
		}

		$dismissed   = (array) get_user_meta( get_current_user_id(), self::DISMISSED, true );
		$dismissed[] = $id;

		update_user_meta( get_current_user_id(), self::DISMISSED, array_values( array_unique( array_filter( $dismissed ) ) ) );

		wp_send_json_success();
	}
}

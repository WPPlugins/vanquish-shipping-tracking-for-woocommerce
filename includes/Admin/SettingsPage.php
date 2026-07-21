<?php
/**
 * General settings admin page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Html;
use Vanquish\ShippingTracking\Com\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders the general settings: on which order statuses the tracking info is
 * shown, and whether it is added to WooCommerce emails. Fires the
 * `vanstr_settings_extra` action so premium can inject its own fields.
 */
class SettingsPage {

	/**
	 * Menu/page slug.
	 */
	const SLUG = 'vanstr-settings';

	/**
	 * Whether the settings were just saved.
	 *
	 * @var bool
	 */
	private $saved = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Page styles (the toggles live in the shared admin stylesheet).
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'vanstr-admin',
			VANSTR_URL . 'assets/css/vanstr-admin.css',
			array(),
			VANSTR_VERSION
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$this->maybe_save();

		$settings         = new Settings();
		$show_on_statuses = $settings->get_show_on_statuses();
		$email_enabled    = $settings->is_email_enabled();
		$statuses         = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shipping Tracking — Settings', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'vanstr_save_settings', 'vanstr_settings_nonce' ); ?>

				<div class="card" style="max-width:90%;padding:2px 20px 14px;">
				<h2><?php esc_html_e( 'General', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show tracking on statuses', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<fieldset>
								<p class="description" style="margin-bottom:12px;"><?php esc_html_e( 'Show the tracking info only when the order has one of these statuses. Leave them all off to always show it.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
								<div class="vanstr-toggle-grid">
									<?php foreach ( $statuses as $key => $label ) : ?>
										<?php $value = preg_replace( '/^wc-/', '', $key ); ?>
										<?php Html::toggle( 'vanstr_show_on_statuses[]', in_array( $value, $show_on_statuses, true ), $label, $value ); ?>
									<?php endforeach; ?>
								</div>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Emails', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<?php Html::toggle( 'vanstr_email_enabled', $email_enabled, __( 'Add the tracking info to WooCommerce order emails', 'vanquish-shipping-tracking-for-woocommerce' ) ); ?>
						</td>
					</tr>
				</table>
				</div>

				<?php
				/**
				 * Extension point for premium settings fields.
				 *
				 * @param Settings $settings The settings service.
				 */
				do_action( 'vanstr_settings_extra', $settings );
				?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle the form submission.
	 *
	 * @return void
	 */
	private function maybe_save() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_settings_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_settings_nonce'] ) ), 'vanstr_save_settings' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$statuses = isset( $_POST['vanstr_show_on_statuses'] )
			? array_map( 'sanitize_key', (array) wp_unslash( $_POST['vanstr_show_on_statuses'] ) )
			: array();
		$statuses = array_values( array_filter( $statuses ) );

		( new Settings() )->save(
			array(
				'show_on_statuses' => $statuses,
				'email_enabled'    => isset( $_POST['vanstr_email_enabled'] ),
			)
		);

		/**
		 * Settings form submitted and accepted.
		 *
		 * Fired only after the nonce and the capability were verified, so the
		 * listeners (premium fields) can read $_POST and save their own options.
		 */
		do_action( 'vanstr_settings_saved' );

		$this->saved = true;
	}
}

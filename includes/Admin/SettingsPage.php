<?php
/**
 * General settings admin page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Html;
use Vanquish\ShippingTracking\Com\ProTeaser;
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
	 * Whether the settings were just reset.
	 *
	 * @var bool
	 */
	private $reset = false;

	/**
	 * Whether a reset was submitted without ticking the confirmation.
	 *
	 * @var bool
	 */
	private $reset_unconfirmed = false;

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

		// Both run before the settings are read, so the page reflects what just
		// happened instead of the values it started with.
		$this->maybe_reset();
		$this->maybe_save();

		$settings         = new Settings();
		$show_on_statuses    = $settings->get_show_on_statuses();
		$email_enabled       = $settings->is_email_enabled();
		$complete_on_save    = $settings->completes_on_save();
		$prefill_dispatch    = $settings->prefills_dispatch_date();
		$email_position      = $settings->get( 'email_position', 'before' );
		$order_page_position = $settings->get( 'order_page_position', 'after' );
		$statuses         = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shipping Tracking — Settings', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h1>

			<?php if ( $this->saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $this->reset ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings reset. The tracking on your orders was left untouched.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $this->reset_unconfirmed ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Nothing was reset: tick the confirmation box first.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p></div>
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

					<tr>
						<th scope="row"><?php esc_html_e( 'Order screen', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<?php Html::toggle( 'vanstr_complete_on_save', $complete_on_save, __( 'Tick "Mark this order as completed" by default on the order screen', 'vanquish-shipping-tracking-for-woocommerce' ) ); ?>
							<p class="description">
								<?php esc_html_e( 'For warehouses that complete an order as soon as the tracking is entered: with this on, typing the tracking number and pressing Update is enough. Leave it off if you open orders for other reasons — the toggle is always there on the order itself either way.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
							</p>

							<p style="margin-top:14px;">
								<?php Html::toggle( 'vanstr_prefill_dispatch_date', $prefill_dispatch, __( 'Start the dispatch date on today\'s date', 'vanquish-shipping-tracking-for-woocommerce' ) ); ?>
							</p>
							<p class="description">
								<?php esc_html_e( 'Only on orders that have no dispatch date yet, and only in the box: nothing is written to the order until you press Update. Turn it on if you enter the tracking on the day you ship.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
							</p>
						</td>
					</tr>

					<?php if ( ProTeaser::should_show() ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Trackings from shipping services', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
							<td>
								<input type="hidden" name="vanstr_held_digest_shown" value="1" />
								<?php Html::toggle( 'vanstr_held_digest', $settings->sends_held_digest(), __( 'Email me a daily summary of the trackings my customers cannot see', 'vanquish-shipping-tracking-for-woocommerce' ) ); ?>
								<p class="description">
									<?php esc_html_e( 'When a shipping service sends a second tracking for an order, the free version keeps it on the order but shows your customer only the first one. The summary lists those orders, at most once a day, and only when it happens.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
								</p>
							</td>
						</tr>
					<?php endif; ?>

					<tr>
						<th scope="row"><label for="vanstr_email_position"><?php esc_html_e( 'Position in emails', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label></th>
						<td>
							<select name="vanstr_email_position" id="vanstr_email_position">
								<?php foreach ( Settings::positions() as $vanstr_key => $vanstr_label ) : ?>
									<option value="<?php echo esc_attr( $vanstr_key ); ?>" <?php selected( $email_position, $vanstr_key ); ?>><?php echo esc_html( $vanstr_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Where the tracking appears inside the order emails. Before the table puts it at the top, which is usually what a customer is looking for in a shipping email.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="vanstr_order_page_position"><?php esc_html_e( 'Position on the order page', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label></th>
						<td>
							<select name="vanstr_order_page_position" id="vanstr_order_page_position">
								<?php foreach ( Settings::positions() as $vanstr_key => $vanstr_label ) : ?>
									<option value="<?php echo esc_attr( $vanstr_key ); ?>" <?php selected( $order_page_position, $vanstr_key ); ?>><?php echo esc_html( $vanstr_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Where the tracking appears on the order details / My Account page.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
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

			<?php
			// Its own form: HTML forbids nesting, and a destructive action must not
			// ride along with the normal Save button.
			?>
			<form method="post">
				<?php wp_nonce_field( 'vanstr_reset_settings', 'vanstr_reset_nonce' ); ?>

				<div class="card" style="max-width:90%;padding:2px 20px 18px;border-left:4px solid #d63638;">
					<h2><?php esc_html_e( 'Reset settings', 'vanquish-shipping-tracking-for-woocommerce' ); ?></h2>

					<p class="description" style="max-width:640px;">
						<?php esc_html_e( 'Deletes every setting of this plugin and returns it to its defaults: general options, message templates, custom carriers, enabled carriers, and — with the premium version — providers and API keys, estimate rules, delivery options and import settings.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</p>

					<p class="description" style="max-width:640px;">
						<strong><?php esc_html_e( 'The tracking saved on your orders is not touched.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></strong>
						<?php esc_html_e( 'Carriers, tracking numbers and dispatch dates stay on every order, exactly as they are. Only the configuration is cleared, and it cannot be undone.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</p>

					<p style="margin:14px 0 12px;">
						<label>
							<input type="checkbox" name="vanstr_reset_confirm" value="1" />
							<?php esc_html_e( 'Yes, delete all the settings of this plugin.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						</label>
					</p>

					<button type="submit" class="button button-secondary" style="color:#d63638;border-color:#d63638;">
						<?php esc_html_e( 'Reset settings', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					</button>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle the "reset settings" submission.
	 *
	 * Guarded three ways, because it is destructive and cannot be undone: its own
	 * nonce (so it can never be triggered by the normal Save), the capability, and
	 * an explicit confirmation checkbox. Order data is not involved — Settings::reset()
	 * only touches the options declared as merchant configuration.
	 *
	 * @return void
	 */
	private function maybe_reset() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_reset_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_reset_nonce'] ) ), 'vanstr_reset_settings' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_reset_confirm'] ) ) {
			$this->reset_unconfirmed = true;
			return;
		}

		Settings::reset();

		/**
		 * The plugin settings were reset to their defaults.
		 *
		 * Fires after the options are gone, so listeners can drop anything derived
		 * from them (caches, scheduled events…).
		 */
		do_action( 'vanstr_settings_reset' );

		$this->reset = true;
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

		// Everything above is the guard; everything below is the logic, and it
		// lives in its own method so it can be exercised without a request.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in save_from().
		$this->save_from( wp_unslash( $_POST ) );

		$this->saved = true;
	}

	/**
	 * Persist a submitted form.
	 *
	 * Split out of maybe_save() so the part worth testing — reading the fields,
	 * sanitizing them and writing them — can be called with a plain array,
	 * without a request, a nonce or a logged-in user. The caller is responsible
	 * for the nonce, the capability and unslashing.
	 *
	 * @param array $input Unslashed form data (the shape of $_POST).
	 * @return void
	 */
	public function save_from( array $input ) {
		$statuses = isset( $input['vanstr_show_on_statuses'] )
			? array_map( 'sanitize_key', (array) $input['vanstr_show_on_statuses'] )
			: array();
		$statuses = array_values( array_filter( $statuses ) );

		$positions = array_keys( Settings::positions() );

		$email_position      = isset( $input['vanstr_email_position'] ) ? sanitize_key( $input['vanstr_email_position'] ) : 'before';
		$order_page_position = isset( $input['vanstr_order_page_position'] ) ? sanitize_key( $input['vanstr_order_page_position'] ) : 'after';

		$values = array(
			'show_on_statuses'    => $statuses,
			'email_enabled'       => isset( $input['vanstr_email_enabled'] ),
			'complete_on_save'    => isset( $input['vanstr_complete_on_save'] ),
			'prefill_dispatch_date' => isset( $input['vanstr_prefill_dispatch_date'] ),
			'email_position'      => in_array( $email_position, $positions, true ) ? $email_position : 'before',
			'order_page_position' => in_array( $order_page_position, $positions, true ) ? $order_page_position : 'after',
		);

		// The summary switch is only on the page in the free version. Read it
		// only when it was there, or saving the page in premium would turn it
		// off behind the merchant's back (an absent checkbox reads as "off").
		if ( isset( $input['vanstr_held_digest_shown'] ) ) {
			$values['held_digest'] = isset( $input['vanstr_held_digest'] );
		}

		( new Settings() )->save( $values );

		/**
		 * Settings form submitted and accepted.
		 *
		 * Fired only after the nonce and the capability were verified, so the
		 * listeners (premium fields) can read $_POST and save their own options.
		 */
		do_action( 'vanstr_settings_saved' );
	}
}

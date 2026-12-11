<?php
/**
 * General settings admin page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\Html;
use Vanquish\ShippingTracking\Com\ProTeaser;
use Vanquish\ShippingTracking\Com\Settings;
use Vanquish\ShippingTracking\Com\UniversalTracker;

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
	 * How many carriers the "where the link goes" table lists before it stops.
	 */
	const LINK_MAP_ROWS = 10;

	/**
	 * Tracking number used in the sample addresses of that table.
	 */
	const SAMPLE_NUMBER = '1234567890';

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

		wp_enqueue_script(
			'vanstr-settings-link',
			VANSTR_URL . 'assets/js/settings-link.js',
			array(),
			VANSTR_VERSION,
			true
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
						<th scope="row"><?php esc_html_e( 'Tracking link', 'vanquish-shipping-tracking-for-woocommerce' ); ?></th>
						<td>
							<?php $this->render_tracking_link(); ?>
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

							<?php
							/**
							 * Under the order screen options: other plugins that work with them.
							 *
							 * @since 1.5.6
							 */
							do_action( 'vanstr_settings_order_screen' );
							?>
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
	 * The "Tracking link" row: the carrier's page or a universal tracker.
	 *
	 * Everything is drawn for the saved choice, so the row is right without
	 * JavaScript; assets/js/settings-link.js only shows and hides what is
	 * already here when the merchant tries another choice before saving.
	 *
	 * @return void
	 */
	public function render_tracking_link() {
		$universal = new UniversalTracker();
		$services  = UniversalTracker::services();
		$mode      = $universal->mode();
		$service   = $universal->service();
		$map       = $this->link_map();

		$choices = array(
			UniversalTracker::MODE_CARRIER  => array(
				__( 'The carrier\'s own page', 'vanquish-shipping-tracking-for-woocommerce' ),
				__( 'The link opens the tracking page of the carrier. For carriers with no direct link the customer lands on a generic page and types the number again.', 'vanquish-shipping-tracking-for-woocommerce' ),
			),
			UniversalTracker::MODE_FALLBACK => array(
				__( 'A universal tracking page, when the carrier has no direct link', 'vanquish-shipping-tracking-for-woocommerce' ),
				__( 'Carriers that open the parcel directly keep their own page. The others open a universal tracker with the number already filled in.', 'vanquish-shipping-tracking-for-woocommerce' ),
			),
			UniversalTracker::MODE_ALWAYS   => array(
				__( 'Always a universal tracking page', 'vanquish-shipping-tracking-for-woocommerce' ),
				__( 'Every carrier of the catalogue opens the universal tracker.', 'vanquish-shipping-tracking-for-woocommerce' ),
			),
		);
		?>
		<div class="vanstr-linkopt" data-mode="<?php echo esc_attr( $mode ); ?>" data-service="<?php echo esc_attr( $service ); ?>">
			<fieldset class="vanstr-linkchoices">
				<legend class="screen-reader-text"><?php esc_html_e( 'Tracking link', 'vanquish-shipping-tracking-for-woocommerce' ); ?></legend>
				<?php foreach ( $choices as $vanstr_key => $vanstr_choice ) : ?>
					<label class="vanstr-linkchoice<?php echo $vanstr_key === $mode ? ' is-on' : ''; ?>">
						<input type="radio" name="vanstr_tracking_link_mode" value="<?php echo esc_attr( $vanstr_key ); ?>" <?php checked( $mode, $vanstr_key ); ?> />
						<span class="vanstr-linkchoice__text">
							<strong>
								<?php echo esc_html( $vanstr_choice[0] ); ?>
								<?php if ( UniversalTracker::MODE_FALLBACK === $vanstr_key ) : ?>
									<em class="vanstr-linkchoice__tag"><?php esc_html_e( 'recommended', 'vanquish-shipping-tracking-for-woocommerce' ); ?></em>
								<?php endif; ?>
							</strong>
							<span><?php echo esc_html( $vanstr_choice[1] ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<p class="vanstr-linksvc<?php echo UniversalTracker::MODE_CARRIER === $mode ? ' is-off' : ''; ?>">
				<label for="vanstr_tracking_link_service"><strong><?php esc_html_e( 'Universal tracker', 'vanquish-shipping-tracking-for-woocommerce' ); ?></strong></label>
				<select name="vanstr_tracking_link_service" id="vanstr_tracking_link_service">
					<?php foreach ( $services as $vanstr_key => $vanstr_service ) : ?>
						<option value="<?php echo esc_attr( $vanstr_key ); ?>" <?php selected( $service, $vanstr_key ); ?>><?php echo esc_html( $vanstr_service['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( 'A free service of another company, with its own brand and, on some pages, ads. Track123 has the plainer page; 17TRACK knows more carriers. Your own custom companies always keep the link you gave them.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></span>
			</p>

			<div class="vanstr-linkmap">
				<h3>
					<?php
					echo esc_html(
						$map['chosen']
							? __( 'Where the link goes, for the carriers you enabled', 'vanquish-shipping-tracking-for-woocommerce' )
							: __( 'Where the link goes', 'vanquish-shipping-tracking-for-woocommerce' )
					);
					?>
				</h3>

				<?php if ( ! empty( $map['rows'] ) ) : ?>
					<table>
						<?php foreach ( $map['rows'] as $vanstr_row ) : ?>
							<?php $vanstr_universal = $universal->replaces( $vanstr_row['carrier'] ); ?>
							<tr data-direct="<?php echo 'direct' === $vanstr_row['kind'] ? '1' : '0'; ?>">
								<td class="vanstr-linkmap__name"><?php echo esc_html( $vanstr_row['name'] ); ?></td>
								<td class="vanstr-linkmap__kind"><?php echo esc_html( $this->link_kind_label( $vanstr_row['kind'] ) ); ?></td>
								<td>
									<div class="vanstr-linkmap__own" <?php echo $vanstr_universal ? 'hidden' : ''; ?>>
										<?php if ( '' === $vanstr_row['own'] ) : ?>
											<span class="vanstr-pill vanstr-pill--none"><?php esc_html_e( 'No link', 'vanquish-shipping-tracking-for-woocommerce' ); ?></span>
										<?php else : ?>
											<span class="vanstr-pill vanstr-pill--own"><?php echo esc_html( 'direct' === $vanstr_row['kind'] ? __( 'Carrier\'s page', 'vanquish-shipping-tracking-for-woocommerce' ) : __( 'Carrier\'s page, generic', 'vanquish-shipping-tracking-for-woocommerce' ) ); ?></span>
											<code><?php echo esc_html( $vanstr_row['own'] ); ?></code>
										<?php endif; ?>
									</div>
									<?php foreach ( $services as $vanstr_key => $vanstr_service ) : ?>
										<div class="vanstr-linkmap__uni" data-service="<?php echo esc_attr( $vanstr_key ); ?>" <?php echo ( $vanstr_universal && $vanstr_key === $service ) ? '' : 'hidden'; ?>>
											<span class="vanstr-pill vanstr-pill--uni"><?php echo esc_html( $vanstr_service['name'] ); ?></span>
											<code><?php echo esc_html( $map['samples'][ $vanstr_key ] ); ?></code>
										</div>
									<?php endforeach; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>

				<p class="vanstr-linkmap__sum">
					<?php if ( $map['more'] > 0 ) : ?>
						<?php
						/* translators: %d: number of carriers not listed in the table. */
						echo esc_html( sprintf( __( 'And %d more of your carriers, by the same rule.', 'vanquish-shipping-tracking-for-woocommerce' ), $map['more'] ) );
						?>
						<br />
					<?php endif; ?>

					<span data-mode="<?php echo esc_attr( UniversalTracker::MODE_CARRIER ); ?>" <?php echo UniversalTracker::MODE_CARRIER === $mode ? '' : 'hidden'; ?>>
						<?php
						/* translators: 1: number of carriers with a direct link, 2: total number of carriers. */
						echo esc_html( sprintf( __( 'Carriers whose link opens the parcel directly: %1$d of %2$d.', 'vanquish-shipping-tracking-for-woocommerce' ), $map['direct'], $map['total'] ) );
						?>
					</span>

					<?php foreach ( array( UniversalTracker::MODE_FALLBACK, UniversalTracker::MODE_ALWAYS ) as $vanstr_mode ) : ?>
						<?php foreach ( $services as $vanstr_key => $vanstr_service ) : ?>
							<span data-mode="<?php echo esc_attr( $vanstr_mode ); ?>" data-service="<?php echo esc_attr( $vanstr_key ); ?>" <?php echo ( $vanstr_mode === $mode && $vanstr_key === $service ) ? '' : 'hidden'; ?>>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: name of the universal tracking service (17TRACK, Track123), 2: number of carriers, 3: total number of carriers. */
										__( 'Carriers whose link will open %1$s: %2$d of %3$d.', 'vanquish-shipping-tracking-for-woocommerce' ),
										$vanstr_service['name'],
										UniversalTracker::MODE_ALWAYS === $vanstr_mode ? $map['total'] : $map['total'] - $map['direct'],
										$map['total']
									)
								);
								?>
							</span>
						<?php endforeach; ?>
					<?php endforeach; ?>

					<?php if ( ! $map['chosen'] ) : ?>
						<?php esc_html_e( 'You have not picked your carriers yet, so this counts the whole catalogue.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
					<?php endif; ?>
				</p>
			</div>

			<p class="description"><?php esc_html_e( 'Applies to every tracking link: the order page, the emails, the "Track shipment" button and the admin. The carrier name and logo stay as they are.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
			<p class="description vanstr-linkopt__lang"><?php esc_html_e( 'The universal page opens in your customer\'s language when the service offers it, in English otherwise. The updates written by the carrier stay in the carrier\'s language.', 'vanquish-shipping-tracking-for-woocommerce' ); ?></p>
		</div>
		<?php
	}

	/**
	 * What the "where the link goes" table shows.
	 *
	 * The carriers are the ones the merchant enabled. A merchant who never
	 * picked any has all of the catalogue enabled, and 1,600 rows explain
	 * nothing: there the table is left out and only the counts are given.
	 *
	 * @return array {
	 *     @type bool  $chosen  Whether the merchant picked their carriers.
	 *     @type int   $total   Carriers counted.
	 *     @type int   $direct  How many of them link straight to the parcel.
	 *     @type array $rows    First carriers: name, kind (direct|generic|none), own (sample address), carrier.
	 *     @type int   $more    Carriers counted but not listed.
	 *     @type array $samples Sample address of each universal service, keyed by service id.
	 * }
	 */
	public function link_map() {
		$carriers  = new Carriers();
		$universal = new UniversalTracker();
		$enabled   = $carriers->get_enabled();
		$chosen    = count( $enabled ) < count( $carriers->get_all() );
		$direct    = 0;
		$rows      = array();

		foreach ( $enabled as $slug => $carrier ) {
			$url  = isset( $carrier['tracking_url'] ) ? (string) $carrier['tracking_url'] : '';
			$kind = Carriers::has_direct_link( $url ) ? 'direct' : ( '' === $url ? 'none' : 'generic' );

			if ( 'direct' === $kind ) {
				++$direct;
			}

			if ( $chosen && count( $rows ) < self::LINK_MAP_ROWS ) {
				$rows[] = array(
					'name'    => isset( $carrier['name'] ) ? (string) $carrier['name'] : (string) $slug,
					'kind'    => $kind,
					'own'     => $carriers->get_tracking_url( $slug, self::SAMPLE_NUMBER ),
					'carrier' => $carrier,
				);
			}
		}

		$samples = array();
		foreach ( array_keys( UniversalTracker::services() ) as $service ) {
			$samples[ $service ] = $universal->get_url( self::SAMPLE_NUMBER, null, $service );
		}

		return array(
			'chosen'  => $chosen,
			'total'   => count( $enabled ),
			'direct'  => $direct,
			'rows'    => $rows,
			'more'    => $chosen ? count( $enabled ) - count( $rows ) : 0,
			'samples' => $samples,
		);
	}

	/**
	 * The words for a kind of carrier link.
	 *
	 * @param string $kind direct, generic or none.
	 * @return string
	 */
	private function link_kind_label( $kind ) {
		if ( 'direct' === $kind ) {
			return __( 'direct link', 'vanquish-shipping-tracking-for-woocommerce' );
		}

		return 'none' === $kind
			? __( 'no link at all', 'vanquish-shipping-tracking-for-woocommerce' )
			: __( 'no direct link', 'vanquish-shipping-tracking-for-woocommerce' );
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

		// The tracking link is read only when its radio was on the form: an
		// absent field must never move every customer link back to the default.
		if ( isset( $input['vanstr_tracking_link_mode'] ) ) {
			$link_mode    = sanitize_key( $input['vanstr_tracking_link_mode'] );
			$link_service = isset( $input['vanstr_tracking_link_service'] ) ? sanitize_key( $input['vanstr_tracking_link_service'] ) : '';
			$services     = UniversalTracker::services();

			$values['tracking_link_mode'] = in_array( $link_mode, UniversalTracker::modes(), true ) ? $link_mode : UniversalTracker::MODE_CARRIER;

			// An unknown service is not stored: the first of the list is then used.
			$values['tracking_link_service'] = isset( $services[ $link_service ] ) ? $link_service : '';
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

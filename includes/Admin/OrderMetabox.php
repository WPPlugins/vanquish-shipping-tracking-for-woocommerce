<?php
/**
 * Order edit screen metabox.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\Html;
use Vanquish\ShippingTracking\Com\Settings;
use Vanquish\ShippingTracking\Com\AdminAssets;
use Vanquish\ShippingTracking\Com\DateField;
use Vanquish\ShippingTracking\Com\CustomCompanies;
use Vanquish\ShippingTracking\Com\Order;
use Vanquish\ShippingTracking\Com\TrackingLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Adds the tracking number + carrier fields to the order edit screen and saves
 * them. Works on both the classic ("shop_order" post) and HPOS order screens.
 *
 * Fires the `vanstr_order_metabox_extra` action so premium features (additional
 * shipments, dispatch date, custom text, "send notification") can inject their
 * own fields without touching this base file.
 */
class OrderMetabox {

	/**
	 * Text domain.
	 */
	const TD = 'vanquish-shipping-tracking-for-woocommerce';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
		// Priority 10 is load-bearing, not a default left in place. WooCommerce
		// applies the order's status change later in this same hook, and the
		// status email is composed at that moment: tracking written after it is
		// simply not in the message. The legacy plugin learned this the hard way
		// and left the finding in a comment next to its own registration —
		// "using 99 info are not embedded into emails". Verified again on a live
		// order: number and carrier set while switching to Completed in one save,
		// and the tracking block is in the email.
		//
		// So: do not move this later, and be careful adding work that defers the
		// write (a scheduled job, an async task). The failure is quiet — the mail
		// still arrives, only without the tracking.
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ), 10, 1 );

		// The status change goes LAST, on purpose, and for a different reason than
		// the one above. By 99 WooCommerce has already applied whatever the status
		// dropdown said, so ours is the final word instead of the two fighting —
		// and the tracking saved at 10 is in place, so the completed email carries
		// it. The legacy plugin landed on exactly this pair of priorities.
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'maybe_complete' ), 99, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Load the metabox styles on the order screen (classic and HPOS).
	 *
	 * @return void
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || false === strpos( (string) $screen->id, 'order' ) ) {
			return;
		}

		wp_enqueue_style(
			'vanstr-admin',
			VANSTR_URL . 'assets/css/vanstr-admin.css',
			array(),
			VANSTR_VERSION
		);

		// Every date field on this screen comes from DateField, including the
		// premium ones (extra shipments, requested delivery date), so the picker
		// is loaded once here for the whole screen.
		AdminAssets::enqueue_datepicker();
	}

	/**
	 * Register the metabox on the current order screen (classic or HPOS).
	 *
	 * @return void
	 */
	public function add_metabox() {
		$screen = 'shop_order';
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screen = wc_get_page_screen_id( 'shop-order' );
		}

		add_meta_box(
			'vanstr_tracking',
			__( 'Shipping tracking', 'vanquish-shipping-tracking-for-woocommerce' ),
			array( $this, 'render' ),
			$screen,
			// Side column: assigning tracking is the single most frequent thing a
			// merchant does on this screen, and in the main column it sat below the
			// items table and the custom fields, far out of sight.
			//
			// The trade-off is width (~280px). Moving here REQUIRED two stylesheet
			// changes, so do not move it back without revisiting them: the fields had
			// no width of their own (a bare select sized itself to the longest carrier
			// name and overflowed), and the selectWoo containers needed the same
			// forced-100% fix the estimator rule cards already carry.
			'side',
			'high'
		);
	}

	/**
	 * Render the metabox.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post (classic) or order (HPOS).
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $this->resolve_order( $post_or_order );
		if ( ! $order ) {
			return;
		}

		$order_service    = new Order();
		$current_number   = $order_service->get_tracking_number( $order );
		$current_carrier  = $order_service->get_carrier( $order );
		$current_dispatch = $order_service->get_dispatch_date( $order );

		$custom     = ( new CustomCompanies() )->get_all();
		$predefined = ( new Carriers() )->get_enabled();

		// An order with no carrier yet starts on the default one, if the merchant
		// set it. Only the DROPDOWN is preselected: nothing is written until they
		// save, so opening an order changes nothing on its own.
		$selected_carrier = '' !== $current_carrier ? $current_carrier : Carriers::get_default();

		// The link to the carrier's own tracking page, built from what is SAVED
		// rather than from what is currently typed in the boxes — following a link
		// to a number that was never stored would be a small lie.
		$tracking_url = ( new TrackingLink() )->get_url_for_order( $order );

		// Offered only when there is somewhere to go: on an order that is already
		// completed the toggle would be a switch that does nothing.
		$settings       = new Settings();
		$can_complete   = ! $order->has_status( 'completed' );
		$complete_start = $settings->completes_on_save();
		$dispatch_start = $this->dispatch_start( $current_dispatch, $settings );

		wp_nonce_field( 'vanstr_save_order_tracking', 'vanstr_tracking_nonce' );
		?>
		<div class="vanstr-shipment vanstr-shipment--main">
			<p class="form-field">
				<label for="vanstr_carrier"><?php esc_html_e( 'Carrier', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label>
				<select id="vanstr_carrier" name="vanstr_carrier" class="wc-enhanced-select" style="width:100%;max-width:340px;">
					<option value=""><?php esc_html_e( '— Select a carrier —', 'vanquish-shipping-tracking-for-woocommerce' ); ?></option>
					<?php if ( ! empty( $custom ) ) : ?>
						<optgroup label="<?php esc_attr_e( 'Custom companies', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
							<?php foreach ( $custom as $id => $company ) : ?>
								<?php if ( empty( $company['name'] ) ) { continue; } ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $selected_carrier, (string) $id ); ?>><?php echo esc_html( $company['name'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
					<optgroup label="<?php esc_attr_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
						<?php foreach ( $predefined as $slug => $carrier ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected_carrier, (string) $slug ); ?>><?php echo esc_html( $carrier['name'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
			</p>

			<p class="form-field">
				<label for="vanstr_tracking_number"><?php esc_html_e( 'Tracking number', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label>
				<input type="text" id="vanstr_tracking_number" name="vanstr_tracking_number" value="<?php echo esc_attr( $current_number ); ?>" style="width:100%;max-width:340px;" />
			</p>

			<?php if ( '' !== $tracking_url ) : ?>
				<p class="form-field" style="margin-top:-6px;">
					<a href="<?php echo esc_url( $tracking_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Track this shipment', 'vanquish-shipping-tracking-for-woocommerce' ); ?>
						<span class="dashicons dashicons-external" style="font-size:14px;width:14px;height:14px;vertical-align:text-top;"></span>
					</a>
				</p>
			<?php endif; ?>

			<?php if ( $can_complete ) : ?>
				<p class="form-field">
					<?php
					Html::toggle(
						'vanstr_complete_order',
						$complete_start,
						__( 'Mark this order as completed', 'vanquish-shipping-tracking-for-woocommerce' )
					);
					?>
				</p>
			<?php endif; ?>

			<p class="form-field">
				<label for="vanstr_dispatch_date"><?php esc_html_e( 'Dispatch date', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label>
				<?php DateField::render( 'vanstr_dispatch_date', $dispatch_start, array( 'id' => 'vanstr_dispatch_date' ) ); ?>
			</p>

			<?php
			/**
			 * Extension point inside the main shipment (premium adds its note and
			 * item selection here).
			 *
			 * @param \WC_Order $order The order being edited.
			 */
			do_action( 'vanstr_order_metabox_main_extra', $order );
			?>
		</div>

		<?php
		/**
		 * Extension point after the main shipment (premium adds the additional
		 * shipments here).
		 *
		 * @param \WC_Order $order The order being edited.
		 */
		do_action( 'vanstr_order_metabox_extra', $order );
	}

	/**
	 * Save the tracking fields.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function save( $order_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_tracking_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_tracking_nonce'] ) ), 'vanstr_save_order_tracking' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in save_from().
		$this->save_from( $order, wp_unslash( $_POST ) );
	}

	/**
	 * Apply the "mark as completed" toggle, late in the save.
	 *
	 * Same guard as save(): same form, same nonce, same capability.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function maybe_complete( $order_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST['vanstr_tracking_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vanstr_tracking_nonce'] ) ), 'vanstr_save_order_tracking' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only a presence check below.
		$this->complete_from( $order, wp_unslash( $_POST ) );
	}

	/**
	 * Complete the order when the toggle was on.
	 *
	 * Restores a shortcut the legacy CodeCanyon plugin had. It saves a merchant
	 * two gestures per order — one tick instead of opening the status dropdown,
	 * finding the entry and clicking it, with the eyes crossing the screen in
	 * between. Irrelevant once, worth having on two hundred orders a day, which
	 * is how the warehouse staff who asked for it back put it.
	 *
	 * Returns whether the status was changed, so a test can tell "did nothing"
	 * from "did something".
	 *
	 * @param \WC_Order $order Order.
	 * @param array     $input Unslashed form data.
	 * @return bool
	 */
	public function complete_from( $order, array $input ) {
		if ( empty( $input['vanstr_complete_order'] ) ) {
			return false;
		}

		// Already completed: nothing to do, and re-running the transition would
		// send the completed email a second time.
		if ( $order->has_status( 'completed' ) ) {
			return false;
		}

		// Manual, like the legacy plugin did: the note then reads as changed by
		// the person who ticked it rather than by the system, which is the truth.
		$order->update_status( 'completed', '', true );

		return true;
	}

	/**
	 * What the dispatch date box starts on.
	 *
	 * Its own method rather than three lines inside render(), so the rule can be
	 * tested: rendering is the one part of this class the harness cannot reach.
	 *
	 * An order that already has a dispatch date always wins — prefilling over a
	 * stored value would quietly rewrite history on any order opened to look at.
	 *
	 * @param string   $current  Dispatch date stored on the order (Y-m-d, or empty).
	 * @param Settings $settings Settings service.
	 * @return string
	 */
	public function dispatch_start( $current, Settings $settings ) {
		if ( '' !== (string) $current ) {
			return (string) $current;
		}

		return $settings->prefills_dispatch_date() ? current_time( 'Y-m-d' ) : '';
	}

	/**
	 * Write the submitted tracking onto an order.
	 *
	 * Split out of save() so it can be called with an order and a plain array,
	 * without a request, a nonce or a logged-in user. The caller is responsible
	 * for the nonce, the capability and unslashing.
	 *
	 * @param \WC_Order $order The order being saved.
	 * @param array     $input Unslashed form data (the shape of $_POST).
	 * @return void
	 */
	public function save_from( $order, array $input ) {
		$tracking_number = isset( $input['vanstr_tracking_number'] )
			? sanitize_text_field( $input['vanstr_tracking_number'] )
			: '';
		$carrier         = isset( $input['vanstr_carrier'] )
			? sanitize_text_field( $input['vanstr_carrier'] )
			: '';
		// The field is a text input driven by a date picker now, so what arrives
		// is only as good as what was typed: normalize() keeps a real 'Y-m-d' and
		// drops anything else, where the browser used to guarantee the format.
		$dispatch_date   = isset( $input['vanstr_dispatch_date'] )
			? DateField::normalize( $input['vanstr_dispatch_date'] )
			: '';

		( new Order() )->set_tracking( $order, $tracking_number, $carrier, $dispatch_date );

		/**
		 * The tracking metabox was submitted and accepted.
		 *
		 * Fired only after the nonce and the capability were verified, so the
		 * listeners (premium fields) can safely read $_POST.
		 *
		 * @param \WC_Order $order The order being saved.
		 */
		do_action( 'vanstr_order_metabox_save', $order );
	}

	/**
	 * Normalize the metabox callback argument into a WC_Order.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or order.
	 * @return \WC_Order|null
	 */
	private function resolve_order( $post_or_order ) {
		if ( $post_or_order instanceof \WC_Order ) {
			return $post_or_order;
		}

		if ( is_object( $post_or_order ) && isset( $post_or_order->ID ) ) {
			$order = wc_get_order( $post_or_order->ID );
			return $order instanceof \WC_Order ? $order : null;
		}

		return null;
	}
}

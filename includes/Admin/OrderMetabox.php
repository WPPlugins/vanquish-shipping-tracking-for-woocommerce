<?php
/**
 * Order edit screen metabox.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\AdminAssets;
use Vanquish\ShippingTracking\Com\DateField;
use Vanquish\ShippingTracking\Com\CustomCompanies;
use Vanquish\ShippingTracking\Com\Order;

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
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ), 10, 1 );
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
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current_carrier, (string) $id ); ?>><?php echo esc_html( $company['name'] ); ?></option>
							<?php endforeach; ?>
						</optgroup>
					<?php endif; ?>
					<optgroup label="<?php esc_attr_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
						<?php foreach ( $predefined as $slug => $carrier ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $current_carrier, (string) $slug ); ?>><?php echo esc_html( $carrier['name'] ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				</select>
			</p>

			<p class="form-field">
				<label for="vanstr_tracking_number"><?php esc_html_e( 'Tracking number', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label>
				<input type="text" id="vanstr_tracking_number" name="vanstr_tracking_number" value="<?php echo esc_attr( $current_number ); ?>" style="width:100%;max-width:340px;" />
			</p>

			<p class="form-field">
				<label for="vanstr_dispatch_date"><?php esc_html_e( 'Dispatch date', 'vanquish-shipping-tracking-for-woocommerce' ); ?></label>
				<?php DateField::render( 'vanstr_dispatch_date', $current_dispatch, array( 'id' => 'vanstr_dispatch_date' ) ); ?>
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

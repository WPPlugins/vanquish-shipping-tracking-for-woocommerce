<?php
/**
 * Brings in the tracking the official WooCommerce Shipment Tracking extension
 * left on orders.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The official extension keeps every tracking of an order in one meta,
 * `_wc_shipment_tracking_items`: a list of items with tracking_provider (its
 * carrier, by name or sanitize_title()), custom_tracking_provider and
 * custom_tracking_link (for a carrier of the merchant's own), tracking_number,
 * date_shipped (a timestamp) and tracking_id.
 *
 * Each order is converted the first time its tracking is read here (the
 * `vanstr_order_read` action of Com\Order) — like the CodeCanyon migration,
 * with no bulk job to run: orders nobody opens again need nothing, and the ones
 * that matter (in the emails, on the order page, in the admin) are converted
 * the moment they are shown.
 *
 * Two differences from the CodeCanyon migration, both deliberate:
 *
 *  - Nothing of the extension's is deleted. Its meta stays, so switching back
 *    to it loses nothing, and the items already brought in are remembered by
 *    their tracking id instead.
 *  - It keeps working after the first conversion: an item added to that meta
 *    later — by a service that writes it directly through the standard
 *    WooCommerce REST API, as some do — is brought in the next time the order
 *    is read.
 *
 * It runs only while neither the extension nor Advanced Shipment Tracking is
 * active: AST keeps its tracking in the same meta, and whichever of the two is
 * active is the one showing the tracking, so converting its orders would show
 * every parcel twice. Once they are deactivated, their tracking comes over.
 */
class OfficialImport {

	/**
	 * The official extension's meta.
	 */
	const OFFICIAL_META = '_wc_shipment_tracking_items';

	/**
	 * Order meta: the ids of the extension's items already brought in.
	 */
	const META_IMPORTED = '_vanstr_official_imported';

	/**
	 * Orders being imported in this request (guards against re-entry, since
	 * importing reads the order's tracking, which fires the hook again).
	 *
	 * @var array
	 */
	private static $running = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'vanstr_order_read', array( $this, 'maybe_import' ) );
	}

	/**
	 * Whether the import runs on this site.
	 *
	 * @return bool
	 */
	public static function active() {
		/**
		 * Whether the tracking of the official Shipment Tracking extension (and
		 * of Advanced Shipment Tracking, which uses the same meta) is brought in.
		 *
		 * @param bool $active True unless the extension or AST is active.
		 */
		return (bool) apply_filters( 'vanstr_official_import', ! self::owner_active() );
	}

	/**
	 * Whether a plugin that keeps its tracking in OFFICIAL_META is active: the
	 * official extension, or Advanced Shipment Tracking (1.5.7: before, the
	 * import also ran next to AST and each parcel showed twice).
	 *
	 * @return bool
	 */
	public static function owner_active() {
		return class_exists( 'WC_Shipment_Tracking' )
			|| class_exists( 'WC_Advanced_Shipment_Tracking_Actions' )
			|| function_exists( 'ast_get_tracking_items' );
	}

	/**
	 * Bring in the items of an order not brought in yet.
	 *
	 * @param \WC_Order $order Order.
	 * @return int How many trackings were brought in.
	 */
	public function maybe_import( $order ) {
		if ( ! $order instanceof \WC_Order || ! self::active() ) {
			return 0;
		}

		$order_id = $order->get_id();

		if ( isset( self::$running[ $order_id ] ) ) {
			return 0;
		}

		$items = $order->get_meta( self::OFFICIAL_META, true );

		if ( ! is_array( $items ) || empty( $items ) ) {
			return 0;
		}

		$done = $order->get_meta( self::META_IMPORTED, true );
		$done = is_array( $done ) ? $done : array();
		$todo = array();

		foreach ( $items as $item ) {
			if ( is_array( $item ) && ! in_array( self::item_id( $item ), $done, true ) ) {
				$todo[] = $item;
			}
		}

		if ( empty( $todo ) ) {
			return 0;
		}

		self::$running[ $order_id ] = true;

		$intake   = new Intake();
		$imported = array();

		foreach ( $todo as $item ) {
			$custom = isset( $item['custom_tracking_provider'] ) ? trim( (string) $item['custom_tracking_provider'] ) : '';

			$result = $intake->add(
				$order,
				array(
					'number'  => isset( $item['tracking_number'] ) ? (string) $item['tracking_number'] : '',
					'carrier' => '' !== $custom ? $custom : ( isset( $item['tracking_provider'] ) ? (string) $item['tracking_provider'] : '' ),
					'link'    => isset( $item['custom_tracking_link'] ) ? (string) $item['custom_tracking_link'] : '',
					'date'    => isset( $item['date_shipped'] ) ? $item['date_shipped'] : '',
				),
				Intake::SOURCE_OFFICIAL
			);

			// Remembered whatever the outcome: an item without a number, or one
			// the order already had, must not be tried again on every read.
			$done[] = self::item_id( $item );

			if ( in_array( $result['status'], array( 'main', 'additional', 'held' ), true ) ) {
				$imported[] = $result['item'];
			}
		}

		$order->update_meta_data( self::META_IMPORTED, $done );
		$order->save();

		if ( ! empty( $imported ) && method_exists( $order, 'add_order_note' ) ) {
			$labels = array();

			foreach ( $imported as $item ) {
				$labels[] = '' !== $item['carrier_name'] ? sprintf( '%1$s (%2$s)', $item['number'], $item['carrier_name'] ) : $item['number'];
			}

			$order->add_order_note(
				sprintf(
					/* translators: %s: list of tracking numbers, each followed by the carrier name in brackets. */
					__( 'Tracking brought over from WooCommerce Shipment Tracking: %s.', 'vanquish-shipping-tracking-for-woocommerce' ),
					implode( ', ', $labels )
				)
			);
		}

		unset( self::$running[ $order_id ] );

		return count( $imported );
	}

	/**
	 * The id of an item of the extension: its own tracking_id, or — for an
	 * item written without one — a hash of what it holds.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	public static function item_id( array $item ) {
		if ( ! empty( $item['tracking_id'] ) ) {
			return (string) $item['tracking_id'];
		}

		return md5(
			( isset( $item['tracking_provider'] ) ? (string) $item['tracking_provider'] : '' ) . '|'
			. ( isset( $item['custom_tracking_provider'] ) ? (string) $item['custom_tracking_provider'] : '' ) . '|'
			. ( isset( $item['tracking_number'] ) ? (string) $item['tracking_number'] : '' )
		);
	}
}

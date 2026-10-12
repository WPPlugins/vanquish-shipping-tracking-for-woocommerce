<?php
/**
 * How far an order has got: shipped, partially shipped, delivered.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Works out the shipping progress of an order from its shipments.
 *
 * Deliberately NOT an order status. A custom status has to be declared "paid"
 * for the reports, is invisible to the many plugins that only know the core
 * statuses, and leaves orders orphaned when the plugin is deactivated. So the
 * order keeps its WooCommerce status and the progress is read off the shipments
 * every time it is shown.
 *
 * Per shipment:
 *  - no tracking number → "not shipped";
 *  - a tracking number  → "shipped", unless something knows better: premium
 *    monitoring answers through `vanstr_shipment_status` with what the carrier
 *    last reported (in transit, delivered, exception…).
 *
 * Per order, also counting the parcels that are prepared but have no tracking
 * yet (`vanstr_unshipped_parcels`, premium):
 *  - nothing has a tracking number         → not shipped;
 *  - some do, some don't                   → partially shipped;
 *  - all do, but products were left out    → partially shipped;
 *  - all delivered                         → delivered;
 *  - otherwise                             → shipped.
 */
class ShippingProgress {

	const NOT_SHIPPED       = 'not_shipped';
	const SHIPPED           = 'shipped';
	const PARTIALLY_SHIPPED = 'partially_shipped';
	const DELIVERED         = 'delivered';

	/**
	 * The progress of an order.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return array {
	 *     @type array  $shipments The shipments, each with its 'status'.
	 *     @type int    $total     Shipments plus the parcels still without tracking.
	 *     @type int    $shipped   How many of them have a tracking number.
	 *     @type int    $delivered How many of them have been delivered.
	 *     @type bool   $left_out  Whether products are assigned to no shipment.
	 *     @type string $summary   One of the class constants ('' with nothing to ship).
	 * }
	 */
	public function for_order( $order ) {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order );

		$progress = array(
			'shipments' => array(),
			'total'     => 0,
			'shipped'   => 0,
			'delivered' => 0,
			'left_out'  => false,
			'summary'   => '',
		);

		if ( ! $order instanceof \WC_Order ) {
			return $progress;
		}

		$shipments = ( new Shipments() )->get_for_order( $order );

		/**
		 * Parcels that are prepared but not shipped yet: products assigned, no
		 * carrier and no tracking number, so they are not shipments yet.
		 *
		 * @param array     $parcels List of array( 'items' => int[] ).
		 * @param \WC_Order $order   The order.
		 */
		$parcels = apply_filters( 'vanstr_unshipped_parcels', array(), $order );
		$parcels = is_array( $parcels ) ? array_values( array_filter( $parcels, 'is_array' ) ) : array();

		$delivered = 0;
		$groups    = array();

		foreach ( $shipments as $index => $shipment ) {
			$status = $this->shipment_status( $order, $shipment );

			$shipments[ $index ]['status'] = $status;

			if ( self::NOT_SHIPPED !== $status ) {
				++$progress['shipped'];
			}

			if ( self::DELIVERED === $status ) {
				++$delivered;
			}

			$groups[] = isset( $shipment['items'] ) ? (array) $shipment['items'] : array();
		}

		foreach ( $parcels as $parcel ) {
			$groups[] = isset( $parcel['items'] ) ? (array) $parcel['items'] : array();
		}

		$progress['shipments'] = $shipments;
		$progress['delivered'] = $delivered;
		$progress['total']     = count( $shipments ) + count( $parcels );
		$progress['left_out']  = $this->leaves_products_out( $order, $groups );

		if ( 0 === $progress['total'] ) {
			return $progress;
		}

		if ( 0 === $progress['shipped'] ) {
			$progress['summary'] = self::NOT_SHIPPED;
		} elseif ( $progress['shipped'] < $progress['total'] || $progress['left_out'] ) {
			$progress['summary'] = self::PARTIALLY_SHIPPED;
		} elseif ( $delivered === $progress['total'] ) {
			$progress['summary'] = self::DELIVERED;
		} else {
			$progress['summary'] = self::SHIPPED;
		}

		return $progress;
	}

	/**
	 * The status of one shipment.
	 *
	 * @param \WC_Order $order    Order.
	 * @param array     $shipment Shipment row.
	 * @return string
	 */
	public function shipment_status( $order, array $shipment ) {
		$number = isset( $shipment['number'] ) ? trim( (string) $shipment['number'] ) : '';

		if ( '' === $number ) {
			return self::NOT_SHIPPED;
		}

		/**
		 * The status of a shipment that has a tracking number.
		 *
		 * The default is "shipped": all the free version can know. Premium
		 * monitoring replaces it with what the carrier last reported.
		 *
		 * @param string    $status   'shipped' or a normalized carrier status.
		 * @param \WC_Order $order    The order.
		 * @param array     $shipment The shipment.
		 */
		$status = apply_filters( 'vanstr_shipment_status', self::SHIPPED, $order, $shipment );

		return is_string( $status ) && '' !== $status ? $status : self::SHIPPED;
	}

	/**
	 * Human readable name of a status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	public static function label( $status ) {
		$labels = array(
			self::NOT_SHIPPED       => __( 'Not shipped', 'vanquish-shipping-tracking-for-woocommerce' ),
			self::SHIPPED           => __( 'Shipped', 'vanquish-shipping-tracking-for-woocommerce' ),
			self::PARTIALLY_SHIPPED => __( 'Partially shipped', 'vanquish-shipping-tracking-for-woocommerce' ),
			self::DELIVERED         => __( 'Delivered', 'vanquish-shipping-tracking-for-woocommerce' ),
			'in_transit'            => __( 'In transit', 'vanquish-shipping-tracking-for-woocommerce' ),
			'out_for_delivery'      => __( 'Out for delivery', 'vanquish-shipping-tracking-for-woocommerce' ),
			'available_for_pickup'  => __( 'Available for pickup', 'vanquish-shipping-tracking-for-woocommerce' ),
			'failed_attempt'        => __( 'Failed delivery attempt', 'vanquish-shipping-tracking-for-woocommerce' ),
			'exception'             => __( 'Exception', 'vanquish-shipping-tracking-for-woocommerce' ),
			'expired'               => __( 'Expired', 'vanquish-shipping-tracking-for-woocommerce' ),
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( str_replace( '_', ' ', (string) $status ) );
	}

	/**
	 * The colour family of a status, used as a CSS modifier.
	 *
	 * @param string $status Status.
	 * @return string muted|info|partial|success|error
	 */
	public static function tone( $status ) {
		switch ( $status ) {
			case self::DELIVERED:
				return 'success';
			case self::PARTIALLY_SHIPPED:
				return 'partial';
			case 'exception':
			case 'failed_attempt':
				return 'error';
			case self::NOT_SHIPPED:
			case 'expired':
				return 'muted';
			default:
				return 'info';
		}
	}

	/**
	 * Whether some products that need shipping are in no shipment or parcel.
	 *
	 * Only answerable when EVERY shipment names its products: an empty list
	 * means "the whole order", and then nothing can be missing. Products that
	 * do not ship (virtual, downloadable) and fully refunded lines never count.
	 *
	 * @param \WC_Order $order  Order.
	 * @param array     $groups Item ids of each shipment and parcel.
	 * @return bool
	 */
	private function leaves_products_out( $order, array $groups ) {
		if ( empty( $groups ) ) {
			return false;
		}

		$covered = array();

		foreach ( $groups as $items ) {
			if ( empty( $items ) ) {
				return false;
			}

			$covered = array_merge( $covered, array_map( 'absint', $items ) );
		}

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! in_array( (int) $item_id, $covered, true ) && self::item_ships( $order, $item_id, $item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an order line is something that gets shipped.
	 *
	 * Not a virtual or downloadable product, and not a line refunded in full.
	 * When in doubt (a product deleted since) it counts as shipped goods.
	 *
	 * @param \WC_Order $order   Order.
	 * @param int       $item_id Order item id.
	 * @param mixed     $item    Order item.
	 * @return bool
	 */
	public static function item_ships( $order, $item_id, $item ) {
		$product = is_object( $item ) && is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : null;

		if ( is_object( $product ) && is_callable( array( $product, 'needs_shipping' ) ) && ! $product->needs_shipping() ) {
			return false;
		}

		if ( is_object( $item ) && is_callable( array( $item, 'get_quantity' ) ) && is_callable( array( $order, 'get_qty_refunded_for_item' ) )
			&& $item->get_quantity() + $order->get_qty_refunded_for_item( $item_id ) <= 0 ) {
			return false;
		}

		return true;
	}
}

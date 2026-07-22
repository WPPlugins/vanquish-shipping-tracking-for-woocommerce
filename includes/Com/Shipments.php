<?php
/**
 * The shipments attached to an order.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Builds the list of shipments of an order.
 *
 * The free version stores a single tracking number per order, so the list holds
 * at most one entry. Premium appends the additional shipments through the
 * `vanstr_order_shipments` filter, so every consumer (order page, emails,
 * tracking form) supports multiple shipments without any change.
 *
 * Each shipment is an array. The free version fills these:
 *   array(
 *     'carrier'       => (string) carrier id (slug or custom company id),
 *     'carrier_name'  => (string) display name,
 *     'number'        => (string) tracking number,
 *     'url'           => (string) tracking URL ('' when not available),
 *     'dispatch_date' => (string) Y-m-d ('' when not set),
 *   )
 *
 * Premium adds optional keys through the filter ('custom_text', 'items', …), so
 * the shipment stays a single, extensible container.
 */
class Shipments {

	/**
	 * The product names carried by a shipment, comma separated.
	 *
	 * Shared so the emails and their templates all describe a parcel's contents
	 * the same way. An empty shipment list means "the whole order", which has no
	 * specific products to name, so the result is an empty string.
	 *
	 * @param \WC_Order $order    Order.
	 * @param array     $item_ids Order item ids.
	 * @return string
	 */
	public static function item_names( $order, $item_ids ) {
		if ( ! $order instanceof \WC_Order || empty( $item_ids ) ) {
			return '';
		}

		$names = array();

		foreach ( (array) $item_ids as $item_id ) {
			$item = $order->get_item( $item_id );

			if ( $item ) {
				$names[] = $item->get_name();
			}
		}

		return implode( ', ', $names );
	}

	/**
	 * Get the shipments of an order.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return array List of shipments (possibly empty).
	 */
	public function get_for_order( $order ) {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order );

		if ( ! $order instanceof \WC_Order ) {
			return array();
		}

		$shipments     = array();
		$order_service = new Order();
		$number        = $order_service->get_tracking_number( $order );
		$carrier       = $order_service->get_carrier( $order );

		if ( '' !== $number || '' !== $carrier ) {
			$link = new TrackingLink();

			$shipments[] = array(
				'carrier'       => $carrier,
				'carrier_name'  => $link->get_carrier_name( $carrier ),
				'number'        => $number,
				'url'           => $link->get_url( $carrier, $number, $order ),
				'dispatch_date' => $order_service->get_dispatch_date( $order ),
			);
		}

		/**
		 * Filter the shipments of an order.
		 *
		 * Premium uses this to append the additional shipments stored on the
		 * order.
		 *
		 * @param array     $shipments List of shipments.
		 * @param \WC_Order $order     The order.
		 */
		$shipments = apply_filters( 'vanstr_order_shipments', $shipments, $order );

		return is_array( $shipments ) ? $shipments : array();
	}
}

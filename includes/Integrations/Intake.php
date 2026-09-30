<?php
/**
 * The single way in for trackings that come from other systems.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

use Vanquish\ShippingTracking\Com\Order;
use Vanquish\ShippingTracking\Com\Shipments;
use Vanquish\ShippingTracking\Com\TrackingLink;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Adds, lists and removes the trackings that arrive from outside: the REST API
 * compatible with the official WooCommerce Shipment Tracking extension,
 * ShipStation, and the orders that extension left behind.
 *
 * All of them go through here so they share the same rules:
 *
 *  - the carrier is resolved by CarrierResolver;
 *  - a number the order already has is not added again (ShipStation, for one,
 *    re-sends a shipment it is not sure was received);
 *  - the first tracking fills the order's own shipment;
 *  - any further one becomes an additional shipment in the premium version
 *    (through the `vanstr_intake_extra_shipment` filter). The free version has
 *    one shipment per order, so there it is HELD: kept on the order, recorded in
 *    a note, and reported to the merchant (see HeldTrackings) — never dropped
 *    and never shown to the customer.
 *
 * A tracking is identified by a hash of the order and the number, the same for
 * every shipment kind, so the id a caller got back when creating a tracking
 * still finds it later, whatever the order's shipments look like by then.
 */
class Intake {

	/**
	 * Order meta: the trackings the free version received but cannot show.
	 */
	const META_HELD = '_vanstr_held_trackings';

	/**
	 * Source of the trackings imported from the official extension's orders.
	 */
	const SOURCE_OFFICIAL = 'official';

	/**
	 * The id of a tracking.
	 *
	 * 32 hex characters, the shape the official extension's API uses, so the
	 * routes that take an id accept ours unchanged.
	 *
	 * @param int    $order_id Order id.
	 * @param string $number   Tracking number.
	 * @return string
	 */
	public static function tracking_id( $order_id, $number ) {
		return md5( (int) $order_id . '|' . self::normalize_number( $number ) );
	}

	/**
	 * A tracking number as compared: no spaces, upper case.
	 *
	 * @param string $number Tracking number.
	 * @return string
	 */
	public static function normalize_number( $number ) {
		return strtoupper( preg_replace( '/\s+/', '', (string) $number ) );
	}

	/**
	 * Add a tracking to an order.
	 *
	 * @param \WC_Order $order  Order.
	 * @param array     $input  array(
	 *                            'number'  => tracking number (required),
	 *                            'carrier' => carrier name or slug,
	 *                            'link'    => tracking link sent with it,
	 *                            'date'    => dispatch date: a date string, a
	 *                                         timestamp, or empty for today,
	 *                          ).
	 * @param string    $source Where it came from ('rest', 'shipstation', 'official').
	 * @return array array( 'status' => 'main'|'additional'|'held'|'duplicate'|'invalid',
	 *                      'item'   => the tracking as listed by items(), when there is one ).
	 */
	public function add( \WC_Order $order, array $input, $source ) {
		$number = sanitize_text_field( isset( $input['number'] ) ? (string) $input['number'] : '' );

		if ( '' === $number ) {
			return array(
				'status' => 'invalid',
				'item'   => null,
			);
		}

		$existing = $this->find( $order, self::tracking_id( $order->get_id(), $number ) );

		if ( null !== $existing ) {
			return array(
				'status' => 'duplicate',
				'item'   => $existing,
			);
		}

		$carrier = ( new CarrierResolver() )->resolve(
			isset( $input['carrier'] ) ? $input['carrier'] : '',
			isset( $input['link'] ) ? $input['link'] : '',
			$number
		);

		$shipment = array(
			'carrier'       => $carrier,
			'number'        => $number,
			'dispatch_date' => self::date( isset( $input['date'] ) ? $input['date'] : '' ),
		);

		$order_service = new Order();

		// A tracking brought over from the official extension already existed:
		// its import is noted once, as a whole (OfficialImport), not as a new
		// shipment booked at the time of the import.
		$imported = self::SOURCE_OFFICIAL === $source;

		if ( '' === $order_service->get_tracking_number( $order ) ) {
			$order_service->set_tracking( $order, $number, $carrier, $shipment['dispatch_date'], ! $imported );
			$status = 'main';
		} else {
			/**
			 * Store a tracking beyond the order's first one.
			 *
			 * Premium appends it to the additional shipments and returns true.
			 * Nothing handles it in the free version, where it is held.
			 *
			 * @param bool      $handled  Whether the tracking was stored.
			 * @param \WC_Order $order    The order.
			 * @param array     $shipment carrier, number, dispatch_date.
			 * @param string    $source   Where it came from.
			 */
			$handled = (bool) apply_filters( 'vanstr_intake_extra_shipment', false, $order, $shipment, $source );

			if ( $handled ) {
				$status = 'additional';
			} else {
				$this->hold( $order, $shipment, $source );
				$status = 'held';
			}
		}

		/**
		 * A tracking arrived from another system and was stored.
		 *
		 * @param \WC_Order $order    The order.
		 * @param array     $shipment carrier, number, dispatch_date.
		 * @param string    $status   'main', 'additional' or 'held'.
		 * @param string    $source   Where it came from.
		 */
		do_action( 'vanstr_intake_added', $order, $shipment, $status, $source );

		return array(
			'status' => $status,
			'item'   => $this->find( $order, self::tracking_id( $order->get_id(), $number ) ),
		);
	}

	/**
	 * Every tracking of an order, in the shape the API lists them.
	 *
	 * The shipments the customer sees come first, then the held ones: they are
	 * part of what the order received, and a caller that did not find them
	 * would only send them again.
	 *
	 * @param \WC_Order $order Order.
	 * @return array List of array( 'tracking_id', 'carrier', 'carrier_name',
	 *               'number', 'url', 'dispatch_date', 'held' ).
	 */
	public function items( \WC_Order $order ) {
		$items = array();

		foreach ( ( new Shipments() )->get_for_order( $order ) as $shipment ) {
			$number = isset( $shipment['number'] ) ? (string) $shipment['number'] : '';

			if ( '' === $number ) {
				continue;
			}

			$items[] = array(
				'tracking_id'   => self::tracking_id( $order->get_id(), $number ),
				'carrier'       => isset( $shipment['carrier'] ) ? (string) $shipment['carrier'] : '',
				'carrier_name'  => isset( $shipment['carrier_name'] ) ? (string) $shipment['carrier_name'] : '',
				'number'        => $number,
				'url'           => isset( $shipment['url'] ) ? (string) $shipment['url'] : '',
				'dispatch_date' => isset( $shipment['dispatch_date'] ) ? (string) $shipment['dispatch_date'] : '',
				'held'          => false,
			);
		}

		$link = new TrackingLink();

		foreach ( $this->held( $order ) as $held ) {
			$items[] = array(
				'tracking_id'   => self::tracking_id( $order->get_id(), $held['number'] ),
				'carrier'       => $held['carrier'],
				'carrier_name'  => $link->get_carrier_name( $held['carrier'] ),
				'number'        => $held['number'],
				'url'           => $link->get_url( $held['carrier'], $held['number'], $order ),
				'dispatch_date' => $held['dispatch_date'],
				'held'          => true,
			);
		}

		return $items;
	}

	/**
	 * One tracking of an order, or null.
	 *
	 * @param \WC_Order $order       Order.
	 * @param string    $tracking_id Tracking id.
	 * @return array|null
	 */
	public function find( \WC_Order $order, $tracking_id ) {
		foreach ( $this->items( $order ) as $item ) {
			if ( $item['tracking_id'] === (string) $tracking_id ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Remove a tracking from an order.
	 *
	 * @param \WC_Order $order       Order.
	 * @param string    $tracking_id Tracking id.
	 * @return bool Whether a tracking was removed.
	 */
	public function remove( \WC_Order $order, $tracking_id ) {
		$tracking_id   = (string) $tracking_id;
		$order_service = new Order();
		$main          = $order_service->get_tracking_number( $order );

		if ( '' !== $main && self::tracking_id( $order->get_id(), $main ) === $tracking_id ) {
			// Carrier and date go with it: a date left behind would belong to no
			// parcel, and the carrier would preselect itself on the next one.
			$order_service->set_tracking( $order, '', '', '' );
			return true;
		}

		$held = $this->held( $order );

		foreach ( $held as $index => $entry ) {
			if ( self::tracking_id( $order->get_id(), $entry['number'] ) === $tracking_id ) {
				unset( $held[ $index ] );
				$order->update_meta_data( self::META_HELD, array_values( $held ) );
				$order->save();
				return true;
			}
		}

		/**
		 * Remove a tracking that is neither the order's own shipment nor held.
		 *
		 * Premium removes the additional shipment with this id and returns true.
		 *
		 * @param bool      $removed     Whether a tracking was removed.
		 * @param \WC_Order $order       The order.
		 * @param string    $tracking_id Tracking id.
		 */
		return (bool) apply_filters( 'vanstr_intake_remove', false, $order, $tracking_id );
	}

	/**
	 * The trackings held on an order (free version).
	 *
	 * @param \WC_Order $order Order.
	 * @return array List of array( 'carrier', 'number', 'dispatch_date', 'source', 'received' ).
	 */
	public function held( \WC_Order $order ) {
		$stored = $order->get_meta( self::META_HELD, true );
		$held   = array();

		foreach ( is_array( $stored ) ? $stored : array() as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['number'] ) ) {
				continue;
			}

			$held[] = array(
				'carrier'       => isset( $entry['carrier'] ) ? (string) $entry['carrier'] : '',
				'number'        => (string) $entry['number'],
				'dispatch_date' => isset( $entry['dispatch_date'] ) ? (string) $entry['dispatch_date'] : '',
				'source'        => isset( $entry['source'] ) ? (string) $entry['source'] : '',
				'received'      => isset( $entry['received'] ) ? (int) $entry['received'] : 0,
			);
		}

		return $held;
	}

	/**
	 * Keep a tracking the free version cannot show, and say so.
	 *
	 * @param \WC_Order $order    Order.
	 * @param array     $shipment carrier, number, dispatch_date.
	 * @param string    $source   Where it came from.
	 * @return void
	 */
	private function hold( \WC_Order $order, array $shipment, $source ) {
		$held   = $this->held( $order );
		$held[] = array(
			'carrier'       => $shipment['carrier'],
			'number'        => $shipment['number'],
			'dispatch_date' => $shipment['dispatch_date'],
			'source'        => (string) $source,
			'received'      => time(),
		);

		$order->update_meta_data( self::META_HELD, $held );
		$order->save();

		if ( self::SOURCE_OFFICIAL !== $source && method_exists( $order, 'add_order_note' ) ) {
			$name  = ( new TrackingLink() )->get_carrier_name( $shipment['carrier'] );
			$label = '' !== $name ? sprintf( '%1$s (%2$s)', $shipment['number'], $name ) : $shipment['number'];

			$order->add_order_note(
				sprintf(
					/* translators: %s: tracking number, followed by the carrier name in brackets. */
					__( 'Another tracking arrived for this order: %s. The free version of Shipping Tracking shows one tracking per order, so your customer does not see this one. It is kept here, and the premium version shows every parcel with its own link.', 'vanquish-shipping-tracking-for-woocommerce' ),
					$label
				)
			);
		}

		/**
		 * A tracking was held (free version).
		 *
		 * @param \WC_Order $order    The order.
		 * @param array     $shipment carrier, number, dispatch_date.
		 * @param string    $source   Where it came from.
		 */
		do_action( 'vanstr_intake_held', $order, $shipment, (string) $source );
	}

	/**
	 * A dispatch date as sent by another system, as Y-m-d.
	 *
	 * Read the way the official extension reads it — PHP's strtotime(), so
	 * 07/09/2026 is 9 July — because the services writing to its API are built
	 * for that reading, and interpreting their dates any other way would get
	 * wrong exactly the ones that work with the extension. A timestamp is
	 * accepted too (ShipStation sends one). Anything unreadable, or nothing,
	 * means today: the parcel is being reported as shipped.
	 *
	 * @param string|int $value Date.
	 * @return string
	 */
	public static function date( $value ) {
		// 0 is how the official extension stores "no date"; it means now to it.
		if ( is_int( $value ) && $value > 0 || ( is_string( $value ) && preg_match( '/^\d{9,}$/', trim( $value ) ) ) ) {
			return wp_date( 'Y-m-d', (int) $value );
		}

		if ( is_int( $value ) || '0' === trim( (string) $value ) ) {
			return current_time( 'Y-m-d' );
		}

		$value = trim( (string) $value );

		if ( '' !== $value ) {
			$timestamp = strtotime( $value );

			if ( false !== $timestamp ) {
				return gmdate( 'Y-m-d', $timestamp );
			}
		}

		return current_time( 'Y-m-d' );
	}
}

<?php
/**
 * Order-level tracking data access.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Reads and writes the tracking number and carrier stored on a WooCommerce
 * order. HPOS-safe (uses the order CRUD API, never post meta directly).
 *
 * Legacy migration: when an order is read for the first time and it still holds
 * the old CodeCanyon meta but not the new one, the data is copied to the new
 * keys and the old ones are removed (lazy, per-order, no bulk pass).
 */
class Order {

	/**
	 * New meta keys.
	 */
	const META_TRACKING_NUMBER = '_vanstr_tracking_number';
	const META_CARRIER         = '_vanstr_carrier';
	const META_DISPATCH_DATE   = '_vanstr_dispatch_date';

	/**
	 * Legacy meta keys (from the CodeCanyon plugin).
	 */
	const LEGACY_TRACKING_NUMBER = '_wcst_order_trackno';
	const LEGACY_CARRIER         = '_wcst_order_trackurl';
	const LEGACY_CARRIER_NAME    = '_wcst_order_trackname';
	const LEGACY_DISPATCH_DATE   = '_wcst_order_dispatch_date';

	/**
	 * Get the tracking number stored on an order.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return string
	 */
	public function get_tracking_number( $order ) {
		$order = $this->resolve( $order );
		if ( ! $order ) {
			return '';
		}

		$this->maybe_migrate( $order );

		return (string) $order->get_meta( self::META_TRACKING_NUMBER, true );
	}

	/**
	 * Get the carrier (slug or custom-company id) stored on an order.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return string
	 */
	public function get_carrier( $order ) {
		$order = $this->resolve( $order );
		if ( ! $order ) {
			return '';
		}

		$this->maybe_migrate( $order );

		return (string) $order->get_meta( self::META_CARRIER, true );
	}

	/**
	 * Whether an order has a tracking number.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return bool
	 */
	public function has_tracking( $order ) {
		return '' !== $this->get_tracking_number( $order );
	}

	/**
	 * The dispatch date of the order (Y-m-d, '' when not set).
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return string
	 */
	public function get_dispatch_date( $order ) {
		$order = $this->resolve( $order );
		if ( ! $order ) {
			return '';
		}

		$this->maybe_migrate( $order );

		return (string) $order->get_meta( self::META_DISPATCH_DATE, true );
	}

	/**
	 * Store the tracking number, carrier and (optionally) the dispatch date.
	 *
	 * @param int|\WC_Order $order           Order id or object.
	 * @param string        $tracking_number Tracking number.
	 * @param string        $carrier         Carrier slug or custom-company id.
	 * @param string|null   $dispatch_date   Dispatch date (Y-m-d); null leaves it untouched.
	 * @return void
	 */
	public function set_tracking( $order, $tracking_number, $carrier, $dispatch_date = null ) {
		$order = $this->resolve( $order );
		if ( ! $order ) {
			return;
		}

		$order->update_meta_data( self::META_TRACKING_NUMBER, sanitize_text_field( $tracking_number ) );
		$order->update_meta_data( self::META_CARRIER, sanitize_text_field( $carrier ) );

		if ( null !== $dispatch_date ) {
			$order->update_meta_data( self::META_DISPATCH_DATE, sanitize_text_field( $dispatch_date ) );
		}

		$order->save();
	}

	/**
	 * Read a legacy meta value, checking the order meta (HPOS or classic) first
	 * and falling back to raw post meta.
	 *
	 * On an HPOS site the old data may still live in wp_postmeta (e.g. it was
	 * written before the order was migrated to the custom tables), where
	 * $order->get_meta() cannot see it.
	 *
	 * @param \WC_Order $order Order object.
	 * @param string    $key   Meta key.
	 * @return string
	 */
	private function read_legacy_meta( \WC_Order $order, $key ) {
		$value = $order->get_meta( $key, true );
		if ( '' !== (string) $value ) {
			return (string) $value;
		}

		return (string) get_post_meta( $order->get_id(), $key, true );
	}

	/**
	 * Normalize an order id or object into a WC_Order.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return \WC_Order|null
	 */
	private function resolve( $order ) {
		if ( $order instanceof \WC_Order ) {
			return $order;
		}

		$resolved = wc_get_order( $order );

		return $resolved instanceof \WC_Order ? $resolved : null;
	}

	/**
	 * Lazily migrate the legacy per-order tracking meta to the new keys.
	 *
	 * @param \WC_Order $order Order object.
	 * @return void
	 */
	private function maybe_migrate( \WC_Order $order ) {
		// The migration is driven by the presence of the LEGACY keys, not by the
		// absence of the new ones. This way it also self-heals an order left in a
		// half-migrated state by an earlier build (new key set, legacy keys still
		// present) and always cleans up the legacy data.
		$legacy_number   = $this->read_legacy_meta( $order, self::LEGACY_TRACKING_NUMBER );
		$legacy_carrier  = $this->read_legacy_meta( $order, self::LEGACY_CARRIER );
		$legacy_dispatch = $this->read_legacy_meta( $order, self::LEGACY_DISPATCH_DATE );

		if ( '' === $legacy_number && '' === $legacy_carrier && '' === $legacy_dispatch ) {
			return; // No legacy data on this order.
		}

		// Copy each legacy value into its new key only when present, so we never
		// wipe data already stored on the new schema with an empty legacy field.
		if ( '' !== $legacy_number ) {
			$order->update_meta_data( self::META_TRACKING_NUMBER, $legacy_number );
		}

		if ( '' !== $legacy_carrier ) {
			$legacy_name = $this->read_legacy_meta( $order, self::LEGACY_CARRIER_NAME );
			$new_carrier = ( new LegacyCarrierMap() )->to_new_carrier( $legacy_carrier, $legacy_name );
			$order->update_meta_data( self::META_CARRIER, $new_carrier );
		}

		if ( '' !== $legacy_dispatch ) {
			$order->update_meta_data( self::META_DISPATCH_DATE, $legacy_dispatch );
		}

		// Remove the legacy keys so the migration runs only once per order.
		//
		// Only the keys the free version owns are removed: the premium ones
		// (_wcst_custom_text, _wcst_associated_product, _wcst_additional_companies)
		// are left alone so the premium migration can still find them.
		$legacy_keys = array(
			self::LEGACY_TRACKING_NUMBER,
			self::LEGACY_CARRIER,
			self::LEGACY_CARRIER_NAME,
			self::LEGACY_DISPATCH_DATE,
		);

		foreach ( $legacy_keys as $key ) {
			$order->delete_meta_data( $key );
		}

		$order->save();

		// Remove any stray post-meta copies (e.g. legacy data written before an
		// HPOS migration, which $order->delete_meta_data would not touch).
		$order_id = $order->get_id();
		foreach ( $legacy_keys as $key ) {
			delete_post_meta( $order_id, $key );
		}
	}
}

<?php
/**
 * Order queries by meta that work on both order storages.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Lets wc_get_orders() filter by meta whether the shop uses HPOS or not.
 *
 * With HPOS, wc_get_orders() honours `meta_query`. With the classic storage
 * (orders as posts) it DROPS it without a word — WC_Data_Store_WP skips the key
 * while building the query — and the call returns every order. Nothing fails:
 * "only the orders without tracking" simply lists them all. The shops still on
 * the classic storage are the older ones, which is exactly who migrates here
 * from the CodeCanyon plugin, and a staging site on HPOS never shows it.
 *
 * The classic store does offer a supported way in: a filter on the query it is
 * about to run, which receives the arguments it did not recognise. So the meta
 * query always travels under a key of ours, which boot() adds to the classic
 * query, and also as `meta_query` when HPOS is on. Each storage reads the one
 * it understands and ignores the other. 1.5.5: `meta_query` is no longer passed
 * to the classic storage, which logs a "not supported" notice for it.
 */
class OrderQuery {

	/**
	 * The argument the classic storage finds the meta query under.
	 */
	const ARG = 'vanstr_meta_query';

	/**
	 * Hook into the classic order query.
	 *
	 * @return void
	 */
	public static function boot() {
		add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', array( __CLASS__, 'apply_to_classic' ), 10, 2 );
	}

	/**
	 * Add a meta query to wc_get_orders() arguments.
	 *
	 * @param array $args       Arguments for wc_get_orders().
	 * @param array $meta_query A WP_Meta_Query style array.
	 * @return array
	 */
	public static function with_meta( array $args, array $meta_query ) {
		if ( self::uses_hpos() ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the callers bound it by status, date and limit.
		}
		$args[ self::ARG ] = $meta_query;

		return $args;
	}

	/**
	 * Whether orders live in the HPOS tables.
	 *
	 * A WooCommerce without OrderUtil predates HPOS: the classic storage.
	 *
	 * @return bool
	 */
	private static function uses_hpos() {
		return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * Put our meta query into the WP_Query the classic storage builds.
	 *
	 * @param array $query      WP_Query arguments.
	 * @param array $query_vars The arguments wc_get_orders() was called with.
	 * @return array
	 */
	public static function apply_to_classic( $query, $query_vars ) {
		if ( ! is_array( $query ) || empty( $query_vars[ self::ARG ] ) || ! is_array( $query_vars[ self::ARG ] ) ) {
			return $query;
		}

		if ( ! isset( $query['meta_query'] ) || ! is_array( $query['meta_query'] ) ) {
			$query['meta_query'] = array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		// Nested as one clause, so its own OR / AND cannot mix with the clauses
		// WooCommerce may already have put there.
		$query['meta_query'][] = $query_vars[ self::ARG ];

		return $query;
	}
}

<?php
/**
 * One-way migration from the legacy CodeCanyon plugin.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Reads the settings and order data left behind by the legacy "WooCommerce
 * Shipping Tracking" (CodeCanyon) plugin and moves them to the new schema, then
 * removes the old data. Runs on demand — no heavy bulk pass.
 *
 * Two levels:
 *  1. Global settings: on the first admin load, if legacy option keys are found
 *     (wcst_general_options, wcst_options, wcst_delivery_estimations, ...), map
 *     them to the new vanstr_* options, delete the old ones, set a "migrated"
 *     flag so the check does not run again.
 *  2. Per-order tracking data: migrated lazily by Com\Order — when an order is
 *     read, if the new meta is missing but the legacy meta exists, copy it over
 *     and delete the legacy meta.
 */
class Migration {

	/**
	 * Flag option that marks the global settings migration as done.
	 */
	const DONE_FLAG = 'vanstr_migrated_from_legacy';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// TODO (core-free): hook the global settings migration (admin_init) and
		// expose a static helper for Com\Order to migrate per-order meta lazily.
	}
}

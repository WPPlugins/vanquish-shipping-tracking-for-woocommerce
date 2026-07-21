<?php
/**
 * Shared admin assets.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Admin assets shared by several screens.
 */
class AdminAssets {

	/**
	 * Load the searchable-select assets that WooCommerce already ships, so we
	 * never bundle our own copy of select2.
	 *
	 * The CSS is the trap: current WooCommerce versions ship the select2 styles
	 * INSIDE `woocommerce_admin_styles` and no longer register a standalone
	 * `select2` style handle. Enqueuing only `select2` therefore loads nothing,
	 * and the dropdown ends up with no styling at all: it renders transparent,
	 * its options bleed into the page, and it swallows the clicks. Both handles
	 * are enqueued here so it works across WooCommerce versions.
	 *
	 * Must run late enough (e.g. admin_enqueue_scripts priority 100) for
	 * WooCommerce to have registered them.
	 *
	 * @return void
	 */
	public static function enqueue_enhanced_select() {
		if ( wp_script_is( 'selectWoo', 'registered' ) ) {
			wp_enqueue_script( 'selectWoo' );
		} elseif ( wp_script_is( 'select2', 'registered' ) ) {
			wp_enqueue_script( 'select2' );
		}

		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}

		if ( wp_style_is( 'select2', 'registered' ) ) {
			wp_enqueue_style( 'select2' );
		}
	}
}

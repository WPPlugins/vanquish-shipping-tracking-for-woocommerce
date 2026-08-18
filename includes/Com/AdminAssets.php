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

	/**
	 * Load the date picker used by DateField.
	 *
	 * jQuery UI's datepicker ships with WordPress, so this adds no dependency.
	 * What it does need is a theme, and WordPress enqueues none in the admin:
	 * WooCommerce registers `jquery-ui-style` for its own date fields, so that is
	 * what gets used when it is there. An unstyled picker is a bare pile of
	 * links, which reads as broken rather than as plain.
	 *
	 * @return void
	 */
	public static function enqueue_datepicker() {
		wp_enqueue_script( 'jquery-ui-datepicker' );

		wp_enqueue_script(
			'vanstr-datepicker',
			VANSTR_URL . 'assets/js/datepicker.js',
			array( 'jquery', 'jquery-ui-datepicker' ),
			VANSTR_VERSION,
			true
		);

		wp_localize_script(
			'vanstr-datepicker',
			'vanstrDatepicker',
			array(
				'format'   => DateField::js_format( get_option( 'date_format' ) ),
				'firstDay' => (int) get_option( 'start_of_week', 1 ),
			)
		);

		if ( wp_style_is( 'jquery-ui-style', 'registered' ) ) {
			wp_enqueue_style( 'jquery-ui-style' );
		}

		// The calendar pops over admin chrome that creates its own stacking
		// contexts; without this it can end up behind the metabox it belongs to.
		wp_register_style( 'vanstr-datepicker', false, array(), VANSTR_VERSION );
		wp_enqueue_style( 'vanstr-datepicker' );
		wp_add_inline_style( 'vanstr-datepicker', '#ui-datepicker-div{z-index:9999}' );
	}
}

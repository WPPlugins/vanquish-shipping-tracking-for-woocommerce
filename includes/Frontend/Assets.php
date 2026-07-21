<?php
/**
 * Frontend assets.
 *
 * @package Vanquish\ShippingTracking\Frontend
 */

namespace Vanquish\ShippingTracking\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the frontend stylesheet and enqueues it only where the plugin
 * actually renders something (order pages, My Account, or a page using the
 * tracking form shortcode).
 */
class Assets {

	/**
	 * Style handle.
	 */
	const HANDLE = 'vanstr-frontend';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ) );
	}

	/**
	 * Register the stylesheet, and enqueue it on the pages we know about.
	 *
	 * The shortcode also enqueues this handle on render, which covers widgets,
	 * blocks and page builders where the post content cannot be inspected.
	 *
	 * @return void
	 */
	public function register() {
		wp_register_style(
			self::HANDLE,
			VANSTR_URL . 'assets/css/vanstr-frontend.css',
			array(),
			VANSTR_VERSION
		);

		if ( $this->is_plugin_page() ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Whether the current page is one where the plugin renders tracking info.
	 *
	 * @return bool
	 */
	private function is_plugin_page() {
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return true;
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return true;
		}

		$post = get_post();
		if ( $post instanceof \WP_Post && has_shortcode( (string) $post->post_content, 'vanstr_tracking_form' ) ) {
			return true;
		}

		return false;
	}
}

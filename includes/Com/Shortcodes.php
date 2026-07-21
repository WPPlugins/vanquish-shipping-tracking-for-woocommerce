<?php
/**
 * Shortcodes.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the customer tracking form shortcode.
 *
 * [vanstr_tracking_form] asks for an order number and the billing email of that
 * order (the same pair WooCommerce's own order tracking form uses), so guest
 * customers can reach their tracking without an account. On success it shows the
 * shipments of the order, reusing the configurable message.
 */
class Shortcodes {

	/**
	 * Nonce action / field name.
	 */
	const NONCE_ACTION = 'vanstr_track_order';
	const NONCE_NAME   = 'vanstr_track_nonce';

	/**
	 * Rate limiting: failed attempts allowed per window, per IP.
	 */
	const MAX_ATTEMPTS = 10;
	const WINDOW       = 600;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'vanstr_tracking_form', array( $this, 'render_tracking_form' ) );
	}

	/**
	 * Render the tracking form (and its result).
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_tracking_form( $atts = array() ) {
		$atts = shortcode_atts(
			array( 'title' => '' ),
			is_array( $atts ) ? $atts : array(),
			'vanstr_tracking_form'
		);

		// Covers widgets / blocks / page builders, where the post content cannot
		// be inspected by Frontend\Assets.
		wp_enqueue_style( \Vanquish\ShippingTracking\Frontend\Assets::HANDLE );

		$result = array(
			'error'     => '',
			'shipments' => array(),
			'order'     => null,
		);

		if ( $this->is_submission() ) {
			$result = $this->handle_submission();
		}

		return Template::get(
			'shortcode/tracking-form.php',
			array(
				'title'     => $atts['title'],
				'error'     => $result['error'],
				'shipments' => $result['shipments'],
				'order'     => $result['order'],
			)
		);
	}

	/**
	 * Whether the form was submitted.
	 *
	 * @return bool
	 */
	private function is_submission() {
		// Presence check only; the nonce value is verified in handle_submission().
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle_submission().
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[ self::NONCE_NAME ] );
	}

	/**
	 * Validate the submission and look up the order.
	 *
	 * @return array {error, shipments, order}
	 */
	private function handle_submission() {
		$empty = array(
			'error'     => '',
			'shipments' => array(),
			'order'     => null,
		);

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			$empty['error'] = __( 'Security check failed. Please reload the page and try again.', 'vanquish-shipping-tracking-for-woocommerce' );
			return $empty;
		}

		if ( $this->is_rate_limited() ) {
			$empty['error'] = __( 'Too many attempts. Please try again later.', 'vanquish-shipping-tracking-for-woocommerce' );
			return $empty;
		}

		// Deliberately generic: never reveal whether an order exists.
		$not_found        = $empty;
		$not_found['error'] = __( 'We could not find that order. Please check the order number and the billing email address.', 'vanquish-shipping-tracking-for-woocommerce' );

		$raw_order = isset( $_POST['vanstr_order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['vanstr_order_id'] ) ) : '';
		$email     = isset( $_POST['vanstr_billing_email'] ) ? sanitize_email( wp_unslash( $_POST['vanstr_billing_email'] ) ) : '';

		if ( '' === $raw_order || ! is_email( $email ) ) {
			$this->record_failed_attempt();
			return $not_found;
		}

		$order_id = function_exists( 'wc_sanitize_order_id' ) ? wc_sanitize_order_id( $raw_order ) : absint( $raw_order );
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof \WC_Order ||
			0 !== strcasecmp( trim( (string) $order->get_billing_email() ), $email ) ) {
			$this->record_failed_attempt();
			return $not_found;
		}

		$shipments = ( new Shipments() )->get_for_order( $order );

		if ( empty( $shipments ) ) {
			$empty['order'] = $order;
			$empty['error'] = __( 'No tracking information is available for this order yet.', 'vanquish-shipping-tracking-for-woocommerce' );
			return $empty;
		}

		$messages = new Messages();
		$template = $messages->get_order_message();

		foreach ( $shipments as $index => $shipment ) {
			$shipments[ $index ]['message'] = $messages->render_html( $template, $order, $shipment );
		}

		return array(
			'error'     => '',
			'shipments' => $shipments,
			'order'     => $order,
		);
	}

	/**
	 * Transient key for the current visitor.
	 *
	 * @return string
	 */
	private function rate_limit_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';

		return 'vanstr_track_attempts_' . md5( $ip );
	}

	/**
	 * Whether the visitor exhausted the allowed attempts.
	 *
	 * @return bool
	 */
	private function is_rate_limited() {
		return (int) get_transient( $this->rate_limit_key() ) >= self::MAX_ATTEMPTS;
	}

	/**
	 * Count a failed lookup, to discourage order enumeration.
	 *
	 * @return void
	 */
	private function record_failed_attempt() {
		$key = $this->rate_limit_key();

		set_transient( $key, ( (int) get_transient( $key ) ) + 1, self::WINDOW );
	}
}

<?php
/**
 * Configurable tracking messages and placeholder rendering.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Stores the admin-defined message templates (order page + email) and renders
 * them for a given order by replacing the supported placeholders.
 */
class Messages {

	/**
	 * Option key that stores the messages.
	 */
	const OPTION_KEY = 'vanstr_messages';

	/**
	 * Get the order page message template (falls back to the default).
	 *
	 * @return string
	 */
	public function get_order_message() {
		$value = $this->raw( 'order_message' );

		return '' !== $value ? $value : $this->default_order_message();
	}

	/**
	 * Get the email message template (falls back to the default).
	 *
	 * @return string
	 */
	public function get_email_message() {
		$value = $this->raw( 'email_message' );

		return '' !== $value ? $value : $this->default_email_message();
	}

	/**
	 * Persist both message templates.
	 *
	 * @param string $order_message Order page message.
	 * @param string $email_message Email message.
	 * @return void
	 */
	public function save( $order_message, $email_message ) {
		$opts = get_option( self::OPTION_KEY, array() );
		$opts = is_array( $opts ) ? $opts : array();

		// The form carries every language at once, so each message is stored as a
		// per-language array (multilingual) or a plain string (single language).
		$opts['order_message'] = Locale::sanitize_field( $order_message, 'wp_kses_post' );
		$opts['email_message'] = Locale::sanitize_field( $email_message, 'wp_kses_post' );

		update_option( self::OPTION_KEY, $opts );
	}

	/**
	 * The raw stored value of a message key (per-language array or string), for the
	 * admin editor.
	 *
	 * @param string $key Message key.
	 * @return mixed
	 */
	public function raw_message( $key ) {
		return $this->stored( $key );
	}

	/**
	 * Render a message template as HTML, ready to be echoed (through
	 * wp_kses_post) on the order page or in an HTML email.
	 *
	 * wpautop() is applied because the WordPress editor stores line breaks as
	 * plain newlines (it strips <p>/<br> on save), exactly like post content.
	 *
	 * @param string    $template Message template.
	 * @param \WC_Order $order    Order object.
	 * @return string
	 */
	public function render_html( $template, \WC_Order $order, array $shipment = array() ) {
		return wpautop( $this->render( $template, $order, $shipment ) );
	}

	/**
	 * Render a message template as plain text (for plain-text emails), keeping
	 * the line breaks that the HTML version would produce.
	 *
	 * @param string    $template Message template.
	 * @param \WC_Order $order    Order object.
	 * @return string
	 */
	public function render_plain( $template, \WC_Order $order, array $shipment = array() ) {
		$rendered = $this->render( $template, $order, $shipment );

		// Turn explicit HTML breaks into newlines before dropping the tags, so
		// messages authored in HTML keep their layout. A <br> produced by nl2br()
		// is followed by the original newline, which is swallowed here so the line
		// break is not doubled.
		$rendered = preg_replace( '#<br\s*/?>\r?\n?#i', "\n", $rendered );
		$rendered = preg_replace( '#</p\s*>#i', "\n\n", $rendered );

		// Tags are stripped, then the entities produced by the HTML-oriented
		// placeholder escaping are decoded back to plain characters.
		$rendered = wp_strip_all_tags( $rendered );

		return trim( html_entity_decode( $rendered, ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Render a message template for one shipment of an order, replacing the
	 * placeholders.
	 *
	 * Returns the raw substituted string (line breaks kept as authored). Use
	 * render_html() or render_plain() for output.
	 *
	 * @param string    $template Message template.
	 * @param \WC_Order $order    Order object.
	 * @param array     $shipment Shipment (see Com\Shipments). Defaults to the
	 *                            order's own shipment when omitted.
	 * @return string
	 */
	public function render( $template, \WC_Order $order, array $shipment = array() ) {
		if ( empty( $shipment ) ) {
			$found    = ( new Shipments() )->get_for_order( $order );
			$shipment = $found ? $found[0] : array();
		}

		$dispatch_date = isset( $shipment['dispatch_date'] ) ? (string) $shipment['dispatch_date'] : '';

		$replacements = array(
			'[tracking_number]' => esc_html( isset( $shipment['number'] ) ? $shipment['number'] : '' ),
			'[company_name]'    => esc_html( isset( $shipment['carrier_name'] ) ? $shipment['carrier_name'] : '' ),
			'[url_track]'       => esc_url( isset( $shipment['url'] ) ? $shipment['url'] : '' ),
			'[order_id]'        => esc_html( $order->get_order_number() ),
			'[order_url]'       => esc_url( $order->get_view_order_url() ),
			'[dispatch_date]'   => esc_html( $this->format_date( $dispatch_date ) ),
		);

		/**
		 * Filter the placeholder values of a message.
		 *
		 * Premium uses this to provide its own placeholders ([custom_text],
		 * [associated_products], …) without this free file having to know them.
		 *
		 * @param array     $replacements Tag => already escaped value.
		 * @param \WC_Order $order        The order.
		 * @param array     $shipment     The shipment being rendered.
		 */
		$replacements = apply_filters( 'vanstr_message_replacements', $replacements, $order, $shipment );

		return strtr( $template, $replacements );
	}

	/**
	 * The supported placeholders and their descriptions (for the admin help).
	 *
	 * @return array
	 */
	public function placeholders() {
		$placeholders = array(
			'[tracking_number]' => __( 'The tracking number', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[company_name]'    => __( 'The shipping company name', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[url_track]'       => __( 'The tracking URL', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[order_id]'        => __( 'The order number', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[order_url]'       => __( 'The order details page URL', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[dispatch_date]'   => __( 'The dispatch date set on the order', 'vanquish-shipping-tracking-for-woocommerce' ),
		);

		/**
		 * Filter the placeholders listed in the admin help.
		 *
		 * @param array $placeholders Tag => description.
		 */
		return apply_filters( 'vanstr_message_placeholders', $placeholders );
	}

	/**
	 * Format a stored date (Y-m-d) with the site's date format.
	 *
	 * @param string $date Stored date.
	 * @return string
	 */
	public function format_date( $date ) {
		$date = trim( (string) $date );

		if ( '' === $date ) {
			return '';
		}

		$timestamp = strtotime( $date );

		return $timestamp ? wp_date( get_option( 'date_format' ), $timestamp ) : $date;
	}

	/**
	 * Default order page message.
	 *
	 * @return string
	 */
	public function default_order_message() {
		return __( 'Carrier: [company_name]<br>Tracking number: <a href="[url_track]" target="_blank" rel="noopener noreferrer">[tracking_number]</a>', 'vanquish-shipping-tracking-for-woocommerce' );
	}

	/**
	 * Default email message.
	 *
	 * @return string
	 */
	public function default_email_message() {
		return __( 'Carrier: [company_name]<br>Tracking number: <a href="[url_track]">[tracking_number]</a>', 'vanquish-shipping-tracking-for-woocommerce' );
	}

	/**
	 * Read a stored message value.
	 *
	 * @param string $key Message key.
	 * @return string
	 */
	private function raw( $key ) {
		return Locale::get( $this->stored( $key ), '' );
	}

	/**
	 * The raw stored value for a key (a per-language array or a string).
	 *
	 * @param string $key Message key.
	 * @return mixed
	 */
	private function stored( $key ) {
		$opts = get_option( self::OPTION_KEY, array() );

		return ( is_array( $opts ) && isset( $opts[ $key ] ) ) ? $opts[ $key ] : '';
	}
}

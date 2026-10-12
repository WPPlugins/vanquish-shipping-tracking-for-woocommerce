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
		$rendered = $this->substitute( $template, $order, $shipment, true );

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
		return $this->substitute( $template, $order, $shipment, false );
	}

	/**
	 * Replace the placeholders, for an HTML or a plain-text destination.
	 *
	 * Two placeholders produce markup, and markup does not survive a plain-text
	 * email: render_plain() drops every tag, so the icon would vanish (fine) but
	 * the button would leave its label behind with no link (not fine). Hence the
	 * flag, rather than stripping afterwards.
	 *
	 * @param string   $template Message template.
	 * @param WC_Order $order    Order object.
	 * @param array    $shipment The shipment; the order's own when empty.
	 * @param bool     $plain    True for a plain-text email.
	 * @return string
	 */
	private function substitute( $template, $order, array $shipment, $plain ) {
		if ( empty( $shipment ) ) {
			$found    = ( new Shipments() )->get_for_order( $order );
			$shipment = $found ? $found[0] : array();
		}

		$replacements = $this->replacements( $shipment, $order->get_order_number(), $this->order_url( $order ), $plain );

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
	 * The values of the free placeholders, from plain values rather than an order.
	 *
	 * Shared by the real messages and by the preview on the Messages page, so the
	 * preview cannot drift from what the customer actually receives: same icon,
	 * same button, same escaping.
	 *
	 * @param array  $shipment     The shipment.
	 * @param string $order_number The order number.
	 * @param string $order_url    The page where the customer sees the order.
	 * @param bool   $plain        True for a plain-text email.
	 * @return array Tag => already escaped value.
	 */
	private function replacements( array $shipment, $order_number, $order_url, $plain ) {
		$dispatch_date = isset( $shipment['dispatch_date'] ) ? (string) $shipment['dispatch_date'] : '';
		$track_url     = isset( $shipment['url'] ) ? (string) $shipment['url'] : '';

		return array(
			'[tracking_number]' => esc_html( isset( $shipment['number'] ) ? $shipment['number'] : '' ),
			'[company_name]'    => esc_html( isset( $shipment['carrier_name'] ) ? $shipment['carrier_name'] : '' ),
			'[company_icon]'    => $plain ? '' : $this->icon_html( $shipment ),
			'[url_track]'       => esc_url( $track_url ),
			'[track_button]'    => $this->track_button( $track_url, $plain ),
			'[order_id]'        => esc_html( $order_number ),
			'[order_url]'       => esc_url( $order_url ),
			'[dispatch_date]'   => esc_html( $this->format_date( $dispatch_date ) ),
		);
	}

	/**
	 * Placeholder values for the preview on the Messages page.
	 *
	 * A made-up shipment on one of the merchant's own carriers - the default one
	 * when it is set - so the preview shows a logo and a working tracking link
	 * rather than "Carrier X". No order is involved: the page must work on a shop
	 * with no orders yet.
	 *
	 * @param bool $plain True for a plain-text email.
	 * @param int  $index Which made-up parcel: 0 for the first, 1 for a second
	 *                    one on another carrier (the preview can show two).
	 * @return array Tag => already escaped value.
	 */
	public function sample_replacements( $plain = false, $index = 0 ) {
		$shipment = $this->sample_shipment( (int) $index );

		$order_url = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url( '/' );

		$replacements = $this->replacements( $shipment, '1042', $order_url, $plain );

		/**
		 * Filter the placeholder values shown in the Messages page preview.
		 *
		 * The preview has no order, so the filter that fills the real messages
		 * (vanstr_message_replacements) cannot be used: premium fills its own
		 * placeholders with sample values here.
		 *
		 * @param array $replacements Tag => already escaped value.
		 * @param bool  $plain        True for the plain-text email.
		 * @param int   $index        Which made-up parcel (0 or 1).
		 */
		return apply_filters( 'vanstr_message_sample_replacements', $replacements, $plain, (int) $index );
	}

	/**
	 * The made-up shipment of the preview.
	 *
	 * The carrier is the merchant's default one when set. Otherwise the first of
	 * their enabled carriers that has a logo and a link to the parcel itself -
	 * and DHL when they never picked any, rather than whichever of 1,600
	 * carriers comes first alphabetically.
	 *
	 * The second parcel travels with the next carrier that qualifies, so two
	 * parcels in the preview do not look like a mistake; with only one carrier
	 * to pick from, both use it.
	 *
	 * @param int $index 0 for the first parcel, 1 for the second.
	 * @return array
	 */
	private function sample_shipment( $index = 0 ) {
		$number   = $index > 0 ? 'VQ0987654321' : 'VQ1234567890';
		$carriers = new Carriers();
		$link     = new TrackingLink();
		$default  = Carriers::get_default();

		$candidates = '' !== $default ? array( $default ) : array();

		if ( is_array( get_option( Carriers::ENABLED_OPTION, null ) ) ) {
			$candidates = array_merge( $candidates, array_keys( $carriers->get_enabled() ) );
		}

		$candidates = array_merge( $candidates, array( 'dhl', 'ups' ) );
		$chosen     = '';

		foreach ( $candidates as $slug ) {
			// The merchant's own default wins even without a logo (a custom
			// company never has one), as long as it links somewhere.
			if ( $slug === $default ) {
				if ( '' !== $link->get_url( $slug, $number ) ) {
					$chosen = $slug;
					break;
				}
				continue;
			}

			$carrier = $carriers->get( $slug );

			if ( null !== $carrier && '' !== Carriers::icon_url( $slug ) && Carriers::has_direct_link( $carrier['tracking_url'] ) ) {
				$chosen = $slug;
				break;
			}
		}

		if ( '' === $chosen ) {
			$enabled = array_keys( $carriers->get_enabled() );
			$chosen  = $enabled ? $enabled[0] : '';
		}

		if ( $index > 0 ) {
			foreach ( $candidates as $slug ) {
				$carrier = $slug !== $chosen ? $carriers->get( $slug ) : null;

				if ( null !== $carrier && '' !== Carriers::icon_url( $slug ) && Carriers::has_direct_link( $carrier['tracking_url'] ) ) {
					$chosen = $slug;
					break;
				}
			}
		}

		return array(
			'carrier'       => $chosen,
			'carrier_name'  => $link->get_carrier_name( $chosen ),
			'number'        => $number,
			'url'           => $link->get_url( $chosen, $number ),
			'dispatch_date' => current_time( 'Y-m-d' ),
		);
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
			'[company_icon]'    => __( 'The carrier logo, meant to sit next to [company_name]. Nothing when the carrier has no logo, and nothing in plain-text emails.', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[url_track]'       => __( 'The tracking URL', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[track_button]'    => __( 'A "Track shipment" button to the carrier tracking page, in your email colours. Nothing when the carrier has no tracking link; a plain link in plain-text emails.', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[order_id]'        => __( 'The order number', 'vanquish-shipping-tracking-for-woocommerce' ),
			'[order_url]'       => __( 'The order details page URL. For guest orders, the order confirmation page, which needs no login.', 'vanquish-shipping-tracking-for-woocommerce' ),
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
	 * Until 1.1.0 it read "Carrier: … / Tracking number: …". The logo now says
	 * "carrier" better than the label did. Only merchants who never saved the
	 * Messages page get the new wording; a saved or migrated message is theirs
	 * and stays as it is.
	 *
	 * Not passed through __(): there is no word left in it to translate.
	 *
	 * @return string
	 */
	public function default_order_message() {
		return '[company_icon] [company_name]<br><a href="[url_track]" target="_blank" rel="noopener noreferrer">[tracking_number]</a>';
	}

	/**
	 * Default email message: the same, plus a button to the carrier tracking page.
	 *
	 * The button follows the link directly, with no line break before it: the
	 * button is a table, a block of its own, and a <br> in front of it would
	 * only leave an empty line after wpautop().
	 *
	 * @return string
	 */
	public function default_email_message() {
		return '[company_icon] [company_name]<br><a href="[url_track]">[tracking_number]</a>[track_button]';
	}

	/**
	 * The carrier's logo, or '' when it has none.
	 *
	 * alt="" because it is meant to sit next to [company_name]: many email
	 * clients block images until the reader allows them, and a named alt would
	 * then print the carrier twice ("DHL DHL"). The size is given as attributes
	 * as well as CSS, because Outlook reads only the attributes. Custom
	 * companies, and the few carriers without a logo, get nothing.
	 *
	 * @param array $shipment The shipment.
	 * @return string
	 */
	private function icon_html( array $shipment ) {
		$url = Carriers::icon_url( isset( $shipment['carrier'] ) ? $shipment['carrier'] : '' );

		if ( '' === $url ) {
			return '';
		}

		return '<img src="' . esc_url( $url ) . '" alt="" width="32" height="32" style="width:32px;height:32px;border:0;vertical-align:middle;margin-right:6px;" />';
	}

	/**
	 * A "Track shipment" button to the carrier tracking page.
	 *
	 * "Track shipment", not "Track order": a message is rendered once per
	 * shipment, and an order split into two parcels gets two buttons that lead to
	 * two different places.
	 *
	 * It links to [url_track], never to the order page: that page sits behind
	 * the My Account login, and a guest buyer has no account to log into.
	 *
	 * Built the way email buttons have to be built: a one-row table with the
	 * colour and padding on the CELL, since Outlook ignores most CSS on links; and
	 * written on ONE line, because render_html() passes the message through
	 * wpautop(), which slips <br> tags into a table written over several lines.
	 * The colour is the store's own email base colour (WooCommerce > Settings >
	 * Emails), with WooCommerce's rule for picking dark or light text on it.
	 *
	 * @param string $url   Tracking URL.
	 * @param bool   $plain True for a plain-text email.
	 * @return string
	 */
	private function track_button( $url, $plain ) {
		if ( '' === $url ) {
			return '';
		}

		$label = __( 'Track shipment', 'vanquish-shipping-tracking-for-woocommerce' );

		// Plain text keeps no tags, so the link has to be spelled out. And on a
		// line of its own: in HTML the button is a table, a block that starts a
		// new line by itself; stripped to text, it would be glued to whatever
		// came before it ("1Z999Track shipment: …" in the default message).
		if ( $plain ) {
			return chr( 10 ) . esc_html( $label ) . ': ' . esc_url( $url );
		}

		$background = (string) get_option( 'woocommerce_email_base_color', '#7f54b3' );
		if ( 1 !== preg_match( '/^#([0-9a-f]{3}){1,2}$/i', $background ) ) {
			$background = '#7f54b3';
		}

		$text = function_exists( 'wc_light_or_dark' ) ? wc_light_or_dark( $background, '#202020', '#ffffff' ) : '#ffffff';

		return sprintf(
			'<table role="presentation" border="0" cellspacing="0" cellpadding="0" style="margin:12px 0 0;"><tr><td style="border-radius:4px;background-color:%1$s;padding:10px 18px;"><a href="%2$s" target="_blank" rel="noopener noreferrer" style="color:%3$s;font-weight:600;text-decoration:none;">%4$s</a></td></tr></table>',
			esc_attr( $background ),
			esc_url( $url ),
			esc_attr( $text ),
			esc_html( $label )
		);
	}

	/**
	 * The page where the customer can see this order.
	 *
	 * My Account > View order for a customer with an account. A guest has no
	 * account, so for them that link was a dead end ending on a login form; they
	 * get the order confirmation page instead, which WooCommerce opens with the
	 * order key (newer versions may first ask to confirm the billing email) and
	 * which shows the tracking as well.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	private function order_url( $order ) {
		return $order->get_customer_id() ? $order->get_view_order_url() : $order->get_checkout_order_received_url();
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

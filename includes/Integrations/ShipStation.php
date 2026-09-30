<?php
/**
 * Takes the tracking ShipStation sends when it ships an order.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * ShipStation for WooCommerce (the official integration plugin) does not use
 * the shipment-tracking REST routes. When ShipStation reports a shipment it
 * stores the tracking in the official Shipment Tracking extension if that is
 * installed, and otherwise only writes an order note — then, either way, fires
 * `woocommerce_shipstation_shipnotify` with the tracking number, the carrier
 * and the ship date. Both of its code paths (the classic shipnotify request and
 * the newer REST one) fire it the same way.
 *
 * That action is where the tracking is taken: through Intake, like every other
 * source, so a re-sent shipment (ShipStation retries) is not stored twice and a
 * second parcel follows the one-tracking rule of the free version.
 *
 * Its note, which ShipStation also sends to the customer when no tracking
 * plugin is present, is made private whenever the tracking is taken here: the
 * customer already gets it, with its link, from this plugin's message.
 *
 * With the official extension active, ShipStation writes to it and this class
 * stays out of the way, as the REST routes do.
 */
class ShipStation {

	/**
	 * ShipStation's own carrier codes, which some accounts send instead of a
	 * name, mapped to our catalogue. Keys are normalised (letters and digits).
	 */
	const CARRIER_CODES = array(
		'stampscom'           => 'usps',
		'endicia'             => 'usps',
		'uspsstampscom'       => 'usps',
		'upswalleted'         => 'ups',
		'upsshipstation'      => 'ups',
		'fedexwalleted'       => 'fedex',
		'dhlexpress'          => 'dhl',
		'dhlexpressworldwide' => 'dhl',
		'dhlexpresswalleted'  => 'dhl',
		'dhlglobalmail'       => 'dhlglobalmail',
		'dhlecommerce'        => 'dhlglobalmail',
		'royalmail'           => 'royal-mail',
		'canadapost'          => 'canada-post',
		'australiapost'       => 'australia-post',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_shipstation_shipnotify_send_tracking_note', array( $this, 'private_note' ), 10, 4 );
		add_action( 'woocommerce_shipstation_shipnotify', array( $this, 'import' ), 10, 2 );
	}

	/**
	 * Whether this plugin takes ShipStation's tracking on this site.
	 *
	 * @return bool
	 */
	public static function active() {
		/**
		 * Whether this plugin takes the tracking ShipStation sends.
		 *
		 * @param bool $active True unless the official Shipment Tracking
		 *                     extension, which ShipStation writes to itself, is active.
		 */
		return (bool) apply_filters( 'vanstr_shipstation_active', ! class_exists( 'WC_Shipment_Tracking' ) );
	}

	/**
	 * Keep ShipStation's tracking note away from the customer when the
	 * tracking is taken here.
	 *
	 * @param bool      $send          Whether the note goes to the customer.
	 * @param string    $note          The note.
	 * @param \WC_Order $order         The order.
	 * @param array     $tracking_data tracking_number, carrier, ship_date.
	 * @return bool
	 */
	public function private_note( $send, $note, $order, $tracking_data ) {
		if ( ! self::active() || ! $order instanceof \WC_Order ) {
			return $send;
		}

		$number = is_array( $tracking_data ) && isset( $tracking_data['tracking_number'] ) ? trim( (string) $tracking_data['tracking_number'] ) : '';

		return '' !== $number ? false : $send;
	}

	/**
	 * Take the tracking of a shipment ShipStation reported.
	 *
	 * @param \WC_Order $order         The order.
	 * @param array     $tracking_data tracking_number, carrier, ship_date (timestamp).
	 * @return void
	 */
	public function import( $order, $tracking_data ) {
		if ( ! self::active() || ! $order instanceof \WC_Order || ! is_array( $tracking_data ) ) {
			return;
		}

		$number = isset( $tracking_data['tracking_number'] ) ? trim( (string) $tracking_data['tracking_number'] ) : '';

		if ( '' === $number ) {
			return;
		}

		( new Intake() )->add(
			$order,
			array(
				'number'  => $number,
				'carrier' => self::carrier( isset( $tracking_data['carrier'] ) ? (string) $tracking_data['carrier'] : '' ),
				'date'    => isset( $tracking_data['ship_date'] ) ? $tracking_data['ship_date'] : '',
			),
			'shipstation'
		);
	}

	/**
	 * A ShipStation carrier as the resolver should see it: its own code turned
	 * into our slug, "Other" into no carrier, anything else as it came.
	 *
	 * @param string $carrier Carrier as sent.
	 * @return string
	 */
	public static function carrier( $carrier ) {
		$key = CarrierResolver::normalize( $carrier );

		if ( 'other' === $key ) {
			return '';
		}

		return isset( self::CARRIER_CODES[ $key ] ) ? self::CARRIER_CODES[ $key ] : trim( $carrier );
	}
}

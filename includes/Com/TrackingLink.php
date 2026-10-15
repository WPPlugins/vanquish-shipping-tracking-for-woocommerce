<?php
/**
 * Tracking link resolver.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Resolves the final tracking URL (and display name) for a stored carrier id,
 * picking the right source: a user-defined custom company first, otherwise a
 * predefined carrier from the bundled list.
 *
 * Every tracking link of the plugin is built here (order page, emails, the
 * "Track shipment" button, the admin), which is what lets one setting send them
 * to a universal tracking page instead: see UniversalTracker.
 */
class TrackingLink {

	/**
	 * Predefined carriers service.
	 *
	 * @var Carriers
	 */
	private $carriers;

	/**
	 * Custom companies service.
	 *
	 * @var CustomCompanies
	 */
	private $custom;

	/**
	 * Order service.
	 *
	 * @var Order
	 */
	private $order_service;

	/**
	 * Universal tracking page service.
	 *
	 * @var UniversalTracker
	 */
	private $universal;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->carriers      = new Carriers();
		$this->custom        = new CustomCompanies();
		$this->order_service = new Order();
		$this->universal     = new UniversalTracker();
	}

	/**
	 * Get the final tracking URL for a carrier id and tracking code.
	 *
	 * @param string         $carrier_id    Carrier slug or custom-company id.
	 * @param string         $tracking_code Tracking code.
	 * @param \WC_Order|null $order         Order (for %post_code / %country_code).
	 * @return string Empty string when no link is available.
	 */
	public function get_url( $carrier_id, $tracking_code, $order = null ) {
		$carrier_id = (string) $carrier_id;

		$company = $this->custom->get( $carrier_id );
		if ( null !== $company ) {
			return $this->custom->build_tracking_url( $company, $tracking_code, $order );
		}

		// A custom company keeps the link the merchant wrote for it, whatever
		// the setting: it is returned above, before the universal page is even
		// considered.
		if ( $this->universal->replaces( $this->carriers->get( $carrier_id ) ) ) {
			$url = $this->universal->get_url( $tracking_code, $order );

			// No number, no universal link: what the carrier has is no worse.
			if ( '' !== $url ) {
				return $url;
			}
		}

		return $this->carriers->get_tracking_url( $carrier_id, $tracking_code, $order );
	}

	/**
	 * Get the display name for a carrier id.
	 *
	 * @param string $carrier_id Carrier slug or custom-company id.
	 * @return string
	 */
	public function get_carrier_name( $carrier_id ) {
		$carrier_id = (string) $carrier_id;

		$company = $this->custom->get( $carrier_id );
		if ( null !== $company ) {
			return isset( $company['name'] ) ? $company['name'] : '';
		}

		$carrier = $this->carriers->get( $carrier_id );

		return $carrier ? $carrier['name'] : '';
	}

	/**
	 * Resolve the tracking URL directly from an order using its stored data.
	 *
	 * @param int|\WC_Order $order Order id or object.
	 * @return string Empty string when the order has no tracking or no link.
	 */
	public function get_url_for_order( $order ) {
		$wc_order = $order instanceof \WC_Order ? $order : wc_get_order( $order );
		if ( ! $wc_order instanceof \WC_Order ) {
			return '';
		}

		$code = $this->order_service->get_tracking_number( $wc_order );
		if ( '' === $code ) {
			return '';
		}

		$carrier_id = $this->order_service->get_carrier( $wc_order );

		return $this->get_url( $carrier_id, $code, $wc_order );
	}
}

<?php
/**
 * Universal tracking page: an alternative destination for the tracking link.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Decides when a tracking link goes to a universal tracker instead of the
 * carrier's own page, and builds that address.
 *
 * Three quarters of the bundled carriers only link to a generic page, where the
 * customer has to type the number in again, or to nothing at all. A universal
 * tracker finds the carrier from the number, so the link opens the parcel.
 *
 * Off by default: a site that updates sees no link change until the merchant
 * picks one of the other two modes. Only the address changes, never the carrier
 * name or logo, and never the link of a custom company, which the merchant wrote
 * by hand (TrackingLink resolves those before asking this class).
 *
 * It is only a link: the customer's browser opens it. The site sends nothing.
 */
class UniversalTracker {

	/**
	 * Always the carrier's own page (the behaviour before this option existed).
	 */
	const MODE_CARRIER = 'carrier';

	/**
	 * The universal page only for carriers whose link does not open the parcel.
	 */
	const MODE_FALLBACK = 'fallback';

	/**
	 * The universal page for every carrier of the catalogue.
	 */
	const MODE_ALWAYS = 'always';

	/**
	 * Per-request cache of the services file.
	 *
	 * @var array|null
	 */
	private static $services = null;

	/**
	 * The services offered, keyed by id. See data/universal-trackers.php.
	 *
	 * @return array
	 */
	public static function services() {
		if ( null === self::$services ) {
			$file           = VANSTR_DIR . 'data/universal-trackers.php';
			$services       = is_readable( $file ) ? include $file : array();
			self::$services = is_array( $services ) ? $services : array();
		}

		return self::$services;
	}

	/**
	 * The three modes, in the order they are offered.
	 *
	 * @return string[]
	 */
	public static function modes() {
		return array( self::MODE_CARRIER, self::MODE_FALLBACK, self::MODE_ALWAYS );
	}

	/**
	 * The mode the merchant chose.
	 *
	 * @return string
	 */
	public function mode() {
		$mode = (string) ( new Settings() )->get( 'tracking_link_mode', self::MODE_CARRIER );

		return in_array( $mode, self::modes(), true ) ? $mode : self::MODE_CARRIER;
	}

	/**
	 * The service the merchant chose, or the first one of the list.
	 *
	 * @return string '' only when the services file is missing.
	 */
	public function service() {
		$services = self::services();
		$service  = (string) ( new Settings() )->get( 'tracking_link_service', '' );

		if ( isset( $services[ $service ] ) ) {
			return $service;
		}

		$ids = array_keys( $services );

		return empty( $ids ) ? '' : (string) $ids[0];
	}

	/**
	 * Whether the link of a carrier goes to the universal page.
	 *
	 * A carrier that is not in the catalogue (none chosen on the order, or one
	 * that no longer exists) has no page of its own, so it counts as "no direct
	 * link": the number alone is enough for a universal tracker.
	 *
	 * @param array|null  $carrier Carrier from Carriers::get(), null when unknown.
	 * @param string|null $mode    Mode to answer for; the saved one when null.
	 * @return bool
	 */
	public function replaces( $carrier, $mode = null ) {
		$mode = null === $mode ? $this->mode() : (string) $mode;

		if ( self::MODE_ALWAYS === $mode ) {
			return true;
		}

		if ( self::MODE_FALLBACK !== $mode ) {
			return false;
		}

		$url = is_array( $carrier ) && isset( $carrier['tracking_url'] ) ? (string) $carrier['tracking_url'] : '';

		return ! Carriers::has_direct_link( $url );
	}

	/**
	 * The address of the universal page for a tracking number.
	 *
	 * @param string         $tracking_code Tracking number.
	 * @param \WC_Order|null $order         Order, to open the page in its language.
	 * @param string|null    $service       Service id; the saved one when null.
	 * @return string '' without a number or a service.
	 */
	public function get_url( $tracking_code, $order = null, $service = null ) {
		$services      = self::services();
		$service       = null === $service ? $this->service() : (string) $service;
		$tracking_code = trim( (string) $tracking_code );

		if ( '' === $tracking_code || ! isset( $services[ $service ]['url'] ) ) {
			return '';
		}

		$url = str_replace(
			array( '{lang}', '{tn}' ),
			array( $this->language( $service, $order ), rawurlencode( $tracking_code ) ),
			(string) $services[ $service ]['url']
		);

		return esc_url_raw( $url );
	}

	/**
	 * The language the universal page opens in, as the service writes it.
	 *
	 * The first of these that the service offers: the language the order was
	 * placed in (WooCommerce Multilingual records it), the language of the page
	 * being shown (WPML / Polylang), the language of the site. English otherwise.
	 *
	 * The order comes first because the link is for the customer: an email sent
	 * from the admin, or by a shipping service through the REST API, has no
	 * "current language" that means anything.
	 *
	 * @param string         $service Service id.
	 * @param \WC_Order|null $order   Order.
	 * @return string
	 */
	public function language( $service, $order = null ) {
		$services = self::services();
		$config   = isset( $services[ $service ] ) ? $services[ $service ] : array();
		$codes    = array();

		if ( is_object( $order ) && method_exists( $order, 'get_meta' ) ) {
			$codes[] = (string) $order->get_meta( 'wpml_language' );
		}

		$codes[] = Locale::current();
		$codes[] = function_exists( 'determine_locale' ) ? (string) determine_locale() : (string) get_locale();

		$language = 'en';

		foreach ( $codes as $code ) {
			$match = self::match_language( $code, $config );

			if ( '' !== $match ) {
				$language = $match;
				break;
			}
		}

		/**
		 * The language code put in the address of the universal tracking page.
		 *
		 * @param string         $language Code, as the service writes it.
		 * @param string         $service  Service id.
		 * @param \WC_Order|null $order    Order, when the link is built for one.
		 */
		return (string) apply_filters( 'vanstr_universal_tracker_language', $language, $service, $order );
	}

	/**
	 * Turn a WordPress / WPML / Polylang code into the one of a service.
	 *
	 * The whole code is tried before its first part, so "zh_TW" can be told from
	 * "zh_CN" while "it_IT" and "pt-br" still find "it" and "pt".
	 *
	 * @param string $code   Locale or language code (it_IT, pt-br, zh-hans, de…).
	 * @param array  $config Service definition.
	 * @return string '' when the service does not offer it.
	 */
	private static function match_language( $code, array $config ) {
		$code = strtolower( str_replace( '_', '-', trim( (string) $code ) ) );

		if ( '' === $code ) {
			return '';
		}

		$aliases   = isset( $config['aliases'] ) ? (array) $config['aliases'] : array();
		$languages = array();

		// The service's own spelling is kept (Track123 writes "zhTW"); only the
		// comparison is lowercase.
		foreach ( isset( $config['languages'] ) ? (array) $config['languages'] : array() as $language ) {
			$languages[ strtolower( (string) $language ) ] = (string) $language;
		}

		foreach ( array_unique( array( $code, strtok( $code, '-' ) ) ) as $candidate ) {
			if ( isset( $aliases[ $candidate ] ) ) {
				return (string) $aliases[ $candidate ];
			}

			if ( isset( $languages[ $candidate ] ) ) {
				return $languages[ $candidate ];
			}
		}

		return '';
	}
}

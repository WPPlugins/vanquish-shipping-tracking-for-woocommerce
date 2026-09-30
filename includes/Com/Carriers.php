<?php
/**
 * Predefined carriers list and tracking deep-link builder.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Loads the bundled carriers list (data/couriers.csv) and builds the direct
 * tracking URL for a given carrier + tracking code.
 *
 * couriers.csv columns (comma separated, quoted where needed):
 *   0 name  1 slug  2 phone  3 homepage  4 category  5 logo  6 country
 *   7 tracking URL (with the ****** placeholder for the code, sometimes absent)
 *   8 localized name (sometimes absent)
 */
class Carriers {

	/**
	 * Placeholder used in the CSV tracking URLs for the tracking code.
	 */
	const PLACEHOLDER = '******';

	/**
	 * Option that stores the slugs of the carriers enabled by the admin.
	 */
	const ENABLED_OPTION = 'vanstr_enabled_carriers';

	/**
	 * Carrier preselected on a new shipment ('' = none).
	 */
	const DEFAULT_OPTION = 'vanstr_default_carrier';

	/**
	 * Per-request memoized carriers list (slug => data).
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Get all carriers, keyed by lowercase slug.
	 *
	 * @return array
	 */
	public function get_all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		self::$cache = $this->apply_link_overrides( $this->parse( VANSTR_DIR . 'data/couriers.csv' ) );

		return self::$cache;
	}

	/**
	 * Replace the home-page links of a few carriers with direct ones.
	 *
	 * See data/carrier-link-overrides.php: links to the parcel itself for
	 * carriers the catalogue only links to the home page of. Applied here, at
	 * load, rather than written into couriers.csv, which is regenerated from
	 * TrackingMore at every release.
	 *
	 * @param array $carriers Carriers keyed by slug.
	 * @return array
	 */
	private function apply_link_overrides( array $carriers ) {
		$file      = VANSTR_DIR . 'data/carrier-link-overrides.php';
		$overrides = is_readable( $file ) ? (array) include $file : array();

		foreach ( $overrides as $slug => $url ) {
			if ( isset( $carriers[ $slug ] ) ) {
				$carriers[ $slug ]['tracking_url'] = (string) $url;
			}
		}

		return $carriers;
	}

	/**
	 * Get the carriers enabled by the admin, keyed by slug.
	 *
	 * When the enabled list has never been configured, all carriers are returned
	 * so the plugin is usable out of the box.
	 *
	 * @return array
	 */
	public function get_enabled() {
		$all     = $this->get_all();
		$enabled = get_option( self::ENABLED_OPTION, null );

		if ( ! is_array( $enabled ) ) {
			return $all;
		}

		$result = array();
		foreach ( $enabled as $slug ) {
			$slug = strtolower( trim( (string) $slug ) );
			if ( isset( $all[ $slug ] ) ) {
				$result[ $slug ] = $all[ $slug ];
			}
		}

		// A stored list that names no carrier that exists — slugs from an older
		// catalogue, a bad import, a legacy code nobody could convert — would
		// otherwise leave the order screen with an EMPTY dropdown. Nothing a
		// merchant can save produces an empty list (the page and the migration
		// both delete the option instead), so an empty result here is always
		// damage, never a choice: offer every carrier rather than none.
		return empty( $result ) ? $all : $result;
	}

	/**
	 * Get a single carrier by slug.
	 *
	 * @param string $slug Carrier slug.
	 * @return array|null
	 */
	public function get( $slug ) {
		$slug = strtolower( trim( (string) $slug ) );
		$all  = $this->get_all();

		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Per-request memoized icon index (slug => 1).
	 *
	 * @var array|null
	 */
	private static $icons = null;

	/**
	 * URL of the carrier's icon, or '' when it has none.
	 *
	 * The icons ship with the plugin, in assets/img/carriers/. They are never
	 * loaded from TrackingMore's servers: WordPress.org forbids offloading images
	 * that are not part of a service (guideline 7), and every page view would
	 * hand the merchant's IP address to a third party.
	 *
	 * Which carriers have one comes from an index generated together with the
	 * files (assets/tools/courier downloader/download-carrier-icons.py), not from
	 * a file_exists() per carrier — there are 1,662 of them on one page. A
	 * carrier without an icon gets a monogram instead (Admin\CarrierCard).
	 *
	 * @param string $slug Carrier slug.
	 * @return string
	 */
	public static function icon_url( $slug ) {
		if ( null === self::$icons ) {
			$file        = VANSTR_DIR . 'data/carrier-icons.php';
			self::$icons = is_readable( $file ) ? (array) include $file : array();
		}

		$slug = (string) $slug;

		return isset( self::$icons[ $slug ] ) ? VANSTR_URL . 'assets/img/carriers/' . $slug . '.png' : '';
	}

	/**
	 * Whether a carrier's tracking link opens the shipment itself.
	 *
	 * True when the URL template carries the tracking code — a run of asterisks
	 * or {tn}, the same two tokens get_tracking_url() fills in, so keep the two in
	 * step. False for a generic landing page, where the customer has to type the
	 * number in again.
	 *
	 * Shown on the carriers page because it is the one thing worth knowing when
	 * picking between variants of the same courier: only about a quarter of the
	 * bundled list links straight to the parcel, and "DHL" does while "DHL
	 * eCommerce" does not.
	 *
	 * @param string $tracking_url URL template from the carrier list.
	 * @return bool
	 */
	public static function has_direct_link( $tracking_url ) {
		$tracking_url = (string) $tracking_url;

		return 1 === preg_match( '/\*{3,}/', $tracking_url ) || false !== stripos( $tracking_url, '{tn}' );
	}

	/**
	 * A carrier's country as an ISO 3166-1 alpha-2 code, or '' when unknown.
	 *
	 * The country column of the bundled list is empty for about half the
	 * carriers and not clean for the rest: lowercase codes, "UK" for GB, a few
	 * three-letter codes, an Australian state (NSW), and at least one value that
	 * is no country at all. The known slips are mapped; anything else is dropped
	 * rather than shown as a code nobody can read.
	 *
	 * @param string $raw Country column as it appears in the list.
	 * @return string
	 */
	public static function normalize_country( $raw ) {
		$code  = strtoupper( trim( (string) $raw ) );
		$slips = array(
			'UK'  => 'GB',
			'UAE' => 'AE',
			'LUX' => 'LU',
			'NSW' => 'AU',
		);

		if ( isset( $slips[ $code ] ) ) {
			$code = $slips[ $code ];
		}

		return 1 === preg_match( '/^[A-Z]{2}$/', $code ) ? $code : '';
	}

	/**
	 * Build the direct tracking URL for a carrier and tracking code.
	 *
	 * Returns an empty string when the carrier is unknown or has no tracking URL.
	 * When the URL has no placeholder it is a generic tracking landing page and
	 * is returned as-is (the customer types the code there).
	 *
	 * The carrier list uses several placeholder styles, and a few carriers need
	 * more than the tracking number:
	 *   - a run of asterisks or {tn} -> the tracking code
	 *   - {tpc}                      -> the postcode (e.g. Yodel, Relay)
	 *   - {tdc_ios2}                 -> the destination country (e.g. PostNL)
	 * Anything else (such as {tk}, a carrier-specific key we do not have) is
	 * dropped rather than left as literal braces in the URL.
	 *
	 * @param string         $slug          Carrier slug.
	 * @param string         $tracking_code Tracking code.
	 * @param \WC_Order|null $order         Order, for the postcode / country placeholders.
	 * @return string
	 */
	public function get_tracking_url( $slug, $tracking_code, $order = null ) {
		$carrier = $this->get( $slug );

		if ( null === $carrier || '' === $carrier['tracking_url'] ) {
			return '';
		}

		$url           = $carrier['tracking_url'];
		$tracking_code = rawurlencode( trim( (string) $tracking_code ) );

		$post_code = '';
		$country   = '';
		if ( $order instanceof \WC_Order ) {
			$post_code = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();
			$country   = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		}

		// Tracking code: "******" (the length varies) or "{tn}".
		$url = preg_replace( '/\*{3,}/', $tracking_code, $url );
		$url = str_ireplace( '{tn}', $tracking_code, $url );

		// Extra fields a few carriers require.
		$url = str_ireplace( '{tpc}', rawurlencode( $post_code ), $url );
		$url = str_ireplace( '{tdc_ios2}', rawurlencode( $country ), $url );

		// Drop any placeholder we cannot fill.
		$url = preg_replace( '/\{[a-z0-9_]+\}/i', '', $url );

		return esc_url_raw( $url );
	}

	/**
	 * Parse the carriers CSV into an associative array keyed by slug.
	 *
	 * @param string $file Absolute path to the CSV file.
	 * @return array
	 */
	private function parse( $file ) {
		$carriers = array();

		if ( ! is_readable( $file ) ) {
			return $carriers;
		}

		$lines = file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		if ( false === $lines ) {
			return $carriers;
		}

		$first = true;
		foreach ( $lines as $line ) {
			// Defensively strip a UTF-8 BOM from the first line.
			if ( $first ) {
				$line  = preg_replace( '/^\xEF\xBB\xBF/', '', $line );
				$first = false;
			}

			// Every argument is passed explicitly, including the empty escape
			// character: PHP 8.4 deprecates relying on the default escape, and
			// this runs once per line — 1,600+ notices on a single admin page.
			// Empty escape is also the correct CSV reading (RFC 4180 has no
			// backslash escaping) and will be the default in PHP 9; verified
			// against the bundled file that it parses identically.
			$row = str_getcsv( $line, ',', '"', '' );

			// Need at least name, slug and tracking URL columns.
			if ( count( $row ) < 8 ) {
				continue;
			}

			$slug = strtolower( trim( (string) $row[1] ) );
			if ( '' === $slug ) {
				continue;
			}

			$carriers[ $slug ] = array(
				'slug'         => $slug,
				'name'         => trim( (string) $row[0] ),
				'homepage'     => trim( (string) $row[3] ),
				'category'     => trim( (string) $row[4] ),
				'logo'         => trim( (string) $row[5] ),
				'country'      => trim( (string) $row[6] ),
				'tracking_url' => trim( (string) $row[7] ),
			);
		}

		return $carriers;
	}

	/**
	 * The carrier preselected when a shipment has none yet ('' when unset).
	 *
	 * Restores something the legacy CodeCanyon plugin had and this rewrite did
	 * not carry over: a shop that ships nearly everything with one courier had to
	 * pick it from a list of 1,600 on every single order.
	 *
	 * The id can be either a predefined carrier slug or a custom company id — the
	 * two share one namespace everywhere else in the plugin, so they do here too.
	 * It is NOT validated against the enabled list on read: a carrier disabled
	 * after being set as the default would otherwise fail silently, and the
	 * select on the order screen shows what is actually stored either way.
	 *
	 * @return string
	 */
	public static function get_default() {
		$stored = get_option( self::DEFAULT_OPTION, '' );

		return is_scalar( $stored ) ? (string) $stored : '';
	}
}

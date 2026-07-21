<?php
/**
 * Maps legacy carrier identifiers to the new carrier scheme.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The legacy CodeCanyon plugin stored the carrier on the order as a 17TRACK
 * numeric code (predefined carriers) or a custom-company index. The new plugin
 * uses couriers.csv slugs for predefined carriers and preserves indexes for
 * custom companies. This maps the old identifier to the new one, used only by
 * the per-order migration.
 */
class LegacyCarrierMap {

	/**
	 * Cached 17TRACK-code => slug map.
	 *
	 * @var array|null
	 */
	private static $map = null;

	/**
	 * Convert a legacy carrier identifier to the new one.
	 *
	 * @param string $legacy_id   Legacy carrier id (17TRACK code or custom index).
	 * @param string $legacy_name Legacy carrier display name (fallback matching).
	 * @return string New carrier id (slug or custom index), '' when none.
	 */
	public function to_new_carrier( $legacy_id, $legacy_name = '' ) {
		$legacy_id = trim( (string) $legacy_id );

		if ( '' === $legacy_id || 'NOTRACK' === $legacy_id ) {
			return '';
		}

		// 1. 17TRACK numeric code -> slug.
		$map = $this->map();
		if ( isset( $map[ $legacy_id ] ) ) {
			return $map[ $legacy_id ];
		}

		// 2. Custom company (index preserved during the option migration).
		if ( null !== ( new CustomCompanies() )->get( $legacy_id ) ) {
			return $legacy_id;
		}

		// 3. Match the stored carrier name against the predefined carriers.
		if ( '' !== $legacy_name ) {
			$slug = $this->slug_by_name( $legacy_name );
			if ( '' !== $slug ) {
				return $slug;
			}
		}

		// 4. Give up: keep the raw legacy value.
		return $legacy_id;
	}

	/**
	 * Load the shipped 17TRACK-code => slug map.
	 *
	 * @return array
	 */
	private function map() {
		if ( null === self::$map ) {
			$file     = VANSTR_DIR . 'data/legacy-carrier-map.php';
			self::$map = is_readable( $file ) ? (array) include $file : array();
		}

		return self::$map;
	}

	/**
	 * Find a predefined carrier slug by name (exact, then first-word).
	 *
	 * @param string $name Carrier name.
	 * @return string
	 */
	private function slug_by_name( $name ) {
		$name = strtolower( trim( $name ) );
		if ( '' === $name ) {
			return '';
		}

		$first       = strtok( $name, ' ' );
		$first_match = '';

		foreach ( ( new Carriers() )->get_all() as $slug => $carrier ) {
			$cname = strtolower( $carrier['name'] );
			if ( $cname === $name ) {
				return $slug;
			}
			if ( '' === $first_match && strlen( $first ) >= 3 && strtok( $cname, ' ' ) === $first ) {
				$first_match = $slug;
			}
		}

		return $first_match;
	}
}

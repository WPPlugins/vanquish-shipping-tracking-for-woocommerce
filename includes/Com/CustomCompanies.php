<?php
/**
 * User-defined custom shipping companies.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Manages carriers defined by the user, each with its own tracking URL template
 * (with %s / %post_code / %country_code placeholders) and the "disable tracking
 * url" option.
 *
 * Stored in the option `vanstr_custom_companies` as an associative array keyed
 * by a stable string id: `id => array( 'name', 'url', 'disable_tracking_url' )`.
 * The id is kept stable so orders that reference a company keep resolving.
 *
 * The "use a 3rd party API service" toggle (AfterShip / TrackingMore / track123)
 * is a premium concern and is handled elsewhere.
 */
class CustomCompanies {

	/**
	 * Option that stores the custom companies.
	 */
	const OPTION_KEY = 'vanstr_custom_companies';

	/**
	 * Legacy option (from the CodeCanyon plugin).
	 */
	const LEGACY_OPTION_KEY = 'wcst_user_defined_companies';

	/**
	 * Get all custom companies, keyed by id.
	 *
	 * Lazily imports the legacy companies the first time it runs, so resolution
	 * works on the frontend too (where admin_init never fires).
	 *
	 * @return array
	 */
	public function get_all() {
		$companies = get_option( self::OPTION_KEY, null );

		if ( null === $companies ) {
			return $this->migrate_from_legacy();
		}

		return is_array( $companies ) ? $companies : array();
	}

	/**
	 * Get a single custom company by id.
	 *
	 * @param string $id Company id.
	 * @return array|null
	 */
	public function get( $id ) {
		$all = $this->get_all();
		$id  = (string) $id;

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Persist the full companies array.
	 *
	 * @param array $companies Companies keyed by id.
	 * @return void
	 */
	public function save_all( array $companies ) {
		update_option( self::OPTION_KEY, $companies );
	}

	/**
	 * Add a custom company.
	 *
	 * An empty URL means the carrier has no tracking page: the name is shown
	 * without a link.
	 *
	 * @param string $name Display name.
	 * @param string $url  Tracking URL template ('' for no link).
	 * @return string The new company id.
	 */
	public function add( $name, $url ) {
		$all = $this->get_all();
		$id  = (string) $this->next_id( $all );

		$all[ $id ] = array(
			'name' => sanitize_text_field( $name ),
			'url'  => $this->sanitize_template( $url ),
		);

		$this->save_all( $all );

		return $id;
	}

	/**
	 * Update an existing custom company.
	 *
	 * @param string $id   Company id.
	 * @param string $name Display name.
	 * @param string $url  Tracking URL template ('' for no link).
	 * @return bool True on success, false if the id does not exist.
	 */
	public function update( $id, $name, $url ) {
		$all = $this->get_all();
		$id  = (string) $id;

		if ( ! isset( $all[ $id ] ) ) {
			return false;
		}

		$all[ $id ] = array(
			'name' => sanitize_text_field( $name ),
			'url'  => $this->sanitize_template( $url ),
		);

		$this->save_all( $all );

		return true;
	}

	/**
	 * Delete a custom company. Ids are never renumbered, so existing references
	 * to other companies stay valid.
	 *
	 * @param string $id Company id.
	 * @return void
	 */
	public function delete( $id ) {
		$all = $this->get_all();
		unset( $all[ (string) $id ] );

		$this->save_all( $all );
	}

	/**
	 * Build the tracking URL for a custom company and tracking code.
	 *
	 * An empty URL simply produces no link, which is how a carrier without a
	 * tracking page is expressed.
	 *
	 * @param array          $company       Company data.
	 * @param string         $tracking_code Tracking code.
	 * @param \WC_Order|null $order         Order, used for %post_code / %country_code.
	 * @return string Empty string when no link should be generated.
	 */
	public function build_tracking_url( array $company, $tracking_code, $order = null ) {
		// Kept for companies migrated from the legacy plugin, which stored an
		// explicit "disable" flag (it always came with an empty URL anyway).
		if ( ! empty( $company['disable_tracking_url'] ) ) {
			return '';
		}

		$template = isset( $company['url'] ) ? (string) $company['url'] : '';
		if ( '' === $template ) {
			return '';
		}

		$post_code    = '';
		$country_code = '';
		if ( $order instanceof \WC_Order ) {
			$post_code    = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();
			$country_code = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		}

		// Longer placeholders first; %s replaced last (its value is not re-scanned).
		$url = str_ireplace(
			array( '%post_code', '%country_code', '%s' ),
			array( rawurlencode( $post_code ), rawurlencode( $country_code ), rawurlencode( trim( (string) $tracking_code ) ) ),
			$template
		);

		return esc_url_raw( $url );
	}

	/**
	 * Compute the next id (max existing + 1, starting at 0).
	 *
	 * @param array $all Existing companies.
	 * @return int
	 */
	private function next_id( array $all ) {
		$keys = array_map( 'intval', array_keys( $all ) );

		return $keys ? ( max( $keys ) + 1 ) : 0;
	}

	/**
	 * Sanitize a tracking URL template without destroying its placeholders.
	 *
	 * @param string $url URL template.
	 * @return string
	 */
	private function sanitize_template( $url ) {
		return trim( wp_strip_all_tags( (string) $url ) );
	}

	/**
	 * Import the legacy custom companies into the new schema and remove the old
	 * option. Ids (array indexes) are preserved so order references stay valid.
	 *
	 * @return array
	 */
	private function migrate_from_legacy() {
		$legacy = get_option( self::LEGACY_OPTION_KEY, null );

		if ( ! is_array( $legacy ) ) {
			// Nothing to migrate; mark as initialized so we do not check again.
			update_option( self::OPTION_KEY, array() );
			return array();
		}

		$migrated = array();
		foreach ( $legacy as $index => $company ) {
			$migrated[ (string) $index ] = array(
				'name'                 => isset( $company['name'] ) ? sanitize_text_field( $company['name'] ) : '',
				'url'                  => isset( $company['url'] ) ? $this->sanitize_template( $company['url'] ) : '',
				'disable_tracking_url' => ! empty( $company['disable_tracking_url'] ),
			);
		}

		update_option( self::OPTION_KEY, $migrated );
		delete_option( self::LEGACY_OPTION_KEY );

		return $migrated;
	}
}

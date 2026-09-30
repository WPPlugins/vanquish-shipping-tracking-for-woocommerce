<?php
/**
 * Turns a carrier as another system names it into one of ours.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\CustomCompanies;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Resolves the carrier of a tracking that arrives from outside — a shipping
 * service through the API, ShipStation, an order of the official WooCommerce
 * Shipment Tracking extension — into the carrier id we store: a catalogue slug
 * or a custom company id.
 *
 * Those systems name carriers their own way ("UPS", "Royal Mail", "DPD.at",
 * "australia-post"), so the name is looked up, in this order:
 *
 *  1. the shop's own custom companies, by name;
 *  2. the carriers of the official extension (data/official-carriers.php), which
 *     is what the services built for its API send;
 *  3. our catalogue, by slug;
 *  4. our catalogue, by name.
 *
 * A carrier none of them knows becomes a new custom company, with the link that
 * came with it: the tracking keeps its carrier name and, whenever possible, a
 * link, and the merchant finds it under Custom companies to review. So does a
 * known carrier that only links to its home page when a link to the parcel
 * came with it (see resolve()).
 */
class CarrierResolver {

	/**
	 * The official extension's carriers, loaded once.
	 *
	 * @var array|null
	 */
	private static $official = null;

	/**
	 * Resolve a carrier.
	 *
	 * @param string $name   The carrier as sent: a name or a slug.
	 * @param string $link   The tracking link sent with it, if any.
	 * @param string $number The tracking number, to turn that link into a template.
	 * @return string Carrier id ('' when no carrier was sent at all).
	 */
	public function resolve( $name, $link = '', $number = '' ) {
		$name = trim( (string) $name );

		if ( '' === $name ) {
			return '';
		}

		$resolved = $this->lookup( $name, $link, $number );
		$template = self::template( $link, $number );

		// A link to the parcel came with it, and the carrier we found only links
		// to its home page — or is a different courier that happens to share the
		// name ("Speedy" is also a Bulgarian carrier). The link that came is the
		// one that surely works: kept, as a custom company. When our carrier
		// opens the parcel too, ours wins, since it brings the logo as well.
		if ( false !== strpos( $template, '%s' ) ) {
			$carrier = ( new Carriers() )->get( $resolved );

			if ( null !== $carrier && ! Carriers::has_direct_link( $carrier['tracking_url'] ) ) {
				return $this->custom_company( $name, $template );
			}
		}

		return $resolved;
	}

	/**
	 * The carrier a name stands for, without looking at the link.
	 *
	 * @param string $name   The carrier as sent.
	 * @param string $link   The tracking link sent with it.
	 * @param string $number The tracking number.
	 * @return string Carrier id.
	 */
	private function lookup( $name, $link, $number ) {
		// The shop's own company of that name comes first: it is the merchant's
		// explicit choice for that name — or the company an earlier tracking with
		// a better link created, which later trackings must keep finding.
		$own = $this->find_custom( $name );

		if ( null !== $own ) {
			return $own;
		}

		$carriers = new Carriers();
		$official = self::official( $name );

		if ( null !== $official ) {
			// Our carrier whenever the catalogue has it: it brings the logo, and
			// where the extension had the better link it is already ours too
			// (data/carrier-link-overrides.php). Only the two carriers our
			// catalogue lacks become custom companies, with the extension's link.
			if ( '' !== $official['slug'] && null !== $carriers->get( $official['slug'] ) ) {
				return $official['slug'];
			}

			return $this->custom_company( $official['name'], $official['url'] );
		}

		$slug = strtolower( $name );

		if ( null !== $carriers->get( $slug ) ) {
			return $slug;
		}

		$key = self::normalize( $name );

		foreach ( $carriers->get_all() as $carrier_slug => $carrier ) {
			if ( self::normalize( $carrier['name'] ) === $key ) {
				return (string) $carrier_slug;
			}
		}

		return $this->custom_company( $name, self::template( $link, $number ) );
	}

	/**
	 * The official extension's entry for a carrier, or null.
	 *
	 * @param string $value A display name ("Royal Mail") or its sanitize_title()
	 *                      form ("royal-mail"), the two ways the extension stores it.
	 * @return array|null array( 'name' => …, 'slug' => …, 'url' => … )
	 */
	public static function official( $value ) {
		if ( null === self::$official ) {
			$file           = VANSTR_DIR . 'data/official-carriers.php';
			self::$official = is_readable( $file ) ? (array) include $file : array();
		}

		$key = self::normalize( $value );

		if ( '' === $key ) {
			return null;
		}

		foreach ( self::$official as $name => $entry ) {
			if ( self::normalize( $name ) === $key ) {
				return array(
					'name' => (string) $name,
					'slug' => (string) $entry['slug'],
					'url'  => (string) $entry['url'],
				);
			}
		}

		return null;
	}

	/**
	 * A link to one parcel, turned into a template for every parcel.
	 *
	 * "https://carrier.test/t?n=ABC123" sent with ABC123 becomes
	 * "https://carrier.test/t?n=%s". A link without the number (a home page) is
	 * kept as it is; the placeholders of the official extension (%1$s …) are
	 * converted to ours.
	 *
	 * @param string $link   Link.
	 * @param string $number Tracking number.
	 * @return string
	 */
	public static function template( $link, $number ) {
		$link   = trim( (string) $link );
		$number = trim( (string) $number );

		if ( '' === $link ) {
			return '';
		}

		$link = strtr(
			$link,
			array(
				'%1$s' => '%s',
				'%2$s' => '%post_code',
				'%3$s' => '%country_code',
			)
		);

		if ( '' !== $number && false === strpos( $link, '%s' ) ) {
			$link = str_replace( array( $number, rawurlencode( $number ) ), '%s', $link );
		}

		return $link;
	}

	/**
	 * A name reduced to letters and digits, for comparing names written
	 * differently ("DPD.at", "dpd-at", "DPD at").
	 *
	 * @param string $value Name.
	 * @return string
	 */
	public static function normalize( $value ) {
		$value = function_exists( 'remove_accents' ) ? remove_accents( (string) $value ) : (string) $value;

		return preg_replace( '/[^a-z0-9]/', '', strtolower( $value ) );
	}

	/**
	 * The custom company with this name, created when the shop has none.
	 *
	 * An existing one is reused as it is — its link may have been corrected by
	 * the merchant since, and theirs wins over the one that just arrived.
	 *
	 * @param string $name Name.
	 * @param string $url  Tracking URL template for a new company.
	 * @return string Company id.
	 */
	private function custom_company( $name, $url ) {
		$own = $this->find_custom( $name );

		return null !== $own ? $own : ( new CustomCompanies() )->add( $name, $url );
	}

	/**
	 * The id of the shop's custom company with this name, or null.
	 *
	 * @param string $name Name.
	 * @return string|null
	 */
	private function find_custom( $name ) {
		$key = self::normalize( $name );

		foreach ( ( new CustomCompanies() )->get_all() as $id => $company ) {
			if ( ! empty( $company['name'] ) && self::normalize( $company['name'] ) === $key ) {
				return (string) $id;
			}
		}

		return null;
	}
}

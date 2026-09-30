<?php
/**
 * One carrier on the Shipping companies page.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Carriers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Renders a carrier as a card: its icon (or a monogram when it has none), the
 * name, the country and slug, a "direct link" badge when the tracking link opens
 * the parcel itself, and the switch that offers it on the order screen.
 *
 * About 93% of the carriers have an icon, bundled with the plugin. The rest —
 * icons TrackingMore no longer serves, and one placeholder they share — fall
 * back to the monogram.
 *
 * The pure parts (initials, colour) are public and static so they can be tested
 * without WordPress.
 */
class CarrierCard {

	/**
	 * Up to two letters standing in for a carrier that has no icon.
	 *
	 * Drawn on a coloured tile the same shape as the icons, so a grid mixing the
	 * two still reads as one set.
	 *
	 * Multibyte-safe on purpose: 37 carrier names are not plain ASCII, and a
	 * byte-based substring would cut the first letter of a name like
	 * "Österreichische Post" in half.
	 *
	 * @param string $name Carrier name.
	 * @return string
	 */
	public static function initials( $name ) {
		// Split on anything that is not a letter or a digit, so "DHL eCommerce",
		// "dhlecommerce.asia" and "(DHL) Express" all break into words.
		$words = preg_split( '/[^\p{L}\p{N}]+/u', trim( (string) $name ), -1, PREG_SPLIT_NO_EMPTY );

		if ( empty( $words ) ) {
			return '?';
		}

		$letters = count( $words ) >= 2
			? self::head( $words[0], 1 ) . self::head( $words[1], 1 )
			: self::head( $words[0], 2 );

		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $letters, 'UTF-8' ) : strtoupper( $letters );
	}

	/**
	 * The hue of the monogram's disc, 0–359.
	 *
	 * Derived from the name rather than random, so a carrier keeps its colour
	 * from one page load to the next and the merchant learns to spot it.
	 *
	 * @param string $name Carrier name.
	 * @return int
	 */
	public static function hue( $name ) {
		return (int) ( abs( crc32( (string) $name ) ) % 360 );
	}

	/**
	 * Echo the card.
	 *
	 * The switch has NO name attribute, and that is deliberate: with 1,662
	 * carriers on one page, a form carrying one field per carrier could exceed
	 * PHP's max_input_vars (1,000 by default), past which PHP drops the rest of
	 * the submission without an error. The page script keeps a single hidden
	 * field in step with the switches instead — see CompaniesPage::save_from().
	 *
	 * @param array  $carrier      Carrier from Carriers::get_all().
	 * @param bool   $enabled      Whether it is offered on the order screen.
	 * @param string $country_name Translated country name, '' when unknown.
	 * @param bool   $visible      Whether the card starts visible.
	 * @return void
	 */
	public static function render( array $carrier, $enabled, $country_name, $visible ) {
		$name   = (string) $carrier['name'];
		$slug   = (string) $carrier['slug'];
		$icon   = Carriers::icon_url( $slug );
		$search = self::lower( $name . ' ' . $slug . ' ' . $country_name );

		static $toggle_label = null;
		if ( null === $toggle_label ) {
			/* translators: %s: carrier name. */
			$toggle_label = __( 'Offer %s on the order screen', 'vanquish-shipping-tracking-for-woocommerce' );
		}
		?>
		<div class="vanstr-carrier<?php echo $enabled ? ' is-enabled' : ''; ?>" data-search="<?php echo esc_attr( $search ); ?>"<?php echo $visible ? '' : ' hidden'; ?>>
			<?php if ( '' !== $icon ) : ?>
				<?php // alt="": the name is printed right next to it, reading it twice helps nobody. ?>
				<img class="vanstr-carrier__logo vanstr-carrier__logo--image" src="<?php echo esc_url( $icon ); ?>" alt="" width="40" height="40" loading="lazy" decoding="async" />
			<?php else : ?>
				<span class="vanstr-carrier__logo" style="background-color:hsl(<?php echo (int) self::hue( $name ); ?>,52%,40%);" aria-hidden="true"><?php echo esc_html( self::initials( $name ) ); ?></span>
			<?php endif; ?>
			<span class="vanstr-carrier__body">
				<span class="vanstr-carrier__name" title="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></span>
				<span class="vanstr-carrier__meta">
					<?php if ( '' !== $country_name ) : ?>
						<span class="vanstr-carrier__country"><?php echo esc_html( $country_name ); ?></span>
					<?php endif; ?>
					<code class="vanstr-carrier__slug"><?php echo esc_html( $slug ); ?></code>
				</span>
				<?php if ( Carriers::has_direct_link( $carrier['tracking_url'] ) ) : ?>
					<span class="vanstr-carrier__badge" title="<?php esc_attr_e( 'The tracking link opens this parcel directly: your customer does not have to type the number again.', 'vanquish-shipping-tracking-for-woocommerce' ); ?>"><?php esc_html_e( 'Direct link', 'vanquish-shipping-tracking-for-woocommerce' ); ?></span>
				<?php endif; ?>
			</span>
			<label class="vanstr-toggle vanstr-carrier__switch">
				<input type="checkbox" class="vanstr-carrier__toggle" value="<?php echo esc_attr( $slug ); ?>" aria-label="<?php echo esc_attr( sprintf( $toggle_label, $name ) ); ?>" <?php checked( (bool) $enabled ); ?> />
				<span class="vanstr-toggle__slider" aria-hidden="true"></span>
			</label>
		</div>
		<?php
	}

	/**
	 * The first $length characters of a word, multibyte-safe.
	 *
	 * @param string $word   Word.
	 * @param int    $length Characters to keep.
	 * @return string
	 */
	private static function head( $word, $length ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $word, 0, $length, 'UTF-8' ) : substr( $word, 0, $length );
	}

	/**
	 * Lowercase, multibyte-safe, for the search index.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}
}

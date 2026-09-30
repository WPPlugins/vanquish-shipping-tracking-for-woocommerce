<?php
/**
 * The carrier dropdown of the order screen.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\CustomCompanies;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * One carrier dropdown, shared by the main shipment and the additional ones.
 *
 * It offers the custom companies and the enabled carriers, like before, plus
 * ONE more option whenever the order already holds a carrier that is not among
 * them. Without it the dropdown had nothing to select, fell back to
 * "— Select a carrier —", and the next Update of the order — pressed to change
 * its status, say — saved that empty value and wiped the carrier. It happened to
 * any order whose carrier was switched off later in the grid, or came from a CSV
 * or an integration with a carrier the shop never enabled.
 */
class CarrierSelect {

	/**
	 * Print the dropdown.
	 *
	 * @param string $name     Field name.
	 * @param string $selected Carrier id to select (slug or custom company id).
	 * @param string $id       Element id ('' for none).
	 * @return void
	 */
	public static function render( $name, $selected, $id = '' ) {
		$selected = (string) $selected;
		$custom   = ( new CustomCompanies() )->get_all();
		$carriers = new Carriers();
		$enabled  = $carriers->get_enabled();
		$kept     = self::kept_option( $selected, $custom, $enabled, $carriers );
		?>
		<select <?php echo '' !== $id ? 'id="' . esc_attr( $id ) . '" ' : ''; ?>name="<?php echo esc_attr( $name ); ?>" class="wc-enhanced-select" style="width:100%;max-width:340px;">
			<option value=""><?php esc_html_e( '— Select a carrier —', 'vanquish-shipping-tracking-for-woocommerce' ); ?></option>
			<?php if ( null !== $kept ) : ?>
				<optgroup label="<?php esc_attr_e( 'Saved on this order', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
					<option value="<?php echo esc_attr( $selected ); ?>" selected="selected"><?php echo esc_html( $kept ); ?></option>
				</optgroup>
			<?php endif; ?>
			<?php if ( ! empty( $custom ) ) : ?>
				<optgroup label="<?php esc_attr_e( 'Custom companies', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
					<?php foreach ( $custom as $company_id => $company ) : ?>
						<?php
						if ( empty( $company['name'] ) ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $company_id ); ?>" <?php selected( $selected, (string) $company_id ); ?>><?php echo esc_html( $company['name'] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
			<?php endif; ?>
			<optgroup label="<?php esc_attr_e( 'Carriers', 'vanquish-shipping-tracking-for-woocommerce' ); ?>">
				<?php foreach ( $enabled as $slug => $carrier ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected, (string) $slug ); ?>><?php echo esc_html( $carrier['name'] ); ?></option>
				<?php endforeach; ?>
			</optgroup>
		</select>
		<?php
	}

	/**
	 * The label of the extra option for a carrier the lists do not offer, or
	 * null when no extra option is needed.
	 *
	 * @param string   $selected Carrier id to select.
	 * @param array    $custom   Custom companies, keyed by id.
	 * @param array    $enabled  Enabled carriers, keyed by slug.
	 * @param Carriers $carriers Carrier catalogue.
	 * @return string|null
	 */
	public static function kept_option( $selected, array $custom, array $enabled, Carriers $carriers ) {
		if ( '' === $selected ) {
			return null;
		}

		if ( isset( $enabled[ $selected ] ) ) {
			return null;
		}

		if ( isset( $custom[ $selected ] ) && ! empty( $custom[ $selected ]['name'] ) ) {
			return null;
		}

		// A carrier of the catalogue the shop has not enabled: its real name.
		$carrier = $carriers->get( $selected );

		if ( null !== $carrier ) {
			return (string) $carrier['name'];
		}

		// A value we cannot name — a carrier no longer in the catalogue, a
		// deleted custom company, a code an import kept as it came. Shown as it
		// is stored, so that saving the order keeps it rather than erasing it.
		return $selected;
	}
}

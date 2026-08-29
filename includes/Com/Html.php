<?php
/**
 * Small admin UI helpers.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Reusable bits of admin markup.
 */
class Html {

	/**
	 * A toggle switch.
	 *
	 * It is a real checkbox underneath, only styled differently: the form submits
	 * exactly as before, and it stays keyboard operable and readable by screen
	 * readers. Replacing it with a JS-driven widget would lose all of that.
	 *
	 * @param string $name    Field name.
	 * @param bool   $checked Whether it is on.
	 * @param string $label   Text shown next to it.
	 * @param string $value   Submitted value.
	 * @return void
	 */
	public static function toggle( $name, $checked, $label = '', $value = '1', $input_class = '' ) {
		?>
		<label class="vanstr-toggle">
			<input
				type="checkbox"
				name="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				<?php echo '' !== $input_class ? 'class="' . esc_attr( $input_class ) . '" ' : ''; ?>
				<?php checked( (bool) $checked ); ?> />
			<span class="vanstr-toggle__slider" aria-hidden="true"></span>
			<?php if ( '' !== $label ) : ?>
				<span class="vanstr-toggle__label"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
		</label>
		<?php
	}

	/**
	 * A translatable text input: a single field on a monolingual site, or one field
	 * per active language (each with its flag/code) on a multilingual one, so the
	 * merchant fills every language on the same screen.
	 *
	 * @param string $base_name Base field name.
	 * @param mixed  $stored    Stored value (per-language array or a string).
	 * @param string $default   Default text (placeholder / mono fallback).
	 * @param array  $atts      Optional 'type' and 'class'.
	 * @return void
	 */
	public static function i18n_text( $base_name, $stored, $default = '', $atts = array() ) {
		$type  = isset( $atts['type'] ) ? $atts['type'] : 'text';
		$class = isset( $atts['class'] ) ? $atts['class'] : 'regular-text';

		foreach ( Locale::field_variants( $base_name, $stored, $default ) as $variant ) {
			echo '<p style="margin:0 0 6px;">';

			// Locale::badge() returns pre-escaped HTML.
			echo Locale::badge( $variant ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			printf(
				'<input type="%1$s" name="%2$s" value="%3$s" placeholder="%4$s" class="%5$s" />',
				esc_attr( $type ),
				esc_attr( $variant['name'] ),
				esc_attr( $variant['value'] ),
				esc_attr( $variant['placeholder'] ),
				esc_attr( $class )
			);

			echo '</p>';
		}
	}

	/**
	 * A translatable textarea, single or one per language (see i18n_text()).
	 *
	 * @param string $base_name Base field name.
	 * @param mixed  $stored    Stored value.
	 * @param string $default   Default text.
	 * @param array  $atts      Optional 'rows' and 'class'.
	 * @return void
	 */
	public static function i18n_textarea( $base_name, $stored, $default = '', $atts = array() ) {
		$rows  = isset( $atts['rows'] ) ? (int) $atts['rows'] : 2;
		$class = isset( $atts['class'] ) ? $atts['class'] : 'large-text';

		foreach ( Locale::field_variants( $base_name, $stored, $default ) as $variant ) {
			echo '<p style="margin:0 0 8px;">';

			$badge = Locale::badge( $variant );
			if ( '' !== $badge ) {
				echo '<span style="display:block;margin-bottom:2px;">' . $badge . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			printf(
				'<textarea name="%1$s" rows="%2$d" class="%3$s" placeholder="%4$s">%5$s</textarea>',
				esc_attr( $variant['name'] ),
				(int) $rows,
				esc_attr( $class ),
				esc_attr( $variant['placeholder'] ),
				esc_textarea( $variant['value'] )
			);

			echo '</p>';
		}
	}
}

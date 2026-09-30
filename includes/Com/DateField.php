<?php
/**
 * Admin date field.
 *
 * @package Vanquish\ShippingTracking\Com
 */

namespace Vanquish\ShippingTracking\Com;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * A date field that follows the site's own date settings.
 *
 * These fields used to be <input type="date">, which is a good default right up
 * until someone asks why the calendar shows 08/17/2026 and starts its weeks on
 * Sunday on a European shop. The answer is that a native date input is rendered
 * by the BROWSER: its display format and first weekday come from the operating
 * system locale, and nothing in the page — no attribute, no CSS, no PHP setting
 * — can change them. A plugin option for the format would have been an option
 * that does nothing.
 *
 * Everything this plugin PRINTS already goes through the site's date format, so
 * the fix is to stop being the exception: a text field driven by jQuery UI's
 * datepicker (bundled with WordPress, so no new dependency), taking its format
 * from Settings -> General -> Date Format and its first weekday from Week
 * Starts On.
 *
 * The value still travels as 'Y-m-d' in a hidden input, so the save paths never
 * see the localized text and did not have to change. What did change is trust:
 * the browser used to guarantee the format of what it submitted, and a plain
 * text field guarantees nothing — hence normalize(), which every caller applies
 * before storing.
 */
class DateField {

	/**
	 * Class on the visible input, used by assets/js/datepicker.js.
	 */
	const CSS_CLASS = 'vanstr-date';

	/**
	 * Class on the hidden input that carries the 'Y-m-d' value.
	 */
	const VALUE_CLASS = 'vanstr-date__value';

	/**
	 * Render the field: a visible formatted text input, plus the hidden input
	 * that is actually submitted.
	 *
	 * The two are siblings and the JS pairs them by position, so keep them
	 * adjacent — nothing may go between them.
	 *
	 * @param string $name  Name of the submitted (hidden) input.
	 * @param string $value Stored value, 'Y-m-d' or ''.
	 * @param array  $atts  Optional 'id' and 'placeholder' for the visible input.
	 * @return void
	 */
	public static function render( $name, $value, array $atts = array() ) {
		$iso = self::normalize( $value );
		$id  = isset( $atts['id'] ) ? $atts['id'] : '';

		printf(
			'<input type="text" class="%s" value="%s" autocomplete="off"%s%s />',
			esc_attr( self::CSS_CLASS ),
			esc_attr( self::display( $iso ) ),
			'' !== $id ? ' id="' . esc_attr( $id ) . '"' : '',
			isset( $atts['placeholder'] ) ? ' placeholder="' . esc_attr( $atts['placeholder'] ) . '"' : ''
		);

		printf(
			'<input type="hidden" class="%s" name="%s" value="%s" />',
			esc_attr( self::VALUE_CLASS ),
			esc_attr( $name ),
			esc_attr( $iso )
		);
	}

	/**
	 * A stored date rendered in the site's format ('' stays '').
	 *
	 * @param string $iso 'Y-m-d' or ''.
	 * @return string
	 */
	public static function display( $iso ) {
		$iso = self::normalize( $iso );

		if ( '' === $iso ) {
			return '';
		}

		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $iso, wp_timezone() );

		return $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp() ) : $iso;
	}

	/**
	 * Read a date the way a person or a spreadsheet writes it; return Y-m-d.
	 *
	 * Why this exists: until 1.1.0 the CSV import stored the dispatch date exactly
	 * as written, and everything after it assumed Y-m-d. "07/09/2026" - the 7th of
	 * September to a European warehouse - was then read the American way by
	 * strtotime() and printed as 9 July in the customer's email, while the order
	 * screen, which reads only Y-m-d, showed an empty field that erased the date
	 * on the next Update.
	 *
	 * The order cannot be read from the value ("07/09" is both), so the caller
	 * gives it - the same rule normalize() follows by refusing to guess. A
	 * four-digit year first is read as Y-m-d whatever the order, since it cannot
	 * be mistaken. Separators may be "/", "-" or "."; one-digit days and months
	 * and two-digit years are what spreadsheets write, so they pass; a time after
	 * the date is dropped. Anything else, or a day that does not exist (31/02),
	 * gives ''.
	 *
	 * @param string $value Date as written.
	 * @param string $order 'dmy', 'mdy' or 'ymd' (see orders()).
	 * @return string 'Y-m-d' or ''.
	 */
	public static function parse( $value, $order ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		// "07/09/2026 14:30", "2026-09-07T14:30:00": only the date matters.
		$parts = preg_split( '/[ T]/', $value );
		$value = (string) $parts[0];

		if ( 1 === preg_match( '#^([0-9]{4})[-/.]([0-9]{1,2})[-/.]([0-9]{1,2})$#', $value, $m ) ) {
			// A four-digit year first cannot be mistaken, whatever the order.
			$year  = (int) $m[1];
			$month = (int) $m[2];
			$day   = (int) $m[3];
		} elseif ( 'ymd' !== $order && 1 === preg_match( '#^([0-9]{1,2})[-/.]([0-9]{1,2})[-/.]([0-9]{4}|[0-9]{2})$#', $value, $m ) ) {
			$year = (int) $m[3];
			if ( $year < 100 ) {
				$year += 2000;
			}

			if ( 'mdy' === $order ) {
				$month = (int) $m[1];
				$day   = (int) $m[2];
			} else {
				$day   = (int) $m[1];
				$month = (int) $m[2];
			}
		} else {
			return '';
		}

		return checkdate( $month, $day, $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : '';
	}

	/**
	 * The date orders a CSV can use, with their labels.
	 *
	 * @return array 'dmy' | 'mdy' | 'ymd' => label.
	 */
	public static function orders() {
		return array(
			/* translators: a date pattern. Translate the letters (D day, M month, Y year) if your language uses others, but keep their order. */
			'dmy' => __( 'DD/MM/YYYY', 'vanquish-shipping-tracking-for-woocommerce' ),
			/* translators: a date pattern. Translate the letters (D day, M month, Y year) if your language uses others, but keep their order. */
			'mdy' => __( 'MM/DD/YYYY', 'vanquish-shipping-tracking-for-woocommerce' ),
			/* translators: a date pattern. Translate the letters (D day, M month, Y year) if your language uses others, but keep their order. */
			'ymd' => __( 'YYYY-MM-DD', 'vanquish-shipping-tracking-for-woocommerce' ),
		);
	}

	/**
	 * The order this site writes dates in: 'dmy', 'mdy' or 'ymd'.
	 *
	 * Read from Settings > General > Date Format: the first day, month or year
	 * letter wins. Weekday names are skipped ("l, F j, Y" is month first), and
	 * so are escaped characters, such as the literal words of a Spanish
	 * "j de F de Y". The default wherever a date's order cannot be read from the
	 * date itself.
	 *
	 * @return string
	 */
	public static function site_order() {
		$format = (string) get_option( 'date_format', 'Y-m-d' );
		$length = strlen( $format );

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $format[ $i ];

			if ( chr( 92 ) === $char ) {
				++$i; // Escaped: a literal character, not a date token.
				continue;
			}

			if ( false !== strpos( 'dj', $char ) ) {
				return 'dmy';
			}

			if ( false !== strpos( 'mnFM', $char ) ) {
				return 'mdy';
			}

			if ( false !== strpos( 'Yyo', $char ) ) {
				return 'ymd';
			}
		}

		return 'dmy';
	}

	/**
	 * A stored date as Y-m-d, repairing the ones earlier imports saved as written.
	 *
	 * Until 1.1.0 the CSV import stored the dispatch date exactly as it appeared
	 * in the file. Those values are read here in the site's own date order - the
	 * only sensible guess for "07/09/2026" - so the order screen can show them
	 * again and the customer's email stops printing the American reading. The
	 * next save of the order writes the repaired value for good.
	 *
	 * @param string $value Stored value.
	 * @return string Y-m-d, or '' when it is not a date at all.
	 */
	public static function repair( $value ) {
		$iso = self::normalize( $value );

		return '' !== $iso ? $iso : self::parse( $value, self::site_order() );
	}

	/**
	 * Keep a valid 'Y-m-d' value, turn anything else into ''.
	 *
	 * Deliberately strict rather than clever: the visible field is free text
	 * now, and guessing what "03/04/2026" means would silently store the wrong
	 * day for half the world. An unparseable date is dropped, which is visible,
	 * instead of stored wrong, which is not.
	 *
	 * @param mixed $value Raw value.
	 * @return string 'Y-m-d' or ''.
	 */
	public static function normalize( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );

		return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/**
	 * Translate a PHP date format into a jQuery UI datepicker one.
	 *
	 * The two spell the same things differently — PHP 'Y' is a four digit year,
	 * jQuery UI writes that 'yy' — so the site's format has to be converted
	 * rather than handed over as it is.
	 *
	 * Tokens jQuery UI has no equivalent for (the ordinal suffix in 'jS F Y',
	 * ISO week numbers, day of year) are dropped rather than printed literally,
	 * which is the lesser evil: a missing suffix still reads as a date, a stray
	 * "S" in the middle of one does not.
	 *
	 * @param string $php_format A PHP date() format.
	 * @return string
	 */
	public static function js_format( $php_format ) {
		$map = array(
			'd' => 'dd',   // 01-31
			'j' => 'd',    // 1-31
			'D' => 'D',    // Mon
			'l' => 'DD',   // Monday
			'm' => 'mm',   // 01-12
			'n' => 'm',    // 1-12
			'M' => 'M',    // Jan
			'F' => 'MM',   // January
			'Y' => 'yy',   // 2026
			'y' => 'y',    // 26
		);

		$escape  = chr( 92 );
		$out     = '';
		$literal = '';
		$chars   = str_split( (string) $php_format );
		$length  = count( $chars );

		// Escaped characters are collected into a run and quoted together. One
		// pair of quotes each would break the common Spanish/Portuguese formats
		// ("j \d\e F \d\e Y"), because jQuery UI reads the '' between two
		// adjacent literals as an escaped apostrophe and prints d'e instead of de.
		$flush = function () use ( &$out, &$literal ) {
			if ( '' !== $literal ) {
				$out    .= "'" . str_replace( "'", "''", $literal ) . "'";
				$literal = '';
			}
		};

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $chars[ $i ];

			// In a PHP format that character escapes the next one, marking it as
			// a literal. jQuery UI marks literals by quoting them instead.
			if ( $escape === $char && $i + 1 < $length ) {
				$literal .= $chars[ ++$i ];
				continue;
			}

			if ( isset( $map[ $char ] ) ) {
				$flush();
				$out .= $map[ $char ];
				continue;
			}

			// Any other letter is a token jQuery UI cannot express: drop it.
			if ( ctype_alpha( $char ) ) {
				continue;
			}

			$flush();
			$out .= ( "'" === $char ) ? "''" : $char;
		}

		$flush();

		// A format made only of unsupported tokens would leave the picker with
		// nothing to print, so fall back to something unambiguous.
		return '' !== trim( $out, " '" ) ? $out : 'yy-mm-dd';
	}
}

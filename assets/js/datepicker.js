/**
 * Date fields that follow the site's own date settings.
 *
 * These used to be native <input type="date">, whose display format and first
 * weekday are decided by the browser's locale and cannot be influenced by the
 * page. A shop in Europe on a US-configured browser therefore got 08/17/2026
 * and weeks starting on Sunday, with no setting anywhere that could fix it.
 *
 * Each field is a pair: a visible text input showing the date in the site's
 * format, and the hidden input right after it carrying 'Y-m-d' — which is what
 * gets submitted, so nothing on the PHP side had to learn a new format.
 */
( function ( $ ) {
	'use strict';

	var settings = window.vanstrDatepicker || {};
	var ISO      = 'yy-mm-dd';

	/**
	 * The site's format, or ISO if it somehow did not make it here.
	 *
	 * @return {string} A jQuery UI date format.
	 */
	function format() {
		return settings.format || ISO;
	}

	/**
	 * Parse without throwing.
	 *
	 * @param {string} value  The text to read.
	 * @param {string} layout The format it should be in.
	 * @return {Date|null} The date, or null when it does not parse.
	 */
	function parse( value, layout ) {
		if ( ! value ) {
			return null;
		}

		try {
			return $.datepicker.parseDate( layout, value );
		} catch ( e ) {
			return null;
		}
	}

	/**
	 * Bring the hidden value in line with what is actually typed in the box.
	 *
	 * jQuery UI writes the alt field when a date is PICKED and never when the
	 * text is edited by hand, so without this, emptying the box would leave the
	 * previous date stored and the merchant would think they had cleared it.
	 *
	 * @param {jQuery} $visible The text input.
	 * @param {jQuery} $value   The hidden input.
	 * @return {void}
	 */
	function sync( $visible, $value ) {
		var typed = String( $visible.val() || '' ).trim();

		if ( '' === typed ) {
			$value.val( '' );
			return;
		}

		var date = parse( typed, format() );

		if ( date ) {
			$value.val( $.datepicker.formatDate( ISO, date ) );
			return;
		}

		// Not a date this format can express. Show what is actually stored
		// again rather than saving something we cannot read back.
		var stored = parse( $value.val(), ISO );
		$visible.val( stored ? $.datepicker.formatDate( format(), stored ) : '' );

		if ( ! stored ) {
			$value.val( '' );
		}
	}

	/**
	 * Turn every date field in the given context into a picker.
	 *
	 * Exposed as window.vanstrInitDatepickers so the screens that build rows
	 * with JavaScript can initialise the ones they add.
	 *
	 * @param {Element|jQuery} [context] Where to look; the document by default.
	 * @return {void}
	 */
	function init( context ) {
		$( context || document ).find( '.vanstr-date' ).each( function () {
			var $visible = $( this );

			if ( $visible.data( 'vanstrDate' ) ) {
				return;
			}

			$visible.data( 'vanstrDate', true );

			var $value = $visible.next( '.vanstr-date__value' );

			$visible.datepicker( {
				dateFormat: format(),
				altField: $value,
				altFormat: ISO,
				firstDay: parseInt( settings.firstDay, 10 ) || 0,
				changeMonth: true,
				changeYear: true
			} );

			// 'change' covers both routes: picking a date fires it, and so does
			// leaving the box after typing in it.
			$visible.on( 'change', function () {
				sync( $visible, $value );
			} );
		} );
	}

	$( function () {
		init();
	} );

	window.vanstrInitDatepickers = init;
}( jQuery ) );

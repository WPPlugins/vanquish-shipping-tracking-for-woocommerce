/**
 * Custom companies table: add and remove rows.
 *
 * Removing a row only takes the row out of the form; the deletion is applied
 * when the settings are saved (a stored company whose row is no longer submitted
 * is deleted server-side).
 */
( function ( $ ) {
	'use strict';

	$( function () {
		// Searchable multi-select for the enabled-carriers list (selectWoo ships
		// with WooCommerce; fall back to select2, or leave the plain select).
		var $sel = $( '.vanstr-enhanced-select' );
		if ( $.fn.selectWoo ) {
			$sel.selectWoo();
		} else if ( $.fn.select2 ) {
			$sel.select2();
		}

		var $table = $( '#vanstr-custom-companies' );

		if ( ! $table.length ) {
			return;
		}

		var nextIndex = parseInt( $table.data( 'next-index' ), 10 ) || 0;

		$( '#vanstr-add-company' ).on( 'click', function ( event ) {
			event.preventDefault();

			var markup = $( '#vanstr-company-row-template' ).html();

			if ( ! markup ) {
				return;
			}

			markup = markup.replace( /__INDEX__/g, 'new_' + nextIndex );
			nextIndex++;

			$table.find( 'tbody' ).append( markup );
			$table.find( 'tbody tr:last-child input[type="text"]' ).first().trigger( 'focus' );
		} );

		$table.on( 'click', '.vanstr-remove-company', function ( event ) {
			event.preventDefault();
			$( this ).closest( 'tr' ).remove();
		} );
	} );
}( jQuery ) );

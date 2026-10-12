/**
 * The "Shipping tracking" box of the order screen.
 *
 * Nothing in the box is saved on its own: its fields travel with the order form
 * and are written when the merchant clicks Update. The box says so in a quiet
 * line; this script makes the line a warning as soon as something in the box
 * has been touched, which is the moment it matters.
 *
 * Premium scripts that change the box without a field event (adding or
 * removing a parcel) fire "vanstr-dirty" on it.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $box = $( '.vanstr-box' );

		$box.on( 'input change vanstr-dirty', function () {
			$box.addClass( 'is-dirty' );
		} );
	} );
}( jQuery ) );

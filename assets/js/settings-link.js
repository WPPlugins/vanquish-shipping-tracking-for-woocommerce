/**
 * Settings > Tracking link: show where the links would go for the choice being
 * tried, before it is saved.
 *
 * The page already holds every variant (see SettingsPage::render_tracking_link),
 * drawn for the saved choice. This only shows and hides them.
 */
( function () {
	'use strict';

	var box = document.querySelector( '.vanstr-linkopt' );

	if ( ! box ) {
		return;
	}

	var select = box.querySelector( 'select[name="vanstr_tracking_link_service"]' );

	function each( selector, callback ) {
		Array.prototype.forEach.call( box.querySelectorAll( selector ), callback );
	}

	function paint() {
		var checked = box.querySelector( 'input[name="vanstr_tracking_link_mode"]:checked' );
		var mode    = checked ? checked.value : 'carrier';
		var service = select ? select.value : '';

		box.setAttribute( 'data-mode', mode );
		box.setAttribute( 'data-service', service );

		each( '.vanstr-linkchoice', function ( choice ) {
			choice.classList.toggle( 'is-on', choice.querySelector( 'input' ).checked );
		} );

		each( '.vanstr-linksvc', function ( row ) {
			row.classList.toggle( 'is-off', 'carrier' === mode );
		} );

		// The same rule as UniversalTracker::replaces().
		each( '.vanstr-linkmap tr', function ( row ) {
			var universal = 'always' === mode || ( 'fallback' === mode && '1' !== row.getAttribute( 'data-direct' ) );

			Array.prototype.forEach.call( row.querySelectorAll( '.vanstr-linkmap__own' ), function ( own ) {
				own.hidden = universal;
			} );

			Array.prototype.forEach.call( row.querySelectorAll( '.vanstr-linkmap__uni' ), function ( uni ) {
				uni.hidden = ! universal || uni.getAttribute( 'data-service' ) !== service;
			} );
		} );

		each( '.vanstr-linkmap__sum [data-mode]', function ( line ) {
			var forService = line.getAttribute( 'data-service' );

			line.hidden = line.getAttribute( 'data-mode' ) !== mode || ( null !== forService && forService !== service );
		} );
	}

	box.addEventListener( 'change', paint );
	paint();
} )();

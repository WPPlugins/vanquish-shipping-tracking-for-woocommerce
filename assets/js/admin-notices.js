/**
 * The box naming another Vanquish plugin, and the review request (1.5.6).
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		if ( ! event.target.closest ) {
			return;
		}

		/*
		 * Closing the box that names another Vanquish plugin: for good, for this
		 * user. The box goes at once; the request only records it.
		 */
		var close = event.target.closest( '[data-vanstr-companion-close]' );

		if ( close && window.ajaxurl && window.fetch ) {
			var box = close.closest( '[data-vanstr-companion]' );

			if ( box ) {
				var body = new window.FormData();
				body.append( 'action', 'vanstr_dismiss_companion' );
				body.append( 'nonce', close.getAttribute( 'data-nonce' ) || '' );
				body.append( 'id', box.getAttribute( 'data-vanstr-companion' ) || '' );

				window.fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } );

				box.parentNode.removeChild( box );
			}

			return;
		}

		// The review opens in a new tab, which records the answer; the notice goes from this one.
		var review = event.target.closest( '[data-vanstr-review-close]' );

		if ( review ) {
			window.setTimeout( function () {
				var notice = review.closest( '[data-vanstr-review]' );

				if ( notice ) {
					notice.parentNode.removeChild( notice );
				}
			}, 0 );
		}
	} );
}() );

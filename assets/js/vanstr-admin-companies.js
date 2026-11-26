/**
 * Shipping companies page: the carriers grid and the custom companies table.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		// Searchable default-carrier dropdown (selectWoo ships with WooCommerce;
		// fall back to select2, or leave the plain select).
		var $sel = $( '.vanstr-enhanced-select' );
		if ( $.fn.selectWoo ) {
			$sel.selectWoo();
		} else if ( $.fn.select2 ) {
			$sel.select2();
		}

		initCarriers();
		initCustomCompanies();
	} );

	/**
	 * The carriers grid.
	 *
	 * The switches on the cards have no name, so the browser never submits them.
	 * What the form submits is ONE hidden field, kept in step here: a form with
	 * a field per carrier could pass PHP's max_input_vars (1,000 by default) and
	 * lose part of the selection without an error. See
	 * CompaniesPage::enabled_from().
	 *
	 * Two views over the same cards: "mine" shows the carriers switched on, "all"
	 * the whole catalogue; the search box narrows either. A card switched off in
	 * "mine" stays on screen, dimmed, until the view is redrawn — vanishing under
	 * the pointer would be disorienting, and would make a slip of the mouse
	 * impossible to undo.
	 */
	function initCarriers() {
		var $box = $( '.vanstr-carriers' );

		if ( ! $box.length ) {
			return;
		}

		var $field     = $( '#vanstr-enabled-carriers-list' );
		var $search    = $box.find( '.vanstr-carriers__search' );
		var $enableAll = $box.find( '.vanstr-carriers__enable-results' );
		var $deselect  = $box.find( '.vanstr-carriers__deselect' );
		var $empty     = $box.find( '.vanstr-carriers__empty' );
		var $hint      = $box.find( '.vanstr-carriers__hint' );
		var $noResults = $box.find( '.vanstr-carriers__noresults' );
		var $mineCount = $box.find( '.vanstr-carriers__view[data-view="mine"] .vanstr-carriers__count' );
		var addTile    = $box.find( '.vanstr-carrier--add' ).get( 0 );

		// Plain objects in a plain array: redraw() walks all 1,662 cards on every
		// keystroke, and should not query the DOM to do it.
		var cards = $box.find( '.vanstr-carrier' ).not( '.vanstr-carrier--add' ).map( function () {
			return {
				el: this,
				toggle: this.querySelector( '.vanstr-carrier__toggle' ),
				text: this.getAttribute( 'data-search' ) || ''
			};
		} ).get();

		var view  = 'mine';
		var timer = null;

		function enabledSlugs() {
			var list = [];

			for ( var i = 0; i < cards.length; i++ ) {
				if ( cards[ i ].toggle.checked ) {
					list.push( cards[ i ].toggle.value );
				}
			}

			return list;
		}

		function sync() {
			var list = enabledSlugs();

			$field.val( list.join( ',' ) );
			$mineCount.text( list.length );
			$deselect.prop( 'hidden', 0 === list.length );
		}

		function redraw() {
			var query = String( $search.val() || '' ).trim().toLowerCase();
			var shown = 0;

			for ( var i = 0; i < cards.length; i++ ) {
				var card    = cards[ i ];
				var inView  = 'all' === view || card.toggle.checked;
				var matches = '' === query || -1 !== card.text.indexOf( query );
				var show    = inView && matches;

				card.el.hidden = ! show;

				if ( show ) {
					shown++;
				}
			}

			addTile.hidden = 'mine' !== view;

			var mine = enabledSlugs().length;

			$empty.prop( 'hidden', ! ( 'mine' === view && 0 === mine && '' === query ) );
			$noResults.prop( 'hidden', ! ( '' !== query && 0 === shown ) );
			$hint.prop( 'hidden', ! ( 'all' === view && '' === query ) );

			// Scoped by design: with no search it would switch on all 1,662, which
			// nobody wants and which is exactly the list a merchant came here to cut.
			$enableAll.prop( 'hidden', 'all' !== view );
			$enableAll.prop( 'disabled', '' === query || 0 === shown );
		}

		function setView( next ) {
			view = next;

			// The stylesheet dims switched-off cards only in "Your carriers".
			$box.toggleClass( 'is-view-all', 'all' === view );

			$box.find( '.vanstr-carriers__view' ).each( function () {
				var active = $( this ).data( 'view' ) === view;

				$( this ).toggleClass( 'is-active', active ).attr( 'aria-pressed', active ? 'true' : 'false' );
			} );

			redraw();
		}

		$box.on( 'change', '.vanstr-carrier__toggle', function () {
			$( this ).closest( '.vanstr-carrier' ).toggleClass( 'is-enabled', this.checked );
			sync();
		} );

		$box.on( 'click', '.vanstr-carriers__view', function () {
			setView( $( this ).data( 'view' ) );
		} );

		$( addTile ).on( 'click', function () {
			setView( 'all' );
			$search.trigger( 'focus' );
		} );

		$search.on( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( redraw, 120 );
		} );

		// Enter in the search box would otherwise submit the whole form.
		$search.on( 'keydown', function ( event ) {
			if ( 13 === event.which ) {
				event.preventDefault();
			}
		} );

		$enableAll.on( 'click', function () {
			for ( var i = 0; i < cards.length; i++ ) {
				if ( ! cards[ i ].el.hidden ) {
					cards[ i ].toggle.checked = true;
					cards[ i ].el.classList.add( 'is-enabled' );
				}
			}

			sync();
		} );

		$deselect.on( 'click', function () {
			for ( var i = 0; i < cards.length; i++ ) {
				cards[ i ].toggle.checked = false;
				cards[ i ].el.classList.remove( 'is-enabled' );
			}

			sync();
			redraw();
		} );

		sync();
	}

	/**
	 * Custom companies table: add and remove rows.
	 *
	 * Removing a row only takes the row out of the form; the deletion is applied
	 * when the settings are saved (a stored company whose row is no longer
	 * submitted is deleted server-side).
	 */
	function initCustomCompanies() {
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
	}
}( jQuery ) );

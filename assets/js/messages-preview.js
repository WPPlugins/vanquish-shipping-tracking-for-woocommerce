/**
 * Messages page: tabs, languages, placeholder buttons, templates and the live
 * preview.
 *
 * The preview does not render anything itself. The server hands over the value
 * of every placeholder for two made-up parcels (vanstrMessages.html / .plain,
 * built by the same PHP that fills the real messages), and this script only
 * swaps the tags for them and applies the same line-break handling as the
 * server: wpautop for HTML, the render_plain() steps for plain text.
 *
 * It is drawn in a sandboxed iframe with no scripts allowed: the admin's styles
 * cannot leak into it, and nothing typed in the editor can run.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $page = $( '.vanstr-messages' );

		if ( ! $page.length || typeof vanstrMessages === 'undefined' ) {
			return;
		}

		var data   = vanstrMessages;
		var $field = $page.find( 'input[name="vanstr_messages_tab"]' );
		var timers = {};

		// Shown only from here on: without this script there are no tabs, no
		// buttons and no preview, just the two editors one after the other.
		$page.addClass( 'vanstr-js' );

		function escapeRegExp( text ) {
			return text.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
		}

		function escapeHtml( text ) {
			return String( text )
				.replace( /&/g, '&amp;' )
				.replace( /</g, '&lt;' )
				.replace( />/g, '&gt;' )
				.replace( /"/g, '&quot;' );
		}

		/**
		 * PHP's strtr() with an array: one pass, longest tag first, and a value
		 * is never searched again for tags.
		 */
		function substitute( text, map ) {
			var keys = Object.keys( map ).sort( function ( a, b ) {
				return b.length - a.length;
			} );

			if ( ! keys.length ) {
				return text;
			}

			var pattern = new RegExp( keys.map( escapeRegExp ).join( '|' ), 'g' );

			return text.replace( pattern, function ( tag ) {
				return map[ tag ];
			} );
		}

		function autop( text ) {
			if ( window.wp && wp.editor && typeof wp.editor.autop === 'function' ) {
				return wp.editor.autop( text );
			}

			if ( window.switchEditors && typeof window.switchEditors.wpautop === 'function' ) {
				return window.switchEditors.wpautop( text );
			}

			return text.replace( /\n/g, '<br>' );
		}

		function removep( text ) {
			if ( window.wp && wp.editor && typeof wp.editor.removep === 'function' ) {
				return wp.editor.removep( text );
			}

			return text;
		}

		/** Messages::render_plain(), step by step. */
		function toPlain( text, map ) {
			var out = substitute( text, map );

			out = out.replace( /<br\s*\/?>\r?\n?/gi, '\n' );
			out = out.replace( /<\/p\s*>/gi, '\n\n' );

			// DOMParser, not innerHTML: a parsed document runs no handlers and
			// loads no images, whatever the message contains.
			out = new DOMParser().parseFromString( out, 'text/html' ).body.textContent || '';

			return out.trim();
		}

		// ---- editors -------------------------------------------------------

		function editorFor( id ) {
			var editor = window.tinymce && window.tinymce.get( id );

			return editor && ! editor.isHidden() ? editor : null;
		}

		/**
		 * The message as it would be saved. The Visual tab holds it with <p>
		 * tags, which WordPress strips when it writes the field back: strip them
		 * the same way, or the plain-text preview would show extra blank lines.
		 */
		function source( id ) {
			var editor = editorFor( id );

			if ( editor ) {
				return removep( editor.getContent() );
			}

			var area = document.getElementById( id );

			return area ? area.value : '';
		}

		/** The editor the preview follows: the last one used (one per language). */
		function activeId( $panel ) {
			var id = $panel.data( 'active' );

			if ( id && document.getElementById( id ) ) {
				return id;
			}

			return $panel.find( 'textarea.wp-editor-area' ).first().attr( 'id' );
		}

		// ---- preview -------------------------------------------------------

		function orderDocument( body ) {
			return '<!doctype html><html><head><meta charset="utf-8"><base target="_blank"><style>' +
				'body{margin:0;padding:18px 20px 20px;background:#fff;color:#2c3338;font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;}' +
				'h2{margin:0 0 12px;font-size:20px;line-height:1.3;}' +
				'a{color:#2271b1;}p{margin:0 0 1em;}img{max-width:100%;}.parcel+.parcel{margin-top:1.4em;}' +
				'.bar{height:9px;margin:0 0 9px;border-radius:5px;background:#eceef0;}' +
				'</style></head><body>' +
				'<div class="bar" style="width:72%"></div><div class="bar" style="width:46%;margin-bottom:22px"></div>' +
				'<h2>' + escapeHtml( data.i18n.heading ) + '</h2>' +
				'<div>' + body + '</div>' +
				'</body></html>';
		}

		function emailDocument( body ) {
			var c = data.email;

			return '<!doctype html><html><head><meta charset="utf-8"><base target="_blank"><style>' +
				'body{margin:0;padding:18px 12px;background:' + c.background + ';color:' + c.text + ';font:14px/1.5 "Helvetica Neue",Helvetica,Roboto,Arial,sans-serif;}' +
				'.mail{max-width:600px;margin:0 auto;border:1px solid #dedede;border-radius:3px;overflow:hidden;background:' + c.body + ';}' +
				'.head{padding:22px 26px;background:' + c.base + ';color:' + c.baseText + ';font-size:22px;font-weight:300;line-height:1.2;}' +
				'.content{padding:26px;}' +
				'h2{margin:0 0 12px;color:' + c.base + ';font-size:18px;line-height:1.3;}' +
				'a{color:' + c.base + ';}p{margin:0 0 1em;}' +
				// The bordered box of templates/emails/tracking.php.
				'.box{padding:18px 20px;border:1px solid #e5e5e5;border-radius:4px;}' +
				'.parcel+.parcel{margin-top:18px;padding-top:16px;border-top:1px solid #e5e5e5;}' +
				'.parcel>:last-child{margin-bottom:0;}' +
				'.bar{height:9px;margin:0 0 9px;border-radius:5px;background:rgba(0,0,0,.07);}' +
				'</style></head><body><div class="mail">' +
				'<div class="head">' + escapeHtml( data.site ) + '</div>' +
				'<div class="content">' +
				'<div class="bar" style="width:80%"></div><div class="bar" style="width:55%;margin-bottom:22px"></div>' +
				'<div class="box"><h2>' + escapeHtml( data.i18n.heading ) + '</h2>' +
				'<div>' + body + '</div></div>' +
				'<div class="bar" style="width:64%;margin-top:22px"></div>' +
				'</div></div></body></html>';
		}

		// Only the message: in a plain-text email the plugin prints no heading.
		function plainDocument( text, count ) {
			var parts = [];

			for ( var i = 0; i < count; i++ ) {
				parts.push( toPlain( text, data.plain[ i ] ) );
			}

			return '<!doctype html><html><head><meta charset="utf-8"><style>' +
				'body{margin:0;padding:18px 20px;background:#fff;color:#1d2327;}' +
				'pre{margin:0;white-space:pre-wrap;word-break:break-word;font:13px/1.6 Consolas,Monaco,monospace;}' +
				'</style></head><body><pre>' + escapeHtml( parts.join( '\n\n' ) ) + '</pre></body></html>';
		}

		/** The message once per parcel, as the real templates print it. */
		function parcels( text, count ) {
			var out = '';

			for ( var i = 0; i < count; i++ ) {
				out += '<div class="parcel">' + autop( substitute( text, data.html[ i ] ) ) + '</div>';
			}

			return out;
		}

		function refresh( $panel ) {
			var frame = $panel.find( '.vanstr-msg-preview__frame' ).get( 0 );

			if ( ! frame ) {
				return;
			}

			var text  = source( activeId( $panel ) );
			var count = 2 === parseInt( $panel.data( 'count' ), 10 ) ? 2 : 1;
			var html;

			if ( 'email' === $panel.data( 'kind' ) ) {
				html = 'plain' === $panel.data( 'format' ) ? plainDocument( text, count ) : emailDocument( parcels( text, count ) );
			} else {
				html = orderDocument( parcels( text, count ) );
			}

			frame.srcdoc = html;
		}

		function schedule( $panel ) {
			var kind = $panel.data( 'kind' );

			clearTimeout( timers[ kind ] );
			timers[ kind ] = setTimeout( function () {
				refresh( $panel );
			}, 150 );
		}

		// The frame follows its content, both ways; it is same-origin (srcdoc),
		// so the height can be read once it has loaded, logo included. The body,
		// not the document: the document is never shorter than the frame itself,
		// so it would let the frame grow but never shrink.
		function fit( frame ) {
			var doc = frame.contentDocument;

			if ( doc && doc.body ) {
				frame.style.height = Math.ceil( doc.body.getBoundingClientRect().height ) + 'px';
			}
		}

		var $frames = $page.find( '.vanstr-msg-preview__frame' );
		var resized;

		$frames.on( 'load', function () {
			fit( this );
		} );

		// A narrower frame wraps the text on more lines.
		$( window ).on( 'resize', function () {
			clearTimeout( resized );
			resized = setTimeout( function () {
				$frames.each( function () {
					fit( this );
				} );
			}, 150 );
		} );

		// ---- editors: follow every change ----------------------------------

		function bind( editor ) {
			if ( editor.vanstrBound ) {
				return;
			}

			var $panel = $( '#' + editor.id ).closest( '.vanstr-msg-panel' );

			if ( ! $panel.length ) {
				return;
			}

			editor.vanstrBound = true;

			editor.on( 'input change keyup undo redo SetContent ExecCommand', function () {
				schedule( $panel );
			} );
			editor.on( 'focus', function () {
				$panel.data( 'active', editor.id );
				schedule( $panel );
			} );
		}

		$( document ).on( 'tinymce-editor-init', function ( event, editor ) {
			bind( editor );
			schedule( $( '#' + editor.id ).closest( '.vanstr-msg-panel' ) );
		} );

		if ( window.tinymce && window.tinymce.editors ) {
			$.each( window.tinymce.editors, function ( index, editor ) {
				if ( editor.initialized ) {
					bind( editor );
				}
			} );
		}

		$page.on( 'input change', 'textarea.wp-editor-area', function () {
			schedule( $( this ).closest( '.vanstr-msg-panel' ) );
		} );

		$page.on( 'focus', 'textarea.wp-editor-area', function () {
			var $panel = $( this ).closest( '.vanstr-msg-panel' );

			$panel.data( 'active', this.id );
			schedule( $panel );
		} );

		// Visual <-> Text: the content moves from one to the other.
		$page.on( 'click', '.wp-switch-editor', function () {
			schedule( $( this ).closest( '.vanstr-msg-panel' ) );
		} );

		// ---- placeholder buttons -------------------------------------------

		$page.on( 'click', '.vanstr-ph', function () {
			var $panel = $( this ).closest( '.vanstr-msg-panel' );
			var id     = activeId( $panel );
			var tag    = String( $( this ).data( 'tag' ) );
			var editor = editorFor( id );

			if ( editor ) {
				editor.focus();
				editor.insertContent( tag );
			} else {
				var area  = document.getElementById( id );
				var start = area.selectionStart;
				var end   = area.selectionEnd;

				area.value = area.value.slice( 0, start ) + tag + area.value.slice( end );
				area.focus();
				area.selectionStart = area.selectionEnd = start + tag.length;
			}

			schedule( $panel );
		} );

		// ---- templates -------------------------------------------------------

		// A template is only a starting point: it replaces what is in the editor
		// (after asking, when there is something to lose) and from then on it is
		// the merchant's own text. In the Visual tab it goes in as one undo step.
		$page.on( 'click', '.vanstr-template', function () {
			var $panel   = $( this ).closest( '.vanstr-msg-panel' );
			var id       = activeId( $panel );
			var template = ( ( data.templates || {} )[ $panel.data( 'kind' ) ] || [] )[ parseInt( $( this ).data( 'index' ), 10 ) ];
			var current  = String( source( id ) ).trim();

			if ( 'string' !== typeof template || current === template ) {
				return;
			}

			if ( '' !== current && ! window.confirm( data.i18n.replace ) ) {
				return;
			}

			var editor = editorFor( id );

			if ( editor ) {
				editor.undoManager.transact( function () {
					editor.setContent( autop( template ) );
				} );
				editor.focus();
			} else {
				document.getElementById( id ).value = template;
			}

			schedule( $panel );
		} );

		// ---- languages -------------------------------------------------------

		// One editor at a time, the others a click away. They are all in the form
		// either way, so a language that was never opened is still saved.
		$page.on( 'click', '.vanstr-lang-tabs .button', function () {
			var $button = $( this );
			var $panel  = $button.closest( '.vanstr-msg-panel' );
			var id      = String( $button.data( 'editor' ) );

			$button.siblings().removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
			$button.addClass( 'is-active' ).attr( 'aria-selected', 'true' );

			$panel.find( '.vanstr-lang-pane' ).each( function () {
				$( this ).toggleClass( 'is-hidden', String( $( this ).data( 'editor' ) ) !== id );
			} );

			$panel.data( 'active', id );
			refresh( $panel );
		} );

		// ---- preview switches: email format, parcels, width --------------------

		$page.on( 'click', '.vanstr-msg-preview .vanstr-segmented .button', function () {
			var $button = $( this );
			var $panel  = $button.closest( '.vanstr-msg-panel' );
			var set     = String( $button.data( 'set' ) );

			$button.siblings().removeClass( 'is-active' ).attr( 'aria-pressed', 'false' );
			$button.addClass( 'is-active' ).attr( 'aria-pressed', 'true' );
			$panel.data( set, $button.data( 'value' ) );

			if ( 'width' === set ) {
				// A phone-wide frame: same content, wrapped on more lines.
				var $frame = $panel.find( '.vanstr-msg-preview__frame' );

				$frame.toggleClass( 'is-mobile', 'mobile' === $button.data( 'value' ) );
				fit( $frame.get( 0 ) );
				return;
			}

			refresh( $panel );
		} );

		// ---- tabs ------------------------------------------------------------

		var $tabs = $page.find( '.vanstr-messages-tabs .nav-tab' );

		function show( kind ) {
			$tabs.each( function () {
				var on = $( this ).data( 'panel' ) === kind;

				$( this ).toggleClass( 'nav-tab-active', on ).attr( 'aria-selected', on ? 'true' : 'false' );
			} );

			$page.find( '.vanstr-msg-panel' ).each( function () {
				$( this ).toggleClass( 'is-hidden', $( this ).data( 'kind' ) !== kind );
			} );

			// Saved with the form, so the page reopens on the same tab.
			$field.val( kind );

			refresh( $page.find( '.vanstr-msg-panel[data-kind="' + kind + '"]' ) );
		}

		$tabs.on( 'click', function ( event ) {
			event.preventDefault();
			show( $( this ).data( 'panel' ) );
		} );

		$page.find( '.vanstr-msg-panel' ).each( function () {
			refresh( $( this ) );
		} );
	} );
}( jQuery ) );

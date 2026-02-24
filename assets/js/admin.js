/**
 * Google News Sitemap — Admin JavaScript
 *
 * - Warns the user before navigating away with unsaved settings changes.
 * - Toggles the IndexNow key fields when the checkbox is toggled.
 * - Generates a random IndexNow API key.
 * - Copies the IndexNow key to clipboard.
 * - Fires manual pings from the post meta box.
 *
 * Strings and data are supplied via wp_localize_script (gnsAdmin object).
 *
 * @package GoogleNewsSitemap
 */

/* global gnsAdmin, jQuery */

( function ( $, config ) {
	'use strict';

	// ── Unsaved-changes guard ───────────────────────────────────────────────
	$( function () {
		var form         = $( '#gns-settings-form' );
		var isSubmitting = false;

		if ( ! form.length ) {
			return;
		}

		form.data( 'initial-state', form.serialize() );

		form.on( 'submit', function () {
			isSubmitting = true;
		} );

		$( window ).on( 'beforeunload', function ( event ) {
			if ( ! isSubmitting && form.serialize() !== form.data( 'initial-state' ) ) {
				event.preventDefault();
				return config.unsavedChanges;
			}
		} );
	} );

	// ── IndexNow: show/hide key fields when checkbox toggled ────────────────
	$( function () {
		var $checkbox = $( '#gns_ping_indexnow' );
		var $wrap     = $( '#gns-indexnow-key-wrap' );

		if ( ! $checkbox.length ) {
			return;
		}

		$checkbox.on( 'change', function () {
			if ( this.checked ) {
				$wrap.slideDown( 160 );
			} else {
				$wrap.slideUp( 160 );
			}
		} );
	} );

	// ── IndexNow: generate a random API key ─────────────────────────────────
	$( function () {
		$( '#gns-generate-indexnow-key' ).on( 'click', function () {
			var key    = generateKey();
			var $input = $( '#gns_ping_indexnow_key' );
			$input.val( key );
			$( '#gns-copy-indexnow-key' ).prop( 'disabled', false );
			$input.trigger( 'focus' );
		} );

		function generateKey() {
			var arr  = new Uint8Array( 16 );
			( window.crypto || window.msCrypto ).getRandomValues( arr );
			return Array.from( arr ).map( function ( b ) {
				return b.toString( 16 ).padStart( 2, '0' );
			} ).join( '' );
		}
	} );

	// ── IndexNow: copy key to clipboard ─────────────────────────────────────
	$( function () {
		$( '#gns-copy-indexnow-key' ).on( 'click', function () {
			var $btn   = $( this );
			var $input = $( '#gns_ping_indexnow_key' );
			var val    = $input.val();

			if ( ! val ) {
				return;
			}

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( val ).then( function () {
					flashButton( $btn, config.copied );
				} );
			} else {
				// Fallback for older browsers.
				$input.select();
				document.execCommand( 'copy' );
				flashButton( $btn, config.copied );
			}
		} );

		function flashButton( $btn, label ) {
			var original = $btn.text();
			$btn.text( label );
			setTimeout( function () {
				$btn.text( original );
			}, 1600 );
		}
	} );

	// ── Schema type: highlight selected radio option ─────────────────────────
	$( function () {
		function updateTypeSelection() {
			$( '.gns-type-option' ).each( function () {
				var selected = $( this ).find( 'input[type="radio"]' ).is( ':checked' );
				$( this ).toggleClass( 'gns-type-option--selected', selected );
			} );
		}

		$( '.gns-type-option input[type="radio"]' ).on( 'change', updateTypeSelection );
	} );

	// ── Manual ping from post meta box ──────────────────────────────────────
	$( function () {
		$( document ).on( 'click', '.gns-manual-ping-btn', function () {
			var $btn      = $( this );
			var $feedback = $( '#gns-ping-feedback' );
			var postId    = $btn.data( 'post-id' );
			var nonce     = $btn.data( 'nonce' );

			$btn.prop( 'disabled', true ).text( config.pinging );
			$feedback.text( '' ).removeClass( 'gns-ping-ok gns-ping-err' );

			$.post(
				window.ajaxurl,
				{
					action:  'gns_manual_ping',
					post_id: postId,
					nonce:   nonce
				},
				function ( response ) {
					if ( response.success ) {
						$feedback.text( config.pinged ).addClass( 'gns-ping-ok' );
						// Update the "last pinged" line without a page reload.
						var now = new Date();
						var formatted = now.toLocaleDateString() + ' ' + now.toLocaleTimeString();
						$( '.gns-ping-last' )
							.removeClass( 'gns-ping-none' )
							.html( '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' + config.lastPinged + ': ' + formatted );
					} else {
						var msg = response.data && response.data.message ? response.data.message : config.pingFailed;
						$feedback.text( msg ).addClass( 'gns-ping-err' );
					}
				}
			).fail( function () {
				$feedback.text( config.pingFailed ).addClass( 'gns-ping-err' );
			} ).always( function () {
				$btn.prop( 'disabled', false ).text( config.pingNow );
			} );
		} );
	} );

}( jQuery, window.gnsAdmin || {} ) );

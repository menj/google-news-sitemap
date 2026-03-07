/**
 * Google News Sitemap — Admin JavaScript
 *
 * All event binding scoped to #gns-settings-form or .gns-root.
 * No global namespace pollution — everything lives inside the IIFE.
 *
 * Features:
 * - Unsaved-changes guard (beforeunload)
 * - Toggle switch visual sync on page load
 * - IndexNow key field show/hide
 * - IndexNow key generator (crypto.getRandomValues)
 * - Copy to clipboard (Clipboard API + execCommand fallback)
 * - Schema type radio card highlight
 * - Manual ping AJAX from post meta box
 *
 * Strings supplied via wp_localize_script (gnsAdmin).
 *
 * @package GoogleNewsSitemap
 */

/* global gnsAdmin, jQuery */

( function ( $, config ) {
	'use strict';

	// ── Unsaved-changes guard ───────────────────────────────────────────────
	$( function () {
		var $form        = $( '#gns-settings-form' );
		var isSubmitting = false;

		if ( ! $form.length ) {
			return;
		}

		$form.data( 'initial-state', $form.serialize() );

		$form.on( 'submit', function () {
			isSubmitting = true;
		} );

		$( window ).on( 'beforeunload', function ( event ) {
			if ( ! isSubmitting && $form.serialize() !== $form.data( 'initial-state' ) ) {
				event.preventDefault();
				return config.unsavedChanges;
			}
		} );
	} );

	// ── IndexNow: show/hide key fields ──────────────────────────────────────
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

	// ── IndexNow: generate a random key ────────────────────────────────────
	$( function () {
		$( '#gns-generate-indexnow-key' ).on( 'click', function () {
			var arr    = new Uint8Array( 16 );
			( window.crypto || window.msCrypto ).getRandomValues( arr );
			var key    = Array.from( arr ).map( function ( b ) {
				return b.toString( 16 ).padStart( 2, '0' );
			} ).join( '' );

			var $input = $( '#gns_ping_indexnow_key' );
			$input.val( key );
			$( '#gns-copy-indexnow-key' ).prop( 'disabled', false );
			$input.trigger( 'focus' );
		} );
	} );

	// ── IndexNow: copy key to clipboard ────────────────────────────────────
	$( function () {
		$( '#gns-copy-indexnow-key' ).on( 'click', function () {
			var $btn = $( this );
			var val  = $( '#gns_ping_indexnow_key' ).val();

			if ( ! val ) {
				return;
			}

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( val ).then( function () {
					flashBtn( $btn );
				} );
			} else {
				$( '#gns_ping_indexnow_key' ).select();
				document.execCommand( 'copy' );
				flashBtn( $btn );
			}
		} );

		function flashBtn( $btn ) {
			var orig = $btn.text();
			$btn.text( config.copied );
			setTimeout( function () { $btn.text( orig ); }, 1600 );
		}
	} );

	// ── Schema type: highlight selected radio card ──────────────────────────
	$( function () {
		function syncTypeCards() {
			$( '.gns-type-option' ).each( function () {
				$( this ).toggleClass(
					'gns-type-option--selected',
					$( this ).find( 'input[type="radio"]' ).is( ':checked' )
				);
			} );
		}

		// Sync on load (handles pre-selected value on page render).
		syncTypeCards();

		$( '.gns-type-option input[type="radio"]' ).on( 'change', syncTypeCards );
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
						var now       = new Date();
						var formatted = now.toLocaleDateString() + ' ' + now.toLocaleTimeString();
						$( '.gns-ping-last' )
							.removeClass( 'gns-ping-none' )
							.html(
								'<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' +
								config.lastPinged + ': ' + formatted
							);
					} else {
						var msg = response.data && response.data.message
							? response.data.message
							: config.pingFailed;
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


	// ── Feed validator ──────────────────────────────────────────────────────
	$( function () {
		var $btn      = $( '#gns-run-validator' );
		var $spinner  = $( '#gns-validator-spinner' );
		var $results  = $( '#gns-validator-results' );
		var $summary  = $( '#gns-validator-summary' );
		var $checklist = $( '#gns-checklist' );

		if ( ! $btn.length ) {
			return;
		}

		$btn.on( 'click', function () {
			$btn.prop( 'disabled', true ).find( '.dashicons' ).attr( 'class', 'dashicons dashicons-update-alt' );
			$btn.contents().filter( function () { return this.nodeType === 3; } ).last().replaceWith( ' ' + config.validating );
			$spinner.addClass( 'is-active' );
			$results.attr( 'hidden', true );

			$.post(
				config.ajaxUrl,
				{
					action: 'gns_run_validator',
					nonce:  config.validatorNonce
				},
				function ( response ) {
					if ( ! response.success ) {
						renderError( config.validatorError );
						return;
					}
					renderResults( response.data );
				}
			).fail( function () {
				renderError( config.validatorError );
			} ).always( function () {
				$btn.prop( 'disabled', false );
				$btn.find( '.dashicons' ).attr( 'class', 'dashicons dashicons-search' );
				$btn.contents().filter( function () { return this.nodeType === 3; } ).last().replaceWith( ' ' + config.validateFeed );
				$spinner.removeClass( 'is-active' );
			} );
		} );

		function renderResults( data ) {
			// Summary bar.
			var summaryClass = 'gns-validator-summary--' + data.status;
			var summaryText  = data.status === 'pass'
				? config.summaryLabels.passing
				: data.status === 'warn'
					? config.summaryLabels.warn
					: config.summaryLabels.fail;

			var urlLabel = config.summaryLabels.urls.replace( '%d', data.url_count );

			$summary
				.attr( 'class', 'gns-validator-summary ' + summaryClass )
				.html(
					'<span class="gns-validator-summary__status">' + summaryText + '</span>' +
					'<span class="gns-validator-summary__count">' + urlLabel + '</span>'
				);

			// Check rows.
			$checklist.empty();
			$.each( data.checks, function ( i, check ) {
				var icon = check.status === 'pass'
					? 'dashicons-yes-alt'
					: check.status === 'warn'
						? 'dashicons-warning'
						: 'dashicons-dismiss';

				var $row = $(
					'<div class="gns-check-row gns-check-row--' + check.status + '" role="listitem">' +
						'<span class="dashicons ' + icon + ' gns-check-row__icon" aria-hidden="true"></span>' +
						'<div class="gns-check-row__body">' +
							'<strong class="gns-check-row__label">' + check.label + '</strong>' +
							'<span class="gns-check-row__message">' + check.message + '</span>' +
						'</div>' +
						'<span class="gns-check-row__badge gns-check-row__badge--' + check.status + '">' + config.statusLabels[ check.status ] + '</span>' +
					'</div>'
				);
				$checklist.append( $row );
			} );

			$results.removeAttr( 'hidden' );
		}

		function renderError( message ) {
			$summary
				.attr( 'class', 'gns-validator-summary gns-validator-summary--fail' )
				.html( '<span class="gns-validator-summary__status">' + message + '</span>' );
			$checklist.empty();
			$results.removeAttr( 'hidden' );
		}
	} );


	// ── Ping log — clear button ────────────────────────────────────────────
	$( function () {
		var $btn = $( '#gns-clear-log' );
		if ( ! $btn.length ) { return; }

		$btn.on( 'click', function () {
			if ( ! window.confirm( config.clearLogConfirm ) ) { return; }

			var nonce = $btn.data( 'nonce' );
			$btn.prop( 'disabled', true ).text( config.clearing );

			$.post(
				config.ajaxUrl,
				{ action: 'gns_clear_ping_log', nonce: nonce },
				function ( response ) {
					if ( response.success ) {
						window.location.reload();
					} else {
						alert( config.clearLogError );
						$btn.prop( 'disabled', false ).text( config.clearLog );
					}
				}
			).fail( function () {
				alert( config.clearLogError );
				$btn.prop( 'disabled', false ).text( config.clearLog );
			} );
		} );
	} );

	// ── Embargo clear button ───────────────────────────────────────────────
	$( function () {
		var $input  = $( '#gns_embargo_until' );
		var $clear  = $( '#gns-embargo-clear' );
		var $status = $( '#gns-embargo-status' );

		if ( ! $input.length ) { return; }

		// Show/hide clear button as user types.
		$input.on( 'change input', function () {
			if ( $input.val() ) {
				$clear.show();
				$status.attr( 'class', 'gns-embargo-status gns-embargo-status--none' ).text( '' );
			} else {
				$clear.hide();
				$status.attr( 'class', 'gns-embargo-status gns-embargo-status--none' )
					.text( 'No embargo set.' );
			}
		} );

		// Clear button wipes the input.
		$clear.on( 'click', function () {
			$input.val( '' );
			$clear.hide();
			$status.attr( 'class', 'gns-embargo-status gns-embargo-status--none' )
				.text( 'No embargo set.' );
		} );
	} );

}( jQuery, window.gnsAdmin || {} ) );

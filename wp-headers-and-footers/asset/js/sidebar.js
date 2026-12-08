/**
 * Settings page sidebar: remembers which panels are open and sends the newsletter form.
 * Panels open and close without this file (native <details>); it only adds memory and the subscribe request.
 * Nothing is sent until an administrator submits the form (documented in readme.txt, External services).
 *
 * Strings come from wp_localize_script() as window.hnfSidebar.
 *
 * @since 3.2.1
 */
( function () {
	'use strict';

	// Bump the version suffix to reset everyone's saved panel state after a layout change.
	var STORAGE_KEY = 'hnf_sidebar_panels_v1';
	var ENDPOINT = 'https://wpbrigade.com/wpb-api/wpbrigade/v1/subscribe-to-mailchimp';
	var SUCCESS_HIDE_MS = 6000;
	// Gives up on the request after this long, so the button never stays disabled.
	var TIMEOUT_MS = 15000;
	// The browser's type="email" check accepts "abc@abc": also require a dot and a 2+ letter ending in the domain.
	var EMAIL_PATTERN = /^[^\s@]+@[^\s@.]+(?:\.[^\s@.]+)*\.[a-z]{2,}$/i;
	// Plain-text replies that are errors even though the endpoint sends HTTP 200.
	var ERROR_TEXT = /\b(valid email|invalid|error|failed|required)\b/i;

	var i18n = window.hnfSidebar || {};

	function text( key, fallback ) {
		return typeof i18n[ key ] === 'string' && i18n[ key ] ? i18n[ key ] : fallback;
	}

	/* Panel memory ---------------------------------------------------------- */

	function readSaved() {
		try {
			var saved = JSON.parse( window.localStorage.getItem( STORAGE_KEY ) || '{}' );
			return saved && typeof saved === 'object' ? saved : {};
		} catch ( e ) {
			// Storage blocked or corrupt: fall back to defaults.
			return {};
		}
	}

	function save( id, open ) {
		try {
			var saved = readSaved();
			saved[ id ] = open;
			window.localStorage.setItem( STORAGE_KEY, JSON.stringify( saved ) );
		} catch ( e ) {
			// Storage blocked: the panel still works, it just is not remembered.
		}
	}

	function initPanels( sidebar ) {
		var saved = readSaved();
		var panels = sidebar.querySelectorAll( 'details[data-panel]' );

		Array.prototype.forEach.call( panels, function ( panel ) {
			var id = panel.getAttribute( 'data-panel' );

			if ( typeof saved[ id ] === 'boolean' ) {
				panel.open = saved[ id ];
			}

			// Added after restoring, so restoring does not write back.
			panel.addEventListener( 'toggle', function () {
				save( id, panel.open );
			} );
		} );
	}

	/* Star keyboard navigation ----------------------------------------------- */

	// The five star links become one Tab stop. Arrows move between them (Left/Right flip in RTL),
	// Home/End jump to the ends, and Enter opens the focused link. Without this file each star is a normal link.
	function initStars( sidebar ) {
		var stars = Array.prototype.slice.call( sidebar.querySelectorAll( '.hnf-sidebar__star' ) );
		var steps = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };

		function focusStar( index ) {
			stars.forEach( function ( star, i ) {
				star.setAttribute( 'tabindex', i === index ? '0' : '-1' );
			} );
			stars[ index ].focus();
		}

		stars.forEach( function ( star, index ) {
			star.setAttribute( 'tabindex', 0 === index ? '0' : '-1' );

			star.addEventListener( 'keydown', function ( event ) {
				var next, step, isRtl;

				if ( 'Home' === event.key ) {
					next = 0;
				} else if ( 'End' === event.key ) {
					next = stars.length - 1;
				} else if ( steps[ event.key ] ) {
					isRtl = 'rtl' === window.getComputedStyle( star ).direction;
					step = isRtl && ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) ? -steps[ event.key ] : steps[ event.key ];
					next = ( index + step + stars.length ) % stars.length;
				} else {
					return;
				}

				event.preventDefault();
				focusStar( next );
			} );
		} );
	}

	/* Newsletter response (same handling as the RPT and UCMM sidebars) ------ */

	function statusType( code ) {
		if ( code >= 400 ) {
			return 'error';
		}
		if ( code >= 300 ) {
			return 'warning';
		}
		return 'success';
	}

	function extractField( body, field ) {
		var match = body.match( new RegExp( '"' + field + '"\\s*:\\s*"((?:\\\\.|[^"\\\\])*)"', 'i' ) );

		if ( match ) {
			return match[ 1 ].replace( /\\"/g, '"' ).replace( /\\\\/g, '\\' );
		}

		if ( 'status' === field ) {
			match = body.match( /"status"\s*:\s*(\d+)/i );
			if ( match ) {
				return Number( match[ 1 ] );
			}
		}

		return undefined;
	}

	// The raw body as a message, only if it is short plain text.
	// An HTML error page (502, proxy page) or a long dump returns '', so the form shows its own failure text.
	function plainMessage( body ) {
		return body.length <= 200 && ! /<[a-z!\/]/i.test( body ) ? body : '';
	}

	function parseResponse( bodyText, httpStatus ) {
		var body = ( bodyText || '' ).trim();
		var candidates, i, data, apiStatus, status, extracted, inner;

		if ( ! body ) {
			return { message: '', type: statusType( httpStatus ) };
		}

		candidates = [ body, '{' === body.charAt( 0 ) ? body : '{' + body + '}' ];

		for ( i = 0; i < candidates.length; i++ ) {
			try {
				data = JSON.parse( candidates[ i ] );
			} catch ( e ) {
				continue;
			}

			if ( typeof data === 'string' ) {
				// The endpoint can send the Mailchimp reply JSON-encoded twice, with HTTP 200 even for errors.
				// Use the inner reply only when it has a message or is an error; otherwise keep the old handling below.
				if ( '{' === data.trim().charAt( 0 ) ) {
					inner = parseResponse( data, httpStatus );
					if ( inner.message || 'error' === inner.type ) {
						return inner;
					}
				}
				// The endpoint's own checks reply with plain text and HTTP 200 (e.g. "Please enter a valid email address."):
				// show those as errors, not success.
				return { message: data, type: ERROR_TEXT.test( data ) ? 'error' : statusType( httpStatus ) };
			}

			if ( data && typeof data === 'object' ) {
				apiStatus = Number( data.status );
				status = isFinite( apiStatus ) && apiStatus > 0 ? apiStatus : httpStatus;
				return {
					message: data.detail || data.message || data.title || plainMessage( body ),
					type: statusType( status ),
				};
			}
		}

		extracted = extractField( body, 'status' );
		status = typeof extracted === 'number' && extracted > 0 ? extracted : httpStatus;

		return {
			message: extractField( body, 'detail' ) || extractField( body, 'message' ) || extractField( body, 'title' ) || plainMessage( body ),
			type: statusType( status ),
		};
	}

	/* Newsletter form -------------------------------------------------------- */

	function initNewsletter( form ) {
		var email = form.querySelector( 'input[name="email"]' );
		var name = form.querySelector( 'input[name="name"]' );
		var button = form.querySelector( 'button[type="submit"]' );
		var output = form.querySelector( '.hnf-sidebar__message' );
		var outputText = output ? output.querySelector( '.hnf-sidebar__message-text' ) : null;
		var dismiss = output ? output.querySelector( '.hnf-sidebar__message-dismiss' ) : null;
		var hideTimer = null;

		if ( ! email || ! button || ! output || ! outputText ) {
			return;
		}

		function hideMessage() {
			window.clearTimeout( hideTimer );
			output.hidden = true;
			outputText.textContent = '';
		}

		function showMessage( message, type ) {
			window.clearTimeout( hideTimer );
			output.className = 'hnf-sidebar__message hnf-sidebar__message--' + type;
			output.setAttribute( 'role', 'error' === type ? 'alert' : 'status' );
			outputText.textContent = message;
			output.hidden = false;

			// Only success hides itself; errors and warnings stay until dismissed.
			if ( 'success' === type ) {
				hideTimer = window.setTimeout( hideMessage, SUCCESS_HIDE_MS );
			}
		}

		if ( dismiss ) {
			dismiss.addEventListener( 'click', hideMessage );
		}

		email.addEventListener( 'input', function () {
			email.removeAttribute( 'aria-invalid' );
		} );

		form.addEventListener( 'submit', function ( event ) {
			var address = email.value.trim();
			var body, controller, timer;

			event.preventDefault();

			if ( ! address || ( email.validity && ! email.validity.valid ) || ! EMAIL_PATTERN.test( address ) ) {
				email.setAttribute( 'aria-invalid', 'true' );
				showMessage( text( 'invalidEmail', 'Please enter a valid email address.' ), 'error' );
				email.focus();
				return;
			}

			if ( ! window.fetch || ! window.URLSearchParams ) {
				showMessage( text( 'failed', 'Could not subscribe right now. Please try again later.' ), 'error' );
				return;
			}

			body = new window.URLSearchParams();
			body.append( 'subscriber_mail', address );
			body.append( 'name', name ? name.value.trim() : '' );
			body.append( 'plugin_name', 'hnf-free-plugin' );

			button.disabled = true;
			button.setAttribute( 'aria-busy', 'true' );
			hideMessage();

			controller = window.AbortController ? new window.AbortController() : null;
			timer = controller ? window.setTimeout( function () {
				controller.abort();
			}, TIMEOUT_MS ) : null;

			window.fetch( ENDPOINT, { method: 'POST', body: body, signal: controller ? controller.signal : undefined } )
				.then( function ( response ) {
					return response.text().then( function ( responseText ) {
						var parsed = parseResponse( responseText, response.status );

						// A failed HTTP response is never a success, even if the body claims status 200.
						if ( ! response.ok && 'success' === parsed.type ) {
							parsed.message = '';
						}
						return parsed;
					} );
				} )
				.then( function ( result ) {
					if ( ! result.message ) {
						throw new Error( 'empty' );
					}
					showMessage( result.message, result.type );
					if ( 'success' === result.type ) {
						email.value = '';
						if ( name ) {
							name.value = '';
						}
					}
				} )
				[ 'catch' ]( function () {
					showMessage( text( 'failed', 'Could not subscribe right now. Please try again later.' ), 'error' );
				} )
				.then( function () {
					window.clearTimeout( timer );
					button.disabled = false;
					button.removeAttribute( 'aria-busy' );
				} );
		} );
	}

	function init() {
		var sidebar = document.querySelector( '.hnf-sidebar' );
		var form;

		if ( ! sidebar ) {
			return;
		}

		initPanels( sidebar );
		initStars( sidebar );

		form = sidebar.querySelector( '.hnf-sidebar__newsletter' );
		if ( form ) {
			initNewsletter( form );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

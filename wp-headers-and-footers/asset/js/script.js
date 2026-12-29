(function ($) {
	'use strict';

	function refreshCodeEditors( $scope ) {
		( $scope || $( document ) ).find( '.CodeMirror' ).each( function () {
			if ( this.CodeMirror ) {
				this.CodeMirror.refresh();
			}
		} );
	}

	function initCodeEditors() {
		if ( typeof wp === 'undefined' || ! wp.codeEditor ) {
			return;
		}

		wp.codeEditor.initialize( $( '[id="wpheaderandfooter_basics[wp_header_textarea]"]' ) );
		wp.codeEditor.initialize( $( '[id="wpheaderandfooter_basics[wp_body_textarea]"]' ) );
		wp.codeEditor.initialize( $( '[id="wpheaderandfooter_basics[wp_footer_textarea]"]' ) );
		refreshCodeEditors( $( '#wpheaderandfooter_basics' ) );
	}

	function downloadLogFile(response) {
		if (globalThis.navigator.msSaveOrOpenBlob) {
			const blobObject = new Blob([response]);
			globalThis.navigator.msSaveBlob(blobObject, 'wp-headers-and-footers.txt');
			return;
		}

		$('<a />', {
			download: 'wp-headers-and-footers-log.txt',
			href: 'data:text/plain;charset=utf-8,' + encodeURIComponent(response),
		}).appendTo('body').on('click', function () {
			$(this).remove();
		})[0].click();
	}

	function onLogDownloadSuccess(response) {
		$('.log-file-spinner').hide();
		$('.log-file-text').show();
		downloadLogFile(response);
		setTimeout(function () {
			$('.log-file-text').fadeOut();
		}, 3000);
	}

	function autoDismissSettingsNotice() {
		var $notice = $('#setting-error-settings_updated');

		if (!$notice.length) {
			return;
		}

		// Show the notice next to the visible Save Changes button, so it appears with the sticky bar.
		var $submit = $('.hnf_submit:visible > p.submit').first();

		if ($submit.length) {
			$submit.append($notice.addClass('hnf-notice-placed'));
		} else {
			$notice.addClass('hnf-notice-top');
		}

		$notice.find('p, strong').first().text(wpheadersandfooters_log.settings_saved);

		setTimeout(function () {
			$notice.fadeOut(400, function () {
				$(this).remove();
			});
		}, 3000);
	}

	$(function () {
		// Init after tab is_show is applied (inline script also runs on ready).
		setTimeout( initCodeEditors, 0 );
	});

	/**
	 * Keep the scroll position when Save Changes reloads the page, so the settings do not jump back to the top.
	 */
	var SCROLL_KEY = 'hnfScrollY';

	function restoreScrollPosition() {
		var saved;

		try {
			saved = globalThis.sessionStorage.getItem(SCROLL_KEY);
			globalThis.sessionStorage.removeItem(SCROLL_KEY);
		} catch (e) {
			return;
		}

		if (saved === null || isNaN(parseInt(saved, 10))) {
			return;
		}

		globalThis.scrollTo(0, parseInt(saved, 10));
	}

	function rememberScrollPosition() {
		try {
			globalThis.sessionStorage.setItem(SCROLL_KEY, String(Math.round(globalThis.scrollY)));
		} catch (e) {
			// Storage unavailable: the page simply reloads at the top.
		}
	}

	/**
	 * Show a notice next to the Save Changes button (same look as the page-load notice).
	 */
	function showSaveNotice($form, message, type) {
		var $submit = $form.find('.hnf_submit > p.submit').first();

		$submit.find('.hnf-ajax-notice').remove();

		var $notice = $('<div class="notice is-dismissible hnf-notice-placed hnf-ajax-notice" role="status"></div>')
			.addClass('error' === type ? 'notice-error' : 'notice-success')
			.append($('<p></p>').text(message))
			.append('<button type="button" class="notice-dismiss"><span class="screen-reader-text">' + wpheadersandfooters_log.dismiss + '</span></button>');

		$notice.find('.notice-dismiss').on('click', function () {
			$notice.remove();
		});

		$submit.append($notice);

		setTimeout(function () {
			$notice.fadeOut(400, function () {
				$(this).remove();
			});
		}, 3000);
	}

	/**
	 * Save settings in the background: no page reload, so the scroll position, open tab and editor stay as they are.
	 * Falls back to the normal form submit if the request fails or for a factory reset (which must reload the fields).
	 */
	function initAjaxSave() {
		$('.hnf_submit').closest('form').on('submit', function (event) {
			var form = this;
			var $form = $(form);

			if ($form.data('hnfSubmitting') || typeof globalThis.fetch !== 'function' || typeof globalThis.FormData !== 'function') {
				rememberScrollPosition();
				return;
			}

			if ($form.find('[name$="[factory_reset_settings]"]:checked').length) {
				rememberScrollPosition();
				return;
			}

			event.preventDefault();

			// Copy the code editors back into their textareas.
			$form.find('.CodeMirror').each(function () {
				if (this.CodeMirror) {
					this.CodeMirror.save();
				}
			});

			var $button = $form.find('input[type="submit"]').first();
			$button.prop('disabled', true);

			// Read the attribute: the form has fields named "action" and "submit" that shadow form.action / form.submit().
			globalThis.fetch(form.getAttribute('action'), {
				method: 'POST',
				body: new FormData(form),
				credentials: 'same-origin',
			}).then(function (response) {
				if (!response.ok || response.url.indexOf('settings-updated=true') === -1) {
					throw new Error('save failed');
				}

				showSaveNotice($form, wpheadersandfooters_log.settings_saved, 'success');
			}).catch(function () {
				// Let the browser do a normal submit so the user still gets WordPress's own result or error page.
				rememberScrollPosition();
				$form.data('hnfSubmitting', true);
				globalThis.HTMLFormElement.prototype.submit.call(form);
			}).then(function () {
				$button.prop('disabled', false);
			});
		});
	}

	$(initAjaxSave);

	$(globalThis).on('load', function () {
		refreshCodeEditors( $( '#wpheaderandfooter_basics.is_show' ) );
		autoDismissSettingsNotice();
		restoreScrollPosition();

		$('#wpheaderandfooter_diagnostic_log-header').on('click', function (event) {
			event.preventDefault();
			$('#wpheaderandfooter_diagnostic_log-tab').trigger('click');
		});

		$('.wpheaderandfooter-log-file').on('click', function (event) {
			event.preventDefault();

			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wpheadersandfooters_log_download',
					security: wpheadersandfooters_log.help_nonce,
				},
				beforeSend: function () {
					$('.log-file-spinner').show();
				},
				success: onLogDownloadSuccess,
			});
		});
	});

	/**
	 * Sticky Save Changes bar: fallback for browsers without CSS scroll-state queries.
	 * Chrome/Edge 133+ style the stuck state in CSS alone; elsewhere an IntersectionObserver
	 * toggles the `is-stuck` class that the same styles also target.
	 */
	function initStickySubmitRow() {
		// Exit early if the browser natively supports CSS scroll-state queries.
		if ( globalThis.CSS && CSS.supports && CSS.supports( 'container-type', 'scroll-state' ) ) {
			return;
		}
		if ( typeof IntersectionObserver === 'undefined' ) {
			return;
		}

		document.querySelectorAll( '.hnf_submit, .wpheaderandfooter-log-download-wrap' ).forEach( function ( row ) {
			// Prevent duplicate observers if called more than once.
			if ( row.dataset.stickyInit ) {
				return;
			}
			row.dataset.stickyInit = 'true';

			// Create a zero-height sentinel right after the save row.
			const sentinel = document.createElement( 'span' );
			sentinel.style.display = 'block';
			sentinel.style.height = '1px';
			sentinel.style.marginTop = '-1px';
			sentinel.style.pointerEvents = 'none';
			sentinel.setAttribute( 'aria-hidden', 'true' );
			row.after( sentinel );

			const observer = new IntersectionObserver(
				function ( entries ) {
					const entry = entries[ 0 ];
					// Stuck when the sentinel is below the viewport's bottom edge.
					row.classList.toggle( 'is-stuck', ! entry.isIntersecting && entry.boundingClientRect.top > 0 );
				},
				{ threshold: [ 0 ] }
			);

			observer.observe( sentinel );
		} );
	}

	$( initStickySubmitRow );
})(jQuery);

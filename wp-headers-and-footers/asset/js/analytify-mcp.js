/**
 * Analytify MCP promotion: typing animation of the settings sidebar card. The notice has its own script.
 *
 * Plain ES5, no dependencies. Every string comes from the server-rendered markup,
 * so nothing needs to be localized here. Nothing moves under prefers-reduced-motion.
 */
(function () {
	'use strict';

	function reducedMotion() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	}

	function texts( root, selector ) {
		var nodes = root.querySelectorAll( selector );
		var list = [];
		for ( var k = 0; k < nodes.length; k++ ) {
			list.push( nodes[ k ].textContent.replace( /\|$/, '' ) );
		}
		return list;
	}

	/**
	 * Sidebar card: question typed, answering dots, then the answer.
	 *
	 * @param {HTMLElement} card The card element.
	 */
	function initCard( card ) {
		var questions = texts( card, '[data-mcp-q]' );
		var answers = texts( card, '[data-mcp-a]' );
		var qText = card.querySelector( '[data-mcp-q-text]' );
		var caret = card.querySelector( '[data-mcp-caret]' );
		var dots = card.querySelector( '[data-mcp-dots]' );
		var aText = card.querySelector( '[data-mcp-a-text]' );
		var count = Math.min( questions.length, answers.length );
		var i = 0, n = 0, tick = 0;

		if ( card.getAttribute( 'data-mcp-init' ) || ! qText || ! caret || ! dots || ! aText || ! count ) {
			return;
		}
		card.setAttribute( 'data-mcp-init', '1' );

		var dotNodes = dots.children;

		function renderDots() {
			for ( var d = 0; d < dotNodes.length; d++ ) {
				dotNodes[ d ].style.opacity = ( tick % 3 ) === d ? '1' : '0.35';
			}
		}

		function next() {
			i = ( i + 1 ) % count;
			n = 0;
			qText.textContent = '';
			caret.style.opacity = '1';
			dots.hidden = true;
			aText.hidden = true;
			type();
		}

		function type() {
			n++;
			qText.textContent = questions[ i ].slice( 0, n );
			if ( n < questions[ i ].length ) {
				window.setTimeout( type, 45 );
				return;
			}
			caret.style.opacity = '0';
			tick = 0;
			renderDots();
			dots.hidden = false;
			window.setTimeout( dotTick, 220 );
		}

		function dotTick() {
			tick++;
			if ( tick < 6 ) {
				renderDots();
				window.setTimeout( dotTick, 220 );
				return;
			}
			dots.hidden = true;
			aText.textContent = answers[ i ];
			aText.hidden = false;
			window.setTimeout( next, 4000 );
		}

		caret.style.opacity = '0';
		window.setTimeout( next, 2500 );
	}

	function init() {
		if ( reducedMotion() ) {
			return;
		}
		var cards = document.querySelectorAll( '[data-hnf-mcp-card]' );
		for ( var c = 0; c < cards.length; c++ ) {
			initCard( cards[ c ] );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}());

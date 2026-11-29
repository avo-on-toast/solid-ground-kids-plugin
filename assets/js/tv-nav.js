/**
 * TV remote / keyboard navigation.
 *
 * - Arrow keys move focus to the nearest button or card in that direction
 *   (smart-TV remotes send arrow keys from the D-pad).
 * - Enter / OK opens the focused card (native behaviour).
 * - The remote's Back key (and Backspace) goes to the page's Back link.
 *
 * Other scripts can claim a key first by calling event.preventDefault().
 */
( function () {
	'use strict';

	var SELECTOR = 'a[href], button:not([disabled]), [data-sgk-stage]';
	var DIRS = { ArrowLeft: 'left', ArrowRight: 'right', ArrowUp: 'up', ArrowDown: 'down', Left: 'left', Right: 'right', Up: 'up', Down: 'down' };
	var CODES = { 37: 'left', 38: 'up', 39: 'right', 40: 'down' };
	var BACK_CODES = { 461: true, 10009: true, 8: true }; // LG webOS, Samsung Tizen, Backspace.

	function isTyping( el ) {
		if ( ! el ) {
			return false;
		}
		var tag = el.tagName;
		return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
	}

	function visible( el ) {
		if ( el.closest( '#wpadminbar, [hidden]' ) ) {
			return false;
		}
		var r = el.getBoundingClientRect();
		return r.width > 0 && r.height > 0 && window.getComputedStyle( el ).visibility !== 'hidden';
	}

	function candidates() {
		return Array.prototype.filter.call( document.querySelectorAll( SELECTOR ), visible );
	}

	function start() {
		return document.querySelector( '[data-sgk-autofocus]' ) ||
			document.querySelector( '[data-sgk-card]' ) ||
			candidates()[ 0 ];
	}

	function focusEl( el ) {
		if ( ! el ) {
			return;
		}
		if ( ! el.hasAttribute( 'tabindex' ) && el.matches( '[data-sgk-stage]' ) ) {
			el.setAttribute( 'tabindex', '-1' );
		}
		el.focus( { preventScroll: true } );
		if ( el.scrollIntoView ) {
			el.scrollIntoView( { block: 'nearest', inline: 'nearest', behavior: 'smooth' } );
		}
	}

	/**
	 * Nearest candidate in a direction. Distance along the direction counts,
	 * sideways offset counts more, so focus moves in straight lines first.
	 */
	function nearest( from, dir ) {
		var a = from.getBoundingClientRect();
		var ax = a.left + a.width / 2;
		var ay = a.top + a.height / 2;
		var best = null;
		var bestScore = Infinity;

		candidates().forEach( function ( el ) {
			if ( el === from || el.contains( from ) || from.contains( el ) ) {
				return;
			}
			var b = el.getBoundingClientRect();
			var bx = b.left + b.width / 2;
			var by = b.top + b.height / 2;
			var main, cross;

			if ( dir === 'right' ) {
				if ( b.left < a.right - 2 && bx <= ax + 1 ) { return; }
				main = Math.max( 0, b.left - a.right ); cross = Math.abs( by - ay );
			} else if ( dir === 'left' ) {
				if ( b.right > a.left + 2 && bx >= ax - 1 ) { return; }
				main = Math.max( 0, a.left - b.right ); cross = Math.abs( by - ay );
			} else if ( dir === 'down' ) {
				if ( b.top < a.bottom - 2 && by <= ay + 1 ) { return; }
				main = Math.max( 0, b.top - a.bottom ); cross = Math.abs( bx - ax );
			} else {
				if ( b.bottom > a.top + 2 && by >= ay - 1 ) { return; }
				main = Math.max( 0, a.top - b.bottom ); cross = Math.abs( bx - ax );
			}

			var score = main + cross * 2;
			if ( score < bestScore ) {
				bestScore = score;
				best = el;
			}
		} );
		return best;
	}

	function exitFullscreen() {
		var fs = document.fullscreenElement || document.webkitFullscreenElement;
		if ( ! fs ) {
			return false;
		}
		( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
		return true;
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey ) {
			return;
		}
		var active = document.activeElement;

		// Back.
		if ( e.key === 'BrowserBack' || e.key === 'GoBack' || BACK_CODES[ e.keyCode ] ) {
			if ( isTyping( active ) ) {
				return;
			}
			e.preventDefault();
			if ( exitFullscreen() ) {
				return;
			}
			var back = document.querySelector( '[data-sgk-back]' );
			if ( back ) {
				window.location.href = back.href;
			}
			return;
		}

		var dir = DIRS[ e.key ] || CODES[ e.keyCode ];
		if ( ! dir || isTyping( active ) ) {
			return;
		}

		if ( ! active || active === document.body || ! active.matches( SELECTOR ) || ! visible( active ) ) {
			e.preventDefault();
			focusEl( start() );
			return;
		}

		var next = nearest( active, dir );
		if ( next ) {
			e.preventDefault();
			focusEl( next );
		}
	} );

	// Expose for the viewers.
	window.sgkNav = { focus: focusEl, start: start };
} )();

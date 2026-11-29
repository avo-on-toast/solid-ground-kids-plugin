/**
 * YouTube viewer: big Play / Start again / Full screen buttons that work
 * with a mouse, keyboard or TV remote. The iframe works on its own too, so
 * if YouTube's API can't load, YouTube's own controls still play the video.
 *
 * In full screen: OK / Enter / Space play and pause, ◀ ▶ skip 10 seconds,
 * Back / Esc leaves full screen.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-sgk-video]' );
	if ( ! root ) {
		return;
	}
	var stage = root.querySelector( '[data-sgk-stage]' );
	var toggleBtn = root.querySelector( '[data-sgk-action="toggle"]' );
	var player = null;
	var ready = false;

	function setPlaying( playing ) {
		root.classList.toggle( 'is-playing', playing );
		toggleBtn.querySelector( '[data-sgk-when="paused"]' ).hidden = playing;
		toggleBtn.querySelector( '[data-sgk-when="playing"]' ).hidden = ! playing;
	}

	function isPlaying() {
		return ready && player.getPlayerState && player.getPlayerState() === 1;
	}

	function toggle() {
		if ( ! ready ) {
			return;
		}
		if ( isPlaying() ) {
			player.pauseVideo();
		} else {
			player.playVideo();
		}
	}

	function fullscreenEl() {
		return document.fullscreenElement || document.webkitFullscreenElement;
	}

	function fullscreen() {
		if ( fullscreenEl() ) {
			( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
			return;
		}
		var req = stage.requestFullscreen || stage.webkitRequestFullscreen;
		if ( req ) {
			var p = req.call( stage );
			if ( p && p.catch ) {
				p.catch( function () {} );
			}
		}
		if ( ready && ! isPlaying() ) {
			player.playVideo();
		}
	}

	root.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-sgk-action]' );
		if ( ! btn ) {
			return;
		}
		var action = btn.getAttribute( 'data-sgk-action' );
		if ( action === 'toggle' ) {
			toggle();
		} else if ( action === 'restart' && ready ) {
			player.seekTo( 0, true );
			player.playVideo();
		} else if ( action === 'fullscreen' ) {
			fullscreen();
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		var inFs = fullscreenEl() === stage;
		var key = e.key;

		if ( key === 'MediaPlayPause' || e.keyCode === 179 || e.keyCode === 415 || e.keyCode === 19 ) {
			e.preventDefault();
			toggle();
			return;
		}
		if ( ! inFs ) {
			if ( key === 'f' || key === 'F' ) {
				e.preventDefault();
				fullscreen();
			}
			return;
		}
		if ( key === 'Enter' || key === ' ' || key === 'Spacebar' ) {
			e.preventDefault();
			toggle();
		} else if ( ( key === 'ArrowLeft' || key === 'ArrowRight' ) && ready ) {
			e.preventDefault();
			var t = player.getCurrentTime() + ( key === 'ArrowLeft' ? -10 : 10 );
			player.seekTo( Math.max( 0, t ), true );
		} else if ( key === 'ArrowUp' || key === 'ArrowDown' ) {
			e.preventDefault();
		}
	}, true ); // Capture: runs before the general TV navigation.

	// Attach YouTube's IFrame API to the existing iframe.
	var previous = window.onYouTubeIframeAPIReady;
	window.onYouTubeIframeAPIReady = function () {
		if ( typeof previous === 'function' ) {
			previous();
		}
		player = new window.YT.Player( 'sgk-player', {
			events: {
				onReady: function () {
					ready = true;
					root.classList.add( 'is-ready' );
				},
				onStateChange: function ( e ) {
					setPlaying( e.data === 1 || e.data === 3 );
				}
			}
		} );
	};

	var tag = document.createElement( 'script' );
	tag.src = 'https://www.youtube.com/iframe_api';
	tag.async = true;
	document.head.appendChild( tag );
} )();

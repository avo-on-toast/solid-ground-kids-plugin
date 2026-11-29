/**
 * PDF slide viewer (one slide at a time), built on Mozilla's PDF.js.
 *
 * Controls: ◀ ▶ buttons, arrow keys / remote D-pad, Page Up/Down,
 * clicker remotes, Home / End, F for full screen, click the slide to advance
 * (left third goes back). The slide number is kept in the address (#slide=3)
 * so a page refresh stays on the same slide.
 */

const root = document.querySelector( '[data-sgk-slides]' );
if ( root ) {
	init( root );
}

async function init( root ) {
	const stage = root.querySelector( '[data-sgk-stage]' );
	const canvas = stage.querySelector( 'canvas' );
	const status = root.querySelector( '[data-sgk-status]' );
	const counter = root.querySelector( '[data-sgk-counter]' );
	const prevBtn = root.querySelector( '[data-sgk-action="prev"]' );
	const nextBtn = root.querySelector( '[data-sgk-action="next"]' );

	let pdf = null;
	let current = 1;
	let task = null;

	const say = ( message ) => {
		status.textContent = message;
		status.hidden = ! message;
	};

	try {
		const lib = await import( root.dataset.lib );
		lib.GlobalWorkerOptions.workerSrc = root.dataset.worker;
		pdf = await lib.getDocument( {
			url: root.dataset.pdf,
			standardFontDataUrl: root.dataset.fonts,
			wasmUrl: root.dataset.wasm,
			iccUrl: root.dataset.icc,
			enableXfa: false,
		} ).promise;
	} catch ( error ) {
		// eslint-disable-next-line no-console
		console.error( error );
		root.classList.add( 'has-error' );
		say( 'These slides couldn’t be opened. Try uploading the PDF again.' );
		return;
	}

	const clamp = ( n ) => Math.min( Math.max( 1, n ), pdf.numPages );
	const fromHash = parseInt( ( window.location.hash.match( /slide=(\d+)/ ) || [] )[ 1 ], 10 );
	current = clamp( fromHash || 1 );
	root.classList.add( 'is-ready' );

	async function render() {
		const num = current;
		if ( task ) {
			task.cancel();
			task = null;
		}

		const page = await pdf.getPage( num );
		if ( num !== current ) {
			return;
		}

		const base = page.getViewport( { scale: 1 } );
		const width = stage.clientWidth;
		const height = stage.clientHeight;
		const fit = Math.min( width / base.width, height / base.height );
		const dpr = Math.min( window.devicePixelRatio || 1, 2 );
		const viewport = page.getViewport( { scale: fit * dpr } );

		// Draw off-screen, then swap, so slides never flash blank.
		const off = document.createElement( 'canvas' );
		off.width = Math.floor( viewport.width );
		off.height = Math.floor( viewport.height );

		const thisTask = page.render( { canvas: off, viewport } );
		task = thisTask;
		try {
			await thisTask.promise;
		} catch ( error ) {
			if ( error && error.name === 'RenderingCancelledException' ) {
				return;
			}
			throw error;
		}
		if ( num !== current ) {
			return;
		}
		task = null;

		canvas.width = off.width;
		canvas.height = off.height;
		canvas.style.width = Math.floor( viewport.width / dpr ) + 'px';
		canvas.style.height = Math.floor( viewport.height / dpr ) + 'px';
		canvas.getContext( '2d' ).drawImage( off, 0, 0 );

		say( '' );
		counter.textContent = num + ' / ' + pdf.numPages;
		prevBtn.setAttribute( 'aria-disabled', String( num === 1 ) );
		nextBtn.setAttribute( 'aria-disabled', String( num === pdf.numPages ) );
		root.classList.toggle( 'is-first', num === 1 );
		root.classList.toggle( 'is-last', num === pdf.numPages );
		history.replaceState( null, '', '#slide=' + num );

		if ( num < pdf.numPages ) {
			pdf.getPage( num + 1 ); // Warm up the next slide.
		}
	}

	const go = ( n ) => {
		const target = clamp( n );
		if ( target !== current ) {
			current = target;
			render();
		}
	};

	const fullscreenEl = () => document.fullscreenElement || document.webkitFullscreenElement;

	const fullscreen = () => {
		if ( fullscreenEl() ) {
			( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
			return;
		}
		const request = stage.requestFullscreen || stage.webkitRequestFullscreen;
		if ( request ) {
			const p = request.call( stage );
			if ( p && p.catch ) {
				p.catch( () => {} );
			}
		}
	};

	root.addEventListener( 'click', ( e ) => {
		const btn = e.target.closest( '[data-sgk-action]' );
		if ( btn ) {
			const action = btn.getAttribute( 'data-sgk-action' );
			if ( action === 'prev' ) {
				go( current - 1 );
			} else if ( action === 'next' ) {
				go( current + 1 );
			} else if ( action === 'fullscreen' ) {
				fullscreen();
			}
			return;
		}
		if ( e.target === canvas ) {
			const rect = canvas.getBoundingClientRect();
			go( e.clientX - rect.left < rect.width / 3 ? current - 1 : current + 1 );
		}
	} );

	document.addEventListener(
		'keydown',
		( e ) => {
			if ( e.altKey || e.ctrlKey || e.metaKey ) {
				return;
			}
			const active = document.activeElement;
			const inFs = fullscreenEl() === stage;
			// Arrow keys change slides when the viewer (or nothing) has focus,
			// so the remote's ◀ ▶ still move around the header buttons.
			const ours = inFs || ! active || active === document.body || root.contains( active );
			const key = e.key;
			let handled = true;

			if ( key === 'PageDown' || key === 'MediaTrackNext' || e.keyCode === 176 ) {
				go( current + 1 );
			} else if ( key === 'PageUp' || key === 'MediaTrackPrevious' || e.keyCode === 177 ) {
				go( current - 1 );
			} else if ( ours && ( key === 'ArrowRight' || key === 'Right' ) ) {
				go( current + 1 );
			} else if ( ours && ( key === 'ArrowLeft' || key === 'Left' ) ) {
				go( current - 1 );
			} else if ( inFs && ( key === 'Enter' || key === ' ' || key === 'Spacebar' ) ) {
				go( current + 1 );
			} else if ( inFs && ( key === 'ArrowUp' || key === 'ArrowDown' ) ) {
				// Nothing to move to in full screen.
			} else if ( key === 'Home' && ours ) {
				go( 1 );
			} else if ( key === 'End' && ours ) {
				go( pdf.numPages );
			} else if ( key === 'f' || key === 'F' ) {
				fullscreen();
			} else {
				handled = false;
			}
			if ( handled ) {
				e.preventDefault();
			}
		},
		true // Capture: runs before the general TV navigation.
	);

	let resizeTimer = 0;
	const rerender = () => {
		window.clearTimeout( resizeTimer );
		resizeTimer = window.setTimeout( render, 120 );
	};
	window.addEventListener( 'resize', rerender );
	document.addEventListener( 'fullscreenchange', rerender );
	document.addEventListener( 'webkitfullscreenchange', rerender );

	await render();
}

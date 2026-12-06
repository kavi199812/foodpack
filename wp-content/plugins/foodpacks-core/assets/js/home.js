/**
 * Home: hero category dropdown + hero slider.
 *
 * Dropdown: .fp-dd button toggles the list, closes on outside click / Escape, arrow keys move through the links.
 * Slider: cross-fades the .fp-hero__slide layers, previous/next arrows, autoplay (paused on hover/focus, off for
 * reduced-motion users), swipe on touch screens.
 */
( function () {
	'use strict';

	var dd = document.querySelector( '[data-fp-dd]' );
	if ( dd ) {
		var btn = dd.querySelector( '.fp-dd__btn' );
		var list = dd.querySelector( '.fp-dd__list' );
		var items = Array.prototype.slice.call( dd.querySelectorAll( '.fp-dd__item' ) );
		var open = false;

		var setOpen = function ( on, focusBtn ) {
			open = on;
			dd.classList.toggle( 'is-open', on );
			btn.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			items.forEach( function ( a ) {
				a.setAttribute( 'tabindex', on ? '0' : '-1' );
			} );
			if ( ! on && focusBtn ) {
				btn.focus();
			}
		};
		var move = function ( dir ) {
			var i = items.indexOf( document.activeElement );
			i = i < 0 ? ( dir > 0 ? 0 : items.length - 1 ) : ( i + dir + items.length ) % items.length;
			items[ i ].focus();
		};
		setOpen( false );
		btn.addEventListener( 'click', function () {
			setOpen( ! open );
		} );
		btn.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				setOpen( true );
				move( 'ArrowDown' === e.key ? 1 : -1 );
			}
		} );
		list.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				move( 'ArrowDown' === e.key ? 1 : -1 );
			} else if ( 'Escape' === e.key ) {
				setOpen( false, true );
			} else if ( 'Tab' === e.key ) {
				setOpen( false );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( open && ! dd.contains( e.target ) ) {
				setOpen( false );
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( open && 'Escape' === e.key ) {
				setOpen( false, true );
			}
		} );
	}

	/* ---------- Home "Browse by Category" AJAX Tabs ---------- */
	var bycat = document.querySelector( '.fp-sec--bycat' );
	if ( bycat ) {
		var chipsList = bycat.querySelector( '.fp-chips' );
		var chips = Array.prototype.slice.call( bycat.querySelectorAll( '.fp-chip' ) );
		var gridWrap = bycat.querySelector( '.fp-products__grid' );
		var gridContainer = gridWrap ? ( gridWrap.querySelector( '.elementor-widget-container' ) || gridWrap ) : null;
		var ctaLink = bycat.querySelector( '.fp-btn-dark a.elementor-button, .fp-btn-dark a' );
		var cfg = window.fpHomeByCat || {};
		var tabCache = {};
		var reqSeq = 0;

		if ( chipsList ) {
			chipsList.setAttribute( 'role', 'tablist' );
		}

		var extractSlugFromHref = function ( href ) {
			if ( ! href ) {
				return '';
			}
			var match = href.match( /\/product-category\/([^/?#]+)/i );
			return match && match[ 1 ] ? match[ 1 ] : '';
		};

		var getChipKey = function ( chip ) {
			var slug = chip.getAttribute( 'data-cat' ) || extractSlugFromHref( chip.getAttribute( 'href' ) );
			var label = ( chip.textContent || '' ).trim();
			return ( slug || label.toLowerCase() ) + '|' + label.toLowerCase();
		};

		var setActiveChip = function ( activeChip ) {
			chips.forEach( function ( c ) {
				var on = c === activeChip;
				c.classList.toggle( 'is-active', on );
				c.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
		};

		chips.forEach( function ( c ) {
			c.setAttribute( 'role', 'tab' );
			c.setAttribute( 'aria-selected', c.classList.contains( 'is-active' ) ? 'true' : 'false' );
		} );

		var applyTabResult = function ( res ) {
			if ( ! gridContainer || ! res ) {
				return;
			}
			gridContainer.innerHTML = res.html;
			if ( ctaLink && res.url ) {
				ctaLink.setAttribute( 'href', res.url );
			}
		};

		var loadChip = function ( chip, showLoader ) {
			if ( ! chip || ! gridContainer || ! cfg.ajaxUrl ) {
				return;
			}
			var seq = ++reqSeq;
			var key = getChipKey( chip );
			setActiveChip( chip );

			if ( tabCache[ key ] ) {
				gridWrap.classList.remove( 'is-loading' );
				applyTabResult( tabCache[ key ] );
				return;
			}

			if ( showLoader ) {
				gridWrap.classList.add( 'is-loading' );
			}

			var body = new URLSearchParams();
			body.append( 'action', 'fp_bycat_products' );
			body.append( 'nonce', cfg.nonce || '' );
			body.append( 'label', ( chip.textContent || '' ).trim() );
			body.append( 'slug', chip.getAttribute( 'data-cat' ) || extractSlugFromHref( chip.getAttribute( 'href' ) ) || '' );

			fetch( cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			} )
				.then( function ( r ) { return r.json(); } )
				.then( function ( payload ) {
					if ( seq !== reqSeq ) {
						return;
					}
					if ( payload && payload.success && payload.data ) {
						tabCache[ key ] = payload.data;
						applyTabResult( payload.data );
					}
				} )
				.catch( function () {} )
				.finally( function () {
					if ( seq === reqSeq ) {
						gridWrap.classList.remove( 'is-loading' );
					}
				} );
		};

		// Sync initial active tab ("Paper Bags") so the grid always matches the highlighted chip.
		var initialActive = bycat.querySelector( '.fp-chip.is-active' ) || chips[ 0 ];
		if ( initialActive ) {
			loadChip( initialActive, false );
		}

		if ( chipsList ) {
			chipsList.addEventListener( 'click', function ( e ) {
				var chip = e.target.closest ? e.target.closest( '.fp-chip' ) : null;
				if ( ! chip || ! chipsList.contains( chip ) ) {
					return;
				}
				e.preventDefault();
				loadChip( chip, true );
			} );
		}
	}

	var root = document.querySelector( '.fp-sec--hero' );
	if ( ! root ) {
		return;
	}
	var slides = Array.prototype.slice.call( root.querySelectorAll( '.fp-hero__slide' ) );
	if ( slides.length < 2 ) {
		return;
	}

	var DELAY = 6000;
	var current = 0;
	var timer = null;
	var paused = false;
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function show( n ) {
		current = ( n + slides.length ) % slides.length;
		slides.forEach( function ( slide, i ) {
			var on = i === current;
			slide.classList.toggle( 'is-active', on );
			slide.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
		} );
	}

	function stop() {
		if ( timer ) {
			window.clearTimeout( timer );
			timer = null;
		}
	}

	function start() {
		stop();
		if ( reduce || paused ) {
			return;
		}
		timer = window.setTimeout( function () {
			root.classList.remove( 'fp-hero--first' );
			show( current + 1 );
			start();
		}, DELAY );
	}

	function go( n ) {
		root.classList.remove( 'fp-hero--first' );
		show( n );
		start();
	}

	root.classList.add( 'fp-hero--ready', 'fp-hero--first' );
	show( 0 );
	start();

	root.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '.fp-hero__arrow' ) : null;
		if ( ! btn ) {
			return;
		}
		go( btn.classList.contains( 'fp-hero__arrow--prev' ) ? current - 1 : current + 1 );
	} );

	root.addEventListener( 'mouseenter', function () {
		paused = true;
		stop();
	} );
	root.addEventListener( 'mouseleave', function () {
		paused = false;
		start();
	} );
	root.addEventListener( 'focusin', function () {
		paused = true;
		stop();
	} );
	root.addEventListener( 'focusout', function () {
		paused = false;
		start();
	} );

	var startX = null;
	root.addEventListener( 'touchstart', function ( e ) {
		startX = e.touches[ 0 ].clientX;
	}, { passive: true } );
	root.addEventListener( 'touchend', function ( e ) {
		if ( null === startX ) {
			return;
		}
		var dx = e.changedTouches[ 0 ].clientX - startX;
		startX = null;
		if ( Math.abs( dx ) > 50 ) {
			go( dx < 0 ? current + 1 : current - 1 );
		}
	}, { passive: true } );
}() );

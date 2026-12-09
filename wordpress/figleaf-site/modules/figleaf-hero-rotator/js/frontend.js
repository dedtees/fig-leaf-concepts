/* Hero rotator: steps through the items on its own; hover, tap or focus takes over. */
( function () {
	'use strict';

	function setup( root ) {
		if ( root.dataset.fltReady ) {
			return;
		}
		root.dataset.fltReady = '1';

		var items = Array.prototype.slice.call( root.querySelectorAll( '.flt-hero__item' ) );
		var words = Array.prototype.slice.call( root.querySelectorAll( '.flt-hero__word' ) );
		if ( ! items.length ) {
			return;
		}

		var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' );
		var autoOn = root.dataset.auto === '1';
		var stepMs = parseInt( root.dataset.ms, 10 ) || 3600;
		var resumeMs = parseInt( root.dataset.resume, 10 ) || 2500;
		var active = 0;
		var timer = 0;
		var resumeTimer = 0;
		var onScreen = true;

		function show( i ) {
			if ( i === active ) {
				return;
			}
			var prevWord = words[ active ];
			items.forEach( function ( el, n ) {
				el.classList.toggle( 'is-active', n === i );
				var hit = el.querySelector( '.flt-hero__hit' );
				if ( hit ) {
					hit.setAttribute( 'aria-pressed', String( n === i ) );
				}
			} );
			if ( prevWord ) {
				prevWord.classList.remove( 'is-active' );
				prevWord.classList.add( 'is-leaving' );
				setTimeout( function () {
					prevWord.classList.remove( 'is-leaving' );
				}, 500 );
			}
			if ( words[ i ] ) {
				words[ i ].classList.add( 'is-active' );
			}
			active = i;
		}

		function stop() {
			clearTimeout( timer );
			clearTimeout( resumeTimer );
		}

		function step() {
			if ( onScreen && ! document.hidden ) {
				show( ( active + 1 ) % items.length );
			}
			timer = setTimeout( step, stepMs );
		}

		function start( delay ) {
			if ( ! autoOn || reduce.matches ) {
				return;
			}
			stop();
			resumeTimer = setTimeout( step, delay );
		}

		items.forEach( function ( el, n ) {
			el.addEventListener( 'pointerenter', function ( e ) {
				if ( e.pointerType === 'mouse' || e.pointerType === 'pen' ) {
					stop();
					show( n );
				}
			} );
			var hit = el.querySelector( '.flt-hero__hit' );
			if ( hit ) {
				hit.addEventListener( 'click', function () {
					stop();
					show( n );
				} );
				hit.addEventListener( 'focus', function () {
					stop();
					show( n );
				} );
			}
		} );

		root.addEventListener( 'pointerleave', function () {
			start( resumeMs );
		} );
		root.addEventListener( 'focusout', function ( e ) {
			if ( ! root.contains( e.relatedTarget ) ) {
				start( resumeMs );
			}
		} );

		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				onScreen = entries[ 0 ].isIntersecting;
			} ).observe( root );
		}

		start( stepMs );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.flt-hero' ), setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();

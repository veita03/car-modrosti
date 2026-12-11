/**
 * Ustvarjanje – stran projekta.
 * - Poglavja videa (lesene deske) skočijo na čas v videu (YouTube, Vimeo ali datoteka).
 *   Brez JavaScripta so povezave na isti čas na YouTubu / Vimeu.
 * - Trenutno poglavje je ožgana deska.
 * - Seznam »Potrebuješ« si zapomni odkljukane pripomočke (localStorage).
 */
( function () {
	'use strict';

	var mirno = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function poglavja( okvir ) {
		var vrsta = okvir.getAttribute( 'data-us-video' );
		var predvajalnik = okvir.querySelector( 'iframe, video' );
		var povezave = Array.prototype.slice.call( okvir.querySelectorAll( 'a[data-cas]' ) );
		if ( ! predvajalnik || ! povezave.length ) {
			return;
		}
		var casi = povezave.map( function ( a ) {
			return parseInt( a.getAttribute( 'data-cas' ), 10 ) || 0;
		} );
		var izvor = vrsta === 'youtube' ? 'https://www.youtube-nocookie.com' : 'https://player.vimeo.com';

		function oznaci( s ) {
			var idx = -1;
			for ( var i = 0; i < casi.length; i++ ) {
				if ( s + 0.5 >= casi[ i ] ) {
					idx = i;
				}
			}
			povezave.forEach( function ( a, i ) {
				var on = i === idx;
				a.classList.toggle( 'is-on', on );
				if ( on ) {
					a.setAttribute( 'aria-current', 'true' );
				} else {
					a.removeAttribute( 'aria-current' );
				}
			} );
		}

		function poslji( sporocilo ) {
			if ( predvajalnik.contentWindow ) {
				predvajalnik.contentWindow.postMessage( JSON.stringify( sporocilo ), izvor );
			}
		}

		function skoci( s ) {
			if ( vrsta === 'datoteka' ) {
				predvajalnik.currentTime = s;
				var obljuba = predvajalnik.play();
				if ( obljuba && obljuba.catch ) {
					obljuba.catch( function () {} );
				}
			} else if ( vrsta === 'youtube' ) {
				poslji( { event: 'command', func: 'seekTo', args: [ s, true ] } );
				poslji( { event: 'command', func: 'playVideo', args: [] } );
			} else if ( vrsta === 'vimeo' ) {
				poslji( { method: 'setCurrentTime', value: s } );
				poslji( { method: 'play' } );
			}
			oznaci( s );
			var r = predvajalnik.getBoundingClientRect();
			if ( r.top < 0 || r.bottom > window.innerHeight ) {
				predvajalnik.scrollIntoView( { behavior: mirno ? 'auto' : 'smooth', block: 'center' } );
			}
		}

		povezave.forEach( function ( a, i ) {
			a.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				skoci( casi[ i ] );
			} );
		} );

		// Sprotno označevanje poglavja med predvajanjem.
		if ( vrsta === 'datoteka' ) {
			predvajalnik.addEventListener( 'timeupdate', function () {
				oznaci( predvajalnik.currentTime );
			} );
			return;
		}
		window.addEventListener( 'message', function ( e ) {
			if ( e.origin !== izvor || e.source !== predvajalnik.contentWindow ) {
				return;
			}
			var d;
			try {
				d = typeof e.data === 'string' ? JSON.parse( e.data ) : e.data;
			} catch ( napaka ) {
				return;
			}
			if ( ! d ) {
				return;
			}
			if ( vrsta === 'youtube' && d.info && typeof d.info.currentTime === 'number' ) {
				oznaci( d.info.currentTime );
			} else if ( vrsta === 'vimeo' ) {
				if ( d.event === 'ready' ) {
					poslji( { method: 'addEventListener', value: 'timeupdate' } );
				} else if ( d.event === 'timeupdate' && d.data ) {
					oznaci( d.data.seconds );
				}
			}
		} );
		predvajalnik.addEventListener( 'load', function () {
			if ( vrsta === 'youtube' ) {
				poslji( { event: 'listening', id: 'us-video', channel: 'widget' } );
			} else {
				poslji( { method: 'addEventListener', value: 'timeupdate' } );
			}
		} );
	}

	function seznam( okvir ) {
		var kljuc = 'car-us-imam-' + okvir.getAttribute( 'data-us-seznam' );
		var polja = okvir.querySelectorAll( 'input[type="checkbox"]' );
		var shranjeno = [];
		try {
			shranjeno = JSON.parse( window.localStorage.getItem( kljuc ) || '[]' );
		} catch ( napaka ) {
			shranjeno = [];
		}
		Array.prototype.forEach.call( polja, function ( p ) {
			p.checked = shranjeno.indexOf( p.value ) !== -1;
			p.addEventListener( 'change', function () {
				var izbrani = [];
				Array.prototype.forEach.call( polja, function ( q ) {
					if ( q.checked ) {
						izbrani.push( q.value );
					}
				} );
				try {
					window.localStorage.setItem( kljuc, JSON.stringify( izbrani ) );
				} catch ( napaka ) {}
			} );
		} );
	}

	function zacni() {
		Array.prototype.forEach.call( document.querySelectorAll( '.us-video[data-us-video]' ), poglavja );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-us-seznam]' ), seznam );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', zacni );
	} else {
		zacni();
	}
}() );

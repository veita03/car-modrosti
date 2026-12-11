/* Knjiga vtisov – števec znakov, potrditev umika, listanje pisem brez osvežitve. */
( function () {
	'use strict';

	function init() {
		var vt = document.querySelector( '.vt' );
		if ( ! vt ) {
			return;
		}
		var malo = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		// Števec znakov pod črtanim papirjem.
		vt.querySelectorAll( '.vt-crte' ).forEach( function ( polje ) {
			var stevec = document.getElementById( polje.getAttribute( 'aria-describedby' ) );
			if ( ! stevec ) {
				return;
			}
			var max = parseInt( stevec.getAttribute( 'data-max' ), 10 ) || 600;
			var osvezi = function () {
				var ostane = max - polje.value.length;
				stevec.textContent = 'Še ' + ostane + ' od ' + max + ' znakov.';
				stevec.classList.toggle( 'is-blizu', ostane < 40 );
			};
			polje.addEventListener( 'input', osvezi );
			osvezi();
		} );

		// Umik pisma: vprašaj za potrditev.
		vt.querySelectorAll( '.vt-umakni' ).forEach( function ( obrazec ) {
			obrazec.addEventListener( 'submit', function ( e ) {
				if ( ! window.confirm( obrazec.getAttribute( 'data-vprasanje' ) || 'Res?' ) ) {
					e.preventDefault();
				}
			} );
		} );

		// Dvojna oddaja: onemogoči gumb po prvem kliku.
		vt.querySelectorAll( 'form.vt-obrazec' ).forEach( function ( obrazec ) {
			obrazec.addEventListener( 'submit', function () {
				var gumb = obrazec.querySelector( 'button[type="submit"]' );
				if ( gumb ) {
					window.setTimeout( function () {
						gumb.disabled = true;
					}, 0 );
				}
			} );
		} );

		// Listanje: pisma zdrsnejo v skrinjo, nova pridejo ven.
		var zamenjaj = function ( doc ) {
			[ '.vt-stevec', '.vt-pisma', '.vt-listaj' ].forEach( function ( sel ) {
				var star = vt.querySelector( sel );
				var nov = doc.querySelector( '.vt ' + sel );
				if ( star && nov ) {
					star.replaceWith( nov );
				}
			} );
		};

		vt.addEventListener( 'click', function ( e ) {
			var povezava = e.target.closest && e.target.closest( 'a[data-vt-listaj]' );
			if ( ! povezava || e.metaKey || e.ctrlKey || e.shiftKey || ! window.fetch || ! window.DOMParser ) {
				return;
			}
			e.preventDefault();
			var url = povezava.href;
			vt.classList.add( 'is-listanje' );
			var zamik = new Promise( function ( r ) {
				window.setTimeout( r, malo ? 0 : 350 );
			} );
			Promise.all( [
				fetch( url, { credentials: 'same-origin' } ).then( function ( odg ) {
					if ( ! odg.ok ) {
						throw new Error( odg.status );
					}
					return odg.text();
				} ),
				zamik,
			] ).then( function ( rez ) {
				var doc = new DOMParser().parseFromString( rez[ 0 ], 'text/html' );
				if ( ! doc.querySelector( '.vt .vt-pisma' ) ) {
					throw new Error( 'pisma' );
				}
				zamenjaj( doc );
				vt.classList.remove( 'is-listanje' );
				var seznam = vt.querySelector( '.vt-pisma' );
				if ( ! malo ) {
					seznam.classList.add( 'is-novo' );
				}
				var najava = vt.querySelector( '.vt-najava' );
				if ( najava ) {
					najava.textContent = seznam.getAttribute( 'aria-label' ) || '';
				}
				if ( window.history && history.pushState ) {
					history.pushState( { vt: 1 }, '', url );
				}
				seznam.focus( { preventScroll: true } );
				var vrh = vt.querySelector( '.vt-stevec' ) || seznam;
				if ( vrh.getBoundingClientRect().top < 0 ) {
					vrh.scrollIntoView( { behavior: malo ? 'auto' : 'smooth', block: 'start' } );
				}
			} ).catch( function () {
				window.location.href = url;
			} );
		} );

		if ( vt.querySelector( 'a[data-vt-listaj]' ) && window.history && history.replaceState && ! history.state ) {
			history.replaceState( { vt: 1 }, '' );
		}
		window.addEventListener( 'popstate', function ( e ) {
			if ( e.state && e.state.vt ) {
				window.location.reload();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

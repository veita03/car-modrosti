/* Dogodki – »Mesec na jasi«: menjava meseca brez ponovnega nalaganja,
   izbira dneva v koledarju in preklop prihajajoči / pretekli.
   Brez JS vse deluje s parametri ?mesec=, ?dan= in ?prikaz=. */
( function () {
	'use strict';

	var root = document.querySelector( '.dg' );
	if ( ! root || ! window.fetch || ! window.DOMParser ) {
		return;
	}
	var gibanje = ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var obvestilo = document.getElementById( 'dg-obvestilo' );

	function brezSidra( url ) {
		return url.split( '#' )[ 0 ];
	}

	function povej( besedilo ) {
		if ( ! obvestilo ) { return; }
		obvestilo.textContent = '';
		window.setTimeout( function () { obvestilo.textContent = besedilo; }, 60 );
	}

	/* ---------- Zavihka (deski) ---------- */
	var zavihki = Array.prototype.slice.call( root.querySelectorAll( '[role="tab"]' ) );

	function nastaviZavihek( ime, fokus ) {
		zavihki.forEach( function ( z ) {
			var izbran = z.getAttribute( 'data-dg-zavihek' ) === ime;
			z.setAttribute( 'aria-selected', izbran ? 'true' : 'false' );
			z.setAttribute( 'tabindex', izbran ? '0' : '-1' );
			z.classList.toggle( 'izbr', izbran );
			var plosca = document.getElementById( z.getAttribute( 'aria-controls' ) );
			if ( plosca ) { plosca.hidden = ! izbran; }
			if ( izbran && fokus ) { z.focus(); }
		} );
		try {
			var url = new URL( window.location.href );
			if ( 'pretekli' === ime ) {
				url.searchParams.set( 'prikaz', 'pretekli' );
			} else {
				url.searchParams.delete( 'prikaz' );
			}
			window.history.replaceState( window.history.state, '', url.pathname + url.search );
		} catch ( napaka ) { /* stari brskalniki: brez posodobitve naslova */ }
	}

	zavihki.forEach( function ( z ) {
		z.setAttribute( 'tabindex', 'true' === z.getAttribute( 'aria-selected' ) ? '0' : '-1' );
		z.addEventListener( 'keydown', function ( e ) {
			var i = zavihki.indexOf( z );
			var cilj = null;
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) { cilj = zavihki[ ( i + 1 ) % zavihki.length ]; }
			if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) { cilj = zavihki[ ( i - 1 + zavihki.length ) % zavihki.length ]; }
			if ( 'Home' === e.key ) { cilj = zavihki[ 0 ]; }
			if ( 'End' === e.key ) { cilj = zavihki[ zavihki.length - 1 ]; }
			if ( ' ' === e.key ) { e.preventDefault(); nastaviZavihek( z.getAttribute( 'data-dg-zavihek' ), true ); }
			if ( cilj ) {
				e.preventDefault();
				nastaviZavihek( cilj.getAttribute( 'data-dg-zavihek' ), true );
			}
		} );
	} );

	/* ---------- Izbrani dan ---------- */
	function zapriDan( vrniFokus ) {
		var odprt = root.querySelector( '[data-dg-dan][aria-expanded="true"]' );
		root.querySelectorAll( '.dg-dan' ).forEach( function ( p ) { p.hidden = true; } );
		root.querySelectorAll( '[data-dg-dan]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'false' );
			b.classList.remove( 'izbran' );
		} );
		if ( vrniFokus && odprt ) { odprt.focus(); }
	}

	function odpriDan( gumb ) {
		var datum = gumb.getAttribute( 'data-dg-dan' );
		var plosca = document.getElementById( 'dg-dan-' + datum );
		if ( ! plosca ) { return false; }
		if ( 'true' === gumb.getAttribute( 'aria-expanded' ) ) {
			zapriDan( false );
			return true;
		}
		zapriDan( false );
		plosca.hidden = false;
		gumb.setAttribute( 'aria-expanded', 'true' );
		gumb.classList.add( 'izbran' );
		var naslov = plosca.querySelector( '.dg-dan-naslov' );
		var r = plosca.getBoundingClientRect();
		if ( r.top < 0 || r.bottom > window.innerHeight ) {
			plosca.scrollIntoView( { behavior: gibanje ? 'smooth' : 'auto', block: 'nearest' } );
		}
		if ( naslov ) { naslov.focus( { preventScroll: true } ); }
		return true;
	}

	/* ---------- Menjava meseca ---------- */
	var nalagam = false;

	function naloziMesec( url, smer, zgodovina ) {
		if ( nalagam ) { return; }
		nalagam = true;
		root.setAttribute( 'aria-busy', 'true' );
		window.fetch( brezSidra( url ), { credentials: 'same-origin', headers: { Accept: 'text/html' } } )
			.then( function ( odg ) {
				if ( ! odg.ok ) { throw new Error( odg.status ); }
				return odg.text();
			} )
			.then( function ( html ) {
				var dok = new DOMParser().parseFromString( html, 'text/html' );
				var ok = true;
				[ 'dg-koledar', 'dg-dnevi' ].forEach( function ( id ) {
					var nov = dok.getElementById( id );
					var star = document.getElementById( id );
					if ( nov && star ) {
						star.replaceWith( document.importNode( nov, true ) );
					} else {
						ok = false;
					}
				} );
				if ( ! ok ) { throw new Error( 'manjka' ); }
				if ( zgodovina ) {
					window.history.pushState( { dgMesec: true }, '', brezSidra( url ) );
				}
				var koledar = document.getElementById( 'dg-koledar' );
				var naslov = document.getElementById( 'dg-mesec-naslov' );
				var st = koledar ? parseInt( koledar.getAttribute( 'data-dg-st' ), 10 ) || 0 : 0;
				povej( ( naslov ? naslov.textContent : '' ) + ': ' + ( st ? st + ' ' + ( 1 === st ? 'dogodek' : ( 2 === st ? 'dogodka' : ( st < 5 ? 'dogodki' : 'dogodkov' ) ) ) : 'brez dogodkov' ) );
				var fokus = smer ? root.querySelector( '[data-dg-mesec][data-dg-smer="' + smer + '"]' ) : null;
				( fokus || naslov ).focus( { preventScroll: true } );
			} )
			.catch( function () {
				window.location.href = url;
			} )
			.then( function () {
				nalagam = false;
				root.removeAttribute( 'aria-busy' );
			} );
	}

	window.history.replaceState( { dgMesec: true }, '', window.location.href );
	window.addEventListener( 'popstate', function ( e ) {
		if ( e.state && e.state.dgMesec ) {
			naloziMesec( window.location.href, null, false );
		}
	} );

	/* ---------- Kliki ---------- */
	root.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button > 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var a = e.target.closest( 'a' );
		if ( ! a || ! root.contains( a ) ) { return; }

		if ( a.hasAttribute( 'data-dg-mesec' ) ) {
			e.preventDefault();
			naloziMesec( a.href, a.getAttribute( 'data-dg-smer' ), true );
		} else if ( a.hasAttribute( 'data-dg-dan' ) ) {
			if ( odpriDan( a ) ) { e.preventDefault(); }
		} else if ( a.hasAttribute( 'data-dg-zapri' ) ) {
			e.preventDefault();
			zapriDan( true );
		} else if ( a.hasAttribute( 'data-dg-zavihek' ) ) {
			e.preventDefault();
			nastaviZavihek( a.getAttribute( 'data-dg-zavihek' ), false );
		} else if ( a.hasAttribute( 'data-dg-pokazi' ) ) {
			e.preventDefault();
			nastaviZavihek( a.getAttribute( 'data-dg-pokazi' ), true );
			var plosca = document.getElementById( 'dg-seznami' );
			if ( plosca ) { plosca.scrollIntoView( { behavior: gibanje ? 'smooth' : 'auto', block: 'start' } ); }
		}
	} );

	root.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && root.querySelector( '[data-dg-dan][aria-expanded="true"]' ) ) {
			zapriDan( true );
		}
	} );
}() );

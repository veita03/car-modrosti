/**
 * Vaše misli – števec znakov, razvrščanje, »Pokaži več« in srčki »tudi meni«.
 * Brez JavaScripta stran deluje (obrazec in razvrščanje prek povezav).
 */
( function () {
	'use strict';

	var koren = document.querySelector( '.vm' );
	if ( ! koren ) {
		return;
	}
	koren.classList.add( 'vm-js' );

	/* ---------- Števec znakov ---------- */
	var polje = koren.querySelector( '#vm-misel' );
	var stevec = koren.querySelector( '.vm-stevec' );
	var stevecSt = koren.querySelector( '.vm-stevec-st' );
	var live = koren.querySelector( '.vm-stevec-live' );
	if ( polje && stevec && stevecSt ) {
		var max = parseInt( polje.getAttribute( 'maxlength' ), 10 ) || 280;
		var zadnjiPrag = null;
		var osvezi = function () {
			var n = Array.from( polje.value ).length;
			var ostane = max - n;
			stevecSt.textContent = String( n );
			stevec.classList.toggle( 'is-meja', ostane <= 20 );
			// Bralniku zaslona sporočimo le ob pragovih, ne ob vsakem znaku.
			var prag = ostane <= 0 ? 0 : ostane <= 10 ? 10 : ostane <= 20 ? 20 : null;
			if ( live && prag !== zadnjiPrag ) {
				zadnjiPrag = prag;
				live.textContent = null === prag ? '' : ( 0 === prag ? 'Dosegli ste največ ' + max + ' znakov.' : 'Ostane še ' + ostane + ' znakov.' );
			}
		};
		polje.addEventListener( 'input', osvezi );
		osvezi();
	}

	/* ---------- Sporočilo po oddaji ---------- */
	var sporocilo = koren.querySelector( '.vm-sporocilo' );
	if ( sporocilo && window.history && window.history.replaceState ) {
		var u = new URL( window.location.href );
		u.searchParams.delete( 'misel' );
		window.history.replaceState( null, '', u.toString() );
		var obrazec = koren.querySelector( '#vm-obrazec' );
		if ( obrazec ) {
			obrazec.focus( { preventScroll: true } );
		}
	}

	/* ---------- Razvrščanje ---------- */
	var seznam = koren.querySelector( '.vm-odgovori' );
	var deske = koren.querySelectorAll( '.vm-deska[data-red]' );
	if ( seznam ) {
		deske.forEach( function ( d ) {
			d.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var red = d.getAttribute( 'data-red' );
				var kos = Array.from( seznam.children );
				kos.sort( function ( a, b ) {
					var ca = parseInt( a.dataset.cas, 10 ) || 0;
					var cb = parseInt( b.dataset.cas, 10 ) || 0;
					if ( 'srcki' === red ) {
						var sa = parseInt( a.dataset.srcki, 10 ) || 0;
						var sb = parseInt( b.dataset.srcki, 10 ) || 0;
						if ( sb !== sa ) {
							return sb - sa;
						}
					}
					return cb - ca;
				} );
				kos.forEach( function ( k ) {
					seznam.appendChild( k );
				} );
				deske.forEach( function ( x ) {
					if ( x === d ) {
						x.setAttribute( 'aria-current', 'true' );
					} else {
						x.removeAttribute( 'aria-current' );
					}
				} );
				if ( window.history && window.history.replaceState ) {
					var url = new URL( window.location.href );
					url.searchParams.set( 'razvrsti', 'srcki' === red ? 'najljubsi' : 'najnovejsi' );
					url.hash = '';
					window.history.replaceState( null, '', url.toString() );
				}
			} );
		} );
	}

	/* ---------- Pokaži več ---------- */
	var vec = koren.querySelector( '.vm-vec' );
	if ( vec && seznam ) {
		vec.hidden = false;
		vec.addEventListener( 'click', function () {
			seznam.classList.add( 'vm-vse' );
			vec.parentNode.hidden = true;
			var naslednji = seznam.children[ 12 ];
			if ( naslednji ) {
				naslednji.focus();
			}
		} );
	}

	/* ---------- Srčki »tudi meni« ---------- */
	var KLJUC = 'car_vm_srcki';
	var shranjeni = [];
	try {
		shranjeni = JSON.parse( window.localStorage.getItem( KLJUC ) || '[]' );
		if ( ! Array.isArray( shranjeni ) ) {
			shranjeni = [];
		}
	} catch ( e ) {
		shranjeni = [];
	}
	var shrani = function () {
		try {
			window.localStorage.setItem( KLJUC, JSON.stringify( shranjeni.slice( -500 ) ) );
		} catch ( e ) {}
	};

	koren.querySelectorAll( '.vm-srcek' ).forEach( function ( g ) {
		var id = g.getAttribute( 'data-id' );
		if ( shranjeni.indexOf( id ) !== -1 ) {
			g.setAttribute( 'aria-pressed', 'true' );
		}
		g.addEventListener( 'click', function () {
			if ( 'true' === g.getAttribute( 'aria-pressed' ) || g.dataset.posilja ) {
				return;
			}
			var st = g.querySelector( '.vm-srcek-st' );
			var prej = parseInt( st.textContent, 10 ) || 0;
			g.dataset.posilja = '1';
			g.setAttribute( 'aria-pressed', 'true' );
			st.textContent = String( prej + 1 );

			var podatki = new FormData();
			podatki.append( 'action', 'car_vm_srcek' );
			podatki.append( 'nonce', koren.getAttribute( 'data-nonce' ) || '' );
			podatki.append( 'id', id );
			fetch( koren.getAttribute( 'data-ajax' ), { method: 'POST', body: podatki, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( odg ) {
					if ( odg && odg.success ) {
						st.textContent = String( odg.data.srcki );
						var kartica = g.closest( '.vm-odg' );
						if ( kartica ) {
							kartica.dataset.srcki = String( odg.data.srcki );
						}
						if ( shranjeni.indexOf( id ) === -1 ) {
							shranjeni.push( id );
							shrani();
						}
					} else {
						throw new Error( 'srcek' );
					}
				} )
				.catch( function () {
					st.textContent = String( prej );
					g.setAttribute( 'aria-pressed', 'false' );
				} )
				.finally( function () {
					delete g.dataset.posilja;
				} );
		} );
	} );
}() );

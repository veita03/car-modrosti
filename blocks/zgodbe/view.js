/* Zgodbe – listanje knjige, kazalo in predal kažipota. */
( function () {
	'use strict';

	document.querySelectorAll( '.zg' ).forEach( function ( root ) {
		var knjige = Array.prototype.slice.call( root.querySelectorAll( '.zg-knjiga' ) );
		var kompleti = Array.prototype.slice.call( root.querySelectorAll( '.zg-set' ) );
		var aktiven = kompleti.find( function ( k ) { return ! k.hidden; } ) || kompleti[ 0 ];
		var gibanje = ! matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var tablice = root.querySelectorAll( '.zg-kp .kp-a' );
		var gumb = root.querySelector( '.zg-kazalo-gumb' );
		var predal = root.querySelector( '.zg-kp' );
		var zapri = root.querySelector( '.zg-zapri' );
		var zavesa = root.querySelector( '.zg-zavesa' );

		function vidna() {
			var v = aktiven ? aktiven.querySelectorAll( '.zg-knjiga' ) : knjige;
			return Array.prototype.find.call( v, function ( k ) { return k.offsetParent !== null; } ) || v[ 0 ];
		}

		/* --- velikost: knjiga ima fiksne mere, pomanjšamo jo, da se prilega --- */
		function prilagodi( k ) {
			if ( k.offsetParent === null ) { return; }
			var w = +k.dataset.w, h = +k.dataset.h;
			var okvir = k.querySelector( '.zg-okvir' );
			var na_voljo = k.parentNode.clientWidth - ( 'dve' === k.dataset.nacin ? 0 : 8 );
			var visina = window.innerHeight - 150;
			var s = Math.max( 0.42, Math.min( 1, na_voljo / w, visina / h ) );
			okvir.style.width = Math.round( w * s ) + 'px';
			okvir.style.height = Math.round( h * s ) + 'px';
			okvir.firstElementChild.style.transform = 'scale(' + s + ')';
		}
		function prilagodiVse() { knjige.forEach( prilagodi ); }

		/* --- stanja --- */
		knjige.forEach( function ( k ) {
			k.listi = Array.prototype.slice.call( k.querySelectorAll( 'dve' === k.dataset.nacin ? '.sh' : '.ms' ) );
			k.N = 'dve' === k.dataset.nacin ? k.listi.length : k.listi.length - 1;
			k.stanje = 0;
			k.querySelector( '.pv' ).addEventListener( 'click', function () { nastavi( k, k.stanje - 1 ); } );
			k.querySelector( '.nx' ).addEventListener( 'click', function () { nastavi( k, k.stanje + 1 ); } );
			k.addEventListener( 'keydown', function ( e ) {
				if ( e.target.closest( 'input,textarea' ) ) { return; }
				if ( 'ArrowRight' === e.key ) { nastavi( k, k.stanje + 1 ); e.preventDefault(); }
				if ( 'ArrowLeft' === e.key ) { nastavi( k, k.stanje - 1 ); e.preventDefault(); }
			} );
			nastavi( k, 0, true );
		} );

		function vidnePloskve( k ) {
			var s = k.stanje, l = k.listi;
			if ( 'dve' === k.dataset.nacin ) {
				var v = [];
				if ( s > 0 ) { v.push( l[ s - 1 ].querySelector( '.bc' ) ); }
				if ( s < l.length ) { v.push( l[ s ].querySelector( '.fc' ) ); }
				return v;
			}
			return [ l[ s ] ];
		}

		function nastavi( k, s, tiho ) {
			s = Math.max( 0, Math.min( k.N, s ) );
			k.stanje = s;
			var dve = 'dve' === k.dataset.nacin;
			k.listi.forEach( function ( list, i ) {
				var obrnjen = i < s;
				list.classList.toggle( 'obrnjen', obrnjen );
				list.style.zIndex = obrnjen ? i + 1 : k.listi.length * 2 - i;
			} );
			k.classList.toggle( 'open', dve ? s > 0 && s < k.N : s > 0 );
			k.classList.toggle( 'back', dve && s === k.N );

			// Skrite strani ne smejo biti dosegljive s tipkovnico.
			var vidne = vidnePloskve( k );
			k.querySelectorAll( dve ? '.fc,.bc' : '.ms' ).forEach( function ( p ) {
				p.inert = vidne.indexOf( p ) < 0;
			} );

			k.querySelector( '.pv' ).disabled = 0 === s;
			k.querySelector( '.nx' ).disabled = s === k.N;
			k.querySelector( '.pgi' ).textContent = oznaka( k, vidne );

			if ( ! tiho ) { root.dispatchEvent( new CustomEvent( 'zgodbe:stran', { detail: { stanje: s } } ) ); }
		}

		function oznaka( k, vidne ) {
			var dve = 'dve' === k.dataset.nacin;
			if ( 0 === k.stanje ) {
				var set = k.closest( '.zg-set' );
				return set && 'vse' !== set.dataset.knjiga ? set.dataset.naslov : 'Platnica';
			}
			if ( dve && k.stanje === k.N ) { return 'Zadnja platnica'; }
			var strani = vidne.map( function ( p ) { return p.querySelector( '[data-stran]' ); } ).filter( Boolean );
			if ( ! strani.length ) { return ''; }
			var posebne = strani.some( function ( p ) { return p.dataset.oznaka; } );
			if ( ! posebne && strani.length > 1 ) {
				return 'Strani ' + strani[ 0 ].dataset.stran + '–' + strani[ strani.length - 1 ].dataset.stran;
			}
			return strani.map( function ( p ) { return p.dataset.oznaka || 'Stran ' + p.dataset.stran; } ).join( ' · ' );
		}

		function naStran( k, n ) {
			nastavi( k, 'dve' === k.dataset.nacin ? Math.ceil( n / 2 ) : n );
		}

		/* --- vsaka kategorija ima svojo knjigo --- */
		function osvetli() {
			var id = aktiven ? aktiven.dataset.knjiga : '';
			tablice.forEach( function ( t ) {
				var on = t.dataset.knjiga === id;
				t.classList.toggle( 'on', on );
				if ( on ) { t.setAttribute( 'aria-current', 'true' ); } else { t.removeAttribute( 'aria-current' ); }
			} );
		}

		var odpiranje;
		function pokaziKnjigo( id, zgodovina ) {
			var nov = kompleti.find( function ( k ) { return k.dataset.knjiga === id; } );
			if ( ! nov ) { return false; }
			clearTimeout( odpiranje );
			if ( nov !== aktiven ) {
				kompleti.forEach( function ( k ) { k.hidden = k !== nov; } );
				aktiven = nov;
				nov.querySelectorAll( '.zg-knjiga' ).forEach( prilagodi );
			}
			var k = vidna();
			nastavi( k, 0, true );
			if ( gibanje ) {
				odpiranje = setTimeout( function () { nastavi( k, 1 ); }, 380 );
			} else {
				nastavi( k, 1 );
			}
			osvetli();
			if ( zgodovina ) {
				var hash = 'vse' === id ? location.pathname + location.search : '#' + id;
				history.pushState( { knjiga: id }, '', hash );
			}
			return k;
		}

		function poHashu() {
			var id = decodeURIComponent( location.hash.slice( 1 ) ) || 'vse';
			if ( ! kompleti.some( function ( k ) { return k.dataset.knjiga === id; } ) ) { id = 'vse'; }
			if ( aktiven && aktiven.dataset.knjiga === id ) { return; }
			pokaziKnjigo( id, false );
		}
		window.addEventListener( 'popstate', poHashu );

		/* --- povezave: knjiga kategorije ali stran v odprti knjigi --- */
		root.addEventListener( 'click', function ( e ) {
			var odpri = e.target.closest( '.obtn' );
			if ( odpri ) { nastavi( odpri.closest( '.zg-knjiga' ), 1 ); return; }
			var a = e.target.closest( 'a[data-knjiga], a[data-page]' );
			if ( ! a || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || 0 !== e.button ) { return; }
			e.preventDefault();
			var k;
			if ( a.dataset.knjiga ) {
				k = pokaziKnjigo( a.dataset.knjiga, true );
				if ( ! k ) { return; }
			} else {
				k = vidna();
				naStran( k, +a.dataset.page );
			}
			if ( root.classList.contains( 'kopen' ) ) {
				odpriPredal( false );
				var p = vidnePloskve( k )[ 0 ];
				if ( p ) { p.setAttribute( 'tabindex', '-1' ); setTimeout( function () { p.focus( { preventScroll: true } ); }, 50 ); }
			}
			if ( k.getBoundingClientRect().top < 0 ) {
				k.scrollIntoView( { behavior: gibanje ? 'smooth' : 'auto' } );
			}
		} );

		/* --- predal Kazalo (tablica, telefon) --- */
		function odpriPredal( da ) {
			root.classList.toggle( 'kopen', da );
			gumb.setAttribute( 'aria-expanded', da ? 'true' : 'false' );
			zavesa.hidden = ! da;
			document.documentElement.style.overflow = da ? 'hidden' : '';
			if ( da ) {
				predal.setAttribute( 'role', 'dialog' );
				predal.setAttribute( 'aria-modal', 'true' );
				setTimeout( function () { zapri.focus(); }, 60 );
			} else {
				predal.removeAttribute( 'role' );
				predal.removeAttribute( 'aria-modal' );
				if ( predal.contains( document.activeElement ) ) { gumb.focus(); }
			}
		}
		gumb.addEventListener( 'click', function () { odpriPredal( ! root.classList.contains( 'kopen' ) ); } );
		zapri.addEventListener( 'click', function () { odpriPredal( false ); } );
		zavesa.addEventListener( 'click', function () { odpriPredal( false ); } );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && root.classList.contains( 'kopen' ) ) { odpriPredal( false ); }
		} );
		matchMedia( '(min-width: 1100px)' ).addEventListener( 'change', function ( m ) { if ( m.matches ) { odpriPredal( false ); } } );

		var t;
		window.addEventListener( 'resize', function () {
			clearTimeout( t );
			t = setTimeout( function () {
				prilagodiVse();
				knjige.forEach( function ( k ) { nastavi( k, k.stanje, true ); } );
			}, 80 );
		} );
		prilagodiVse();
		if ( location.hash ) { poHashu(); }
		osvetli();
	} );
}() );

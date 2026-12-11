/**
 * Ideje – naključna lanterna in tiskanje seznama.
 * Brez JS ostane povezava »Odpri naključni članek« (/ideje/?nakljucna=1).
 */
( function () {
	'use strict';

	// Elementi, ki delujejo samo z JS, postanejo vidni; nadomestne povezave se skrijejo.
	document.querySelectorAll( '.idj-samo-js' ).forEach( function ( el ) {
		el.hidden = false;
	} );
	document.querySelectorAll( '.idj-brez-js' ).forEach( function ( el ) {
		el.hidden = true;
	} );

	// Natisni seznam.
	document.querySelectorAll( '[data-idj-natisni]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			window.print();
		} );
	} );

	document.querySelectorAll( '.idj-lanterna' ).forEach( function ( odsek ) {
		var okvir = odsek.querySelector( '[data-idj-lanterna]' );
		var json = odsek.querySelector( '.idj-podatki' );
		if ( ! okvir || ! json ) {
			return;
		}
		var podatki;
		try {
			podatki = JSON.parse( json.textContent );
		} catch ( e ) {
			return;
		}
		var ideje = Array.isArray( podatki.ideje ) ? podatki.ideje : [];
		var b = podatki.besede || {};
		var prizgi = okvir.querySelector( '[data-idj-prizgi]' );
		var napis = okvir.querySelector( '[data-idj-prizgi-napis]' );
		var listek = okvir.querySelector( '[data-idj-listek]' );
		var nad = okvir.querySelector( '[data-idj-nad]' );
		var naslov = okvir.querySelector( '[data-idj-naslov]' );
		var opis = okvir.querySelector( '[data-idj-opis]' );
		var oznake = okvir.querySelector( '[data-idj-oznake]' );
		var vir = okvir.querySelector( '[data-idj-vir]' );
		var virA = okvir.querySelector( '[data-idj-vir-povezava]' );
		var se = okvir.querySelector( '[data-idj-se]' );
		var zadnja = -1;

		function izbranoKje() {
			var r = okvir.querySelector( 'input[name="idj-kje"]:checked' );
			return r ? r.value : '';
		}

		function oznaka( besedilo, ton, sr ) {
			var li = document.createElement( 'li' );
			li.className = 'idj-tg' + ( ton ? ' ' + ton : '' );
			if ( sr ) {
				var s = document.createElement( 'span' );
				s.className = 'screen-reader-text';
				s.textContent = sr + ' ';
				li.appendChild( s );
			}
			li.appendChild( document.createTextNode( besedilo ) );
			return li;
		}

		function pokazi() {
			var kje = izbranoKje();
			var izbor = [];
			ideje.forEach( function ( i, n ) {
				if ( ! kje || i.k === kje || i.k === 'oboje' ) {
					izbor.push( n );
				}
			} );
			okvir.classList.add( 'je-prizgana' );
			nad.hidden = false;
			if ( ! izbor.length ) {
				naslov.textContent = b.nicnega || '';
				opis.textContent = b.prazno || '';
				oznake.hidden = true;
				vir.hidden = true;
				se.hidden = true;
				return;
			}
			var kandidati = izbor.length > 1 ? izbor.filter( function ( n ) {
				return n !== zadnja;
			} ) : izbor;
			var n = kandidati[ Math.floor( Math.random() * kandidati.length ) ];
			var i = ideje[ n ];
			zadnja = n;

			listek.classList.remove( 'je-nova' );
			void listek.offsetWidth; // ponovno sproži animacijo
			listek.classList.add( 'je-nova' );

			naslov.textContent = i.n || '';
			opis.textContent = i.o || '';
			opis.hidden = ! i.o;
			oznake.textContent = '';
			if ( i.s ) {
				oznake.appendChild( oznaka( i.s, '', b.starost ) );
			}
			if ( i.c ) {
				oznake.appendChild( oznaka( i.c, '', b.cena ) );
			}
			if ( i.k && b[ i.k ] ) {
				oznake.appendChild( oznaka( b[ i.k ], i.k === 'zunaj' ? 'r' : 'z' ) );
			}
			oznake.hidden = ! oznake.children.length;
			if ( i.u && /^https?:\/\//.test( i.u ) ) {
				virA.href = i.u;
				virA.textContent = i.a || '';
				vir.hidden = false;
			} else {
				vir.hidden = true;
			}
			se.hidden = false;
			if ( napis && b.se ) {
				napis.textContent = b.se;
			}
		}

		if ( prizgi ) {
			prizgi.addEventListener( 'click', pokazi );
		}
		se.addEventListener( 'click', pokazi );
		okvir.querySelectorAll( 'input[name="idj-kje"]' ).forEach( function ( r ) {
			r.addEventListener( 'change', function () {
				if ( okvir.classList.contains( 'je-prizgana' ) ) {
					zadnja = -1;
					pokazi();
				}
			} );
		} );
	} );
}() );

/* Donacija: koda UPN QR se posodobi ob vsakem znesku. */
( function () {
	'use strict';
	var ISO = { 'Č': 0xC8, 'č': 0xE8, 'Š': 0xA9, 'š': 0xB9, 'Ž': 0xAE, 'ž': 0xBE, 'Ć': 0xC6, 'ć': 0xE6, 'Đ': 0xD0, 'đ': 0xF0 };
	function v8859( s ) {
		var o = '';
		for ( var i = 0; i < s.length; i++ ) {
			var c = s[ i ];
			if ( ISO[ c ] ) { o += String.fromCharCode( ISO[ c ] ); } else if ( s.charCodeAt( i ) < 128 ) { o += c; } else { o += '?'; }
		}
		return o;
	}
	function kratko( s, n ) { return ( s || '' ).trim().slice( 0, n ); }

	/* Niz UPN QR (Združenje bank Slovenije): 19 polj, vsako konča LF, nato kontrolna vsota. */
	function upn( d, centi ) {
		var polja = [
			'UPNQR', '', '', '', '', '', '', '',
			String( centi ).padStart( 11, '0' ), '', '',
			kratko( d.koda, 4 ), kratko( d.namen, 42 ), '',
			( d.iban || '' ).replace( /\s+/g, '' ).toUpperCase(), kratko( d.referenca, 26 ).replace( /\s+/g, '' ),
			kratko( d.prejemnik, 33 ), kratko( d.ulica, 33 ), kratko( d.kraj, 33 )
		];
		var s = polja.join( '\n' ) + '\n';
		return s + String( s.length ).padStart( 3, '0' ) + '\n';
	}

	function narisi( canvas, besedilo ) {
		var q = new window.CarQR.QRCode( 15, window.CarQR.level.M );
		q.addECI( 4 ); // ISO 8859-2
		q.addData( v8859( besedilo ) );
		q.make();
		var n = q.getModuleCount(), rob = 4, m = 6, vel = ( n + rob * 2 ) * m;
		canvas.width = vel; canvas.height = vel;
		var c = canvas.getContext( '2d' );
		c.fillStyle = '#fff'; c.fillRect( 0, 0, vel, vel );
		c.fillStyle = '#1F1A10';
		for ( var r = 0; r < n; r++ ) {
			for ( var k = 0; k < n; k++ ) {
				if ( q.isDark( r, k ) ) { c.fillRect( ( k + rob ) * m, ( r + rob ) * m, m, m ); }
			}
		}
	}

	function evro( z ) {
		return z.toLocaleString( 'sl-SI', { minimumFractionDigits: z % 1 ? 2 : 0, maximumFractionDigits: 2 } ) + ' €';
	}

	/* Koda za plačilo naročila: znesek je določen. */
	document.querySelectorAll( '.car-upn-narocilo[data-upn]' ).forEach( function ( root ) {
		var d = JSON.parse( root.dataset.upn );
		var canvas = root.querySelector( 'canvas' );
		narisi( canvas, upn( d, parseInt( root.dataset.centi, 10 ) ) );
		var shrani = root.querySelector( '.car-qr-shrani' );
		if ( shrani ) { shrani.href = canvas.toDataURL( 'image/png' ); }
	} );

	document.querySelectorAll( '.car-donacija[data-upn]' ).forEach( function ( root ) {
		var d = JSON.parse( root.dataset.upn );
		var canvas = root.querySelector( 'canvas' );
		var gumbi = root.querySelectorAll( '.car-znesek' );
		var vnos = root.querySelector( '.car-znesek-drug input' );
		var napaka = root.querySelector( '.car-donacija-napaka' );
		var izpis = root.querySelector( '.car-qr-znesek' );
		var shrani = root.querySelector( '.car-qr-shrani' );
		var zadnji = root.querySelector( '.car-znesek[aria-pressed="true"]' ) || gumbi[ 0 ];

		function posodobi( z ) {
			var ok = isFinite( z ) && z >= 1 && z <= 10000;
			napaka.hidden = ok || '' === vnos.value.trim();
			root.classList.toggle( 'brez-zneska', ! ok );
			if ( ! ok ) { return; }
			var centi = Math.round( z * 100 );
			narisi( canvas, upn( d, centi ) );
			izpis.textContent = evro( centi / 100 );
			canvas.setAttribute( 'aria-label', 'Koda UPN QR za donacijo ' + evro( centi / 100 ) + ' za ' + d.prejemnik );
			shrani.href = canvas.toDataURL( 'image/png' );
		}

		gumbi.forEach( function ( g ) {
			g.addEventListener( 'click', function () {
				gumbi.forEach( function ( x ) { x.setAttribute( 'aria-pressed', x === g ? 'true' : 'false' ); } );
				zadnji = g;
				vnos.value = '';
				posodobi( parseFloat( g.dataset.znesek ) );
			} );
		} );
		vnos.addEventListener( 'input', function () {
			var t = vnos.value.replace( /[^\d,.]/g, '' ).replace( /\.(?=\d{3}(\D|$))/g, '' ).replace( ',', '.' );
			if ( '' === vnos.value.trim() ) {
				gumbi.forEach( function ( x ) { x.setAttribute( 'aria-pressed', x === zadnji ? 'true' : 'false' ); } );
				posodobi( parseFloat( zadnji.dataset.znesek ) );
				return;
			}
			gumbi.forEach( function ( x ) { x.setAttribute( 'aria-pressed', 'false' ); } );
			posodobi( parseFloat( t ) );
		} );

		root.querySelectorAll( '.car-kopiraj' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var besedilo = b.dataset.kopiraj, prej = b.firstChild.nodeValue;
				( navigator.clipboard ? navigator.clipboard.writeText( besedilo ) : Promise.reject() ).then( function () {
					b.firstChild.nodeValue = 'Kopirano'; b.classList.add( 'ok' );
					setTimeout( function () { b.firstChild.nodeValue = prej; b.classList.remove( 'ok' ); }, 1600 );
				} ).catch( function () {} );
			} );
		} );

		posodobi( parseFloat( zadnji.dataset.znesek ) );
	} );
}() );

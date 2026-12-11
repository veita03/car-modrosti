/**
 * Povejte nam – snemalnik zgodb (MediaRecorder) z nalaganjem kot rezervo, in Video kotiček.
 * Brez JS obrazec še vedno deluje (navadno pošiljanje z datoteko).
 */
( () => {
	const root = document.querySelector( '.car-povejte' );
	if ( ! root ) {
		return;
	}
	root.classList.add( 'pn-js' );

	/* ---------- Video kotiček: predvajaj na mestu ---------- */
	root.querySelectorAll( 'button.pn-predvajaj[data-src]' ).forEach( ( gumb ) => {
		gumb.addEventListener( 'click', () => {
			const okvir = gumb.closest( '.pn-video-okvir' );
			const v = document.createElement( 'video' );
			v.controls = true;
			v.playsInline = true;
			v.preload = 'metadata';
			v.src = gumb.dataset.src;
			v.setAttribute( 'aria-label', gumb.textContent.trim() );
			okvir.querySelectorAll( '.pn-predvajaj, .pn-video-cas' ).forEach( ( el ) => el.remove() );
			okvir.appendChild( v );
			v.focus();
			v.play().catch( () => {} );
		} );
	} );

	const forma = root.querySelector( '.pn-forma' );
	if ( ! forma ) {
		return;
	}

	const $ = ( s ) => forma.querySelector( s );
	const el = {
		oder: $( '.pn-oder' ),
		predogled: $( '.pn-predogled' ),
		zvok: $( '.pn-poslusaj-zvok' ),
		stevec: $( '.pn-stevec-cas' ),
		glasCas: $( '.pn-glas-cas' ),
		val: Array.from( forma.querySelectorAll( '.pn-val i' ) ),
		znova: $( '.pn-znova' ),
		znovaNapis: $( '.pn-znova span' ),
		snemajOvoj: $( '.pn-snemaj-ovoj' ),
		snemaj: $( '.pn-snemaj' ),
		snemajOznaka: $( '.pn-snemaj-oznaka' ),
		snemajNapis: $( '.pn-snemaj-napis' ),
		poglej: $( '.pn-poglej' ),
		poglejNapis: $( '.pn-poglej span' ),
		datoteka: $( '.pn-datoteka' ),
		stanje: $( '.pn-stanje' ),
		trajanje: $( '.pn-trajanje' ),
		zapis: $( '.pn-zapis' ),
		zapisStevec: $( '.pn-zapis-stevec' ),
		napaka: $( '.pn-napaka--js' ),
		streznikNapaka: $( '.pn-napaka--streznik' ),
		poslji: $( '.pn-poslji' ),
		napredek: $( '.pn-napredek' ),
		trak: $( '.pn-napredek-trak' ),
		napredekBesedilo: $( '.pn-napredek-besedilo' ),
		ime: $( '#pn-ime' ),
		eposta: $( '#pn-eposta' ),
		polnoleten: $( '#pn-polnoleten' ),
	};
	const hvala = root.querySelector( '.pn-hvala' );
	forma.noValidate = true; // lastna, slovenska sporočila namesto brskalnikovih oblačkov
	const akcija = root.dataset.akcija;
	const meje = {
		video: { bajti: +root.dataset.maxVideo || 0, sekund: +root.dataset.sekVideo || 120 },
		glas: { bajti: +root.dataset.maxGlas || 0, sekund: +root.dataset.sekGlas || 180 },
	};

	const lahkoSnema = !! (
		window.MediaRecorder &&
		window.isSecureContext &&
		navigator.mediaDevices &&
		navigator.mediaDevices.getUserMedia
	);

	const s = {
		stream: null,
		recorder: null,
		kosi: [],
		blob: null,
		file: null,
		url: '',
		zacetek: 0,
		casovnik: 0,
		trajanje: 0,
		avdio: null,
		raf: 0,
		zavrzi: false,
	};

	const vrsta = () => ( forma.querySelector( 'input[name="pn_vrsta"]:checked' ) || {} ).value || 'video';
	const mmss = ( sek ) => Math.floor( sek / 60 ) + ':' + String( Math.floor( sek % 60 ) ).padStart( 2, '0' );
	const velikost = ( b ) => ( b >= 1048576 ? ( b / 1048576 ).toFixed( 1 ).replace( '.', ',' ) + ' MB' : Math.max( 1, Math.round( b / 1024 ) ) + ' kB' );
	const stanje = ( t ) => {
		el.stanje.textContent = t;
	};
	const napaka = ( t ) => {
		el.napaka.textContent = t || '';
		el.napaka.hidden = ! t;
	};

	if ( lahkoSnema ) {
		el.snemajOvoj.hidden = false;
	} else {
		forma.classList.add( 'pn-brez-snemanja' );
	}

	/* ---------- Pomožno ---------- */
	function ustaviTok() {
		if ( s.stream ) {
			s.stream.getTracks().forEach( ( t ) => t.stop() );
			s.stream = null;
		}
		if ( s.raf ) {
			cancelAnimationFrame( s.raf );
			s.raf = 0;
		}
		if ( s.avdio ) {
			s.avdio.close().catch( () => {} );
			s.avdio = null;
		}
		el.val.forEach( ( i ) => i.style.removeProperty( '--h' ) );
		clearInterval( s.casovnik );
	}

	function privzetiStevci() {
		el.stevec.textContent = 'do ' + mmss( meje.video.sekund );
		el.glasCas.textContent = '0:00 / ' + mmss( meje.glas.sekund );
	}

	function ponastavi() {
		if ( s.recorder && 'inactive' !== s.recorder.state ) {
			s.zavrzi = true;
			s.recorder.stop();
		}
		ustaviTok();
		if ( s.url ) {
			URL.revokeObjectURL( s.url );
		}
		Object.assign( s, { recorder: null, kosi: [], blob: null, file: null, url: '', trajanje: 0 } );
		forma.classList.remove( 'pn-snema', 'pn-priprava' );
		el.datoteka.value = '';
		el.trajanje.value = '0';
		el.predogled.pause();
		el.predogled.srcObject = null;
		el.predogled.removeAttribute( 'src' );
		el.predogled.controls = false;
		el.predogled.classList.remove( 'pn-zivo' );
		el.predogled.hidden = true;
		el.zvok.pause();
		el.zvok.removeAttribute( 'src' );
		el.zvok.hidden = true;
		el.znova.hidden = true;
		el.poglej.hidden = true;
		el.snemajOvoj.hidden = ! lahkoSnema;
		el.snemaj.disabled = false;
		el.snemajOznaka.textContent = 'Začni snemanje';
		el.snemajNapis.textContent = 'Snemaj';
		privzetiStevci();
		stanje( '' );
	}

	function nastaviVrsto() {
		const v = vrsta();
		forma.dataset.vrsta = v;
		el.zapis.required = 'zapis' === v;
		if ( 'zapis' !== v ) {
			el.datoteka.accept = el.datoteka.dataset[ v ] || '';
		}
		el.poglejNapis.textContent = 'glas' === v ? 'Poslušaj' : 'Poglej';
	}

	/** Pokaže posnetek ali datoteko za ogled pred pošiljanjem. */
	function pokaziPosnetek( blob, opis ) {
		ustaviTok();
		s.url = URL.createObjectURL( blob );
		const medij = 'glas' === vrsta() ? el.zvok : el.predogled;
		medij.srcObject = null;
		medij.classList.remove( 'pn-zivo' );
		medij.muted = false;
		medij.controls = true;
		medij.src = s.url;
		medij.hidden = false;
		medij.addEventListener(
			'loadedmetadata',
			() => {
				if ( Number.isFinite( medij.duration ) && medij.duration > 0 ) {
					s.trajanje = Math.round( medij.duration );
					el.trajanje.value = String( s.trajanje );
				}
			},
			{ once: true }
		);
		el.snemajOvoj.hidden = true;
		el.znova.hidden = false;
		el.poglej.hidden = false;
		stanje( opis );
		el.poglej.focus();
	}

	/* ---------- Snemanje ---------- */
	function izberiMime( v ) {
		const kandidati = 'video' === v
			? [ 'video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4' ]
			: [ 'audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus' ];
		return kandidati.find( ( m ) => MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported( m ) ) || '';
	}

	function koncnica( mime, v ) {
		if ( mime.includes( 'webm' ) ) {
			return 'webm';
		}
		if ( mime.includes( 'ogg' ) ) {
			return 'ogg';
		}
		if ( mime.includes( 'mp4' ) ) {
			return 'glas' === v ? 'm4a' : 'mp4';
		}
		return 'glas' === v ? 'webm' : 'webm';
	}

	function valovanje() {
		if ( ! s.stream || ! window.AudioContext ) {
			return;
		}
		try {
			s.avdio = new AudioContext();
			const vir = s.avdio.createMediaStreamSource( s.stream );
			const an = s.avdio.createAnalyser();
			an.fftSize = 128;
			vir.connect( an );
			const d = new Uint8Array( an.frequencyBinCount );
			const risi = () => {
				an.getByteFrequencyData( d );
				el.val.forEach( ( i, k ) => {
					const x = d[ Math.min( d.length - 1, 2 + ( ( k * 3 ) % ( d.length - 2 ) ) ) ] / 255;
					i.style.setProperty( '--h', Math.max( 8, Math.round( x * 100 ) ) + '%' );
				} );
				s.raf = requestAnimationFrame( risi );
			};
			risi();
		} catch ( e ) {
			// Valovanje je le okras.
		}
	}

	function osveziCas() {
		const v = vrsta();
		const sek = ( Date.now() - s.zacetek ) / 1000;
		const besedilo = mmss( sek ) + ' / ' + mmss( meje[ v ].sekund );
		el.stevec.textContent = besedilo;
		el.glasCas.textContent = besedilo;
		if ( sek >= meje[ v ].sekund ) {
			ustavi();
		}
	}

	async function zacni() {
		const v = vrsta();
		napaka( '' );
		forma.classList.add( 'pn-priprava' );
		el.snemaj.disabled = true;
		stanje( 'video' === v ? 'Dovolite dostop do kamere in mikrofona …' : 'Dovolite dostop do mikrofona …' );
		try {
			s.stream = await navigator.mediaDevices.getUserMedia(
				'video' === v
					? { audio: true, video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } } }
					: { audio: true }
			);
		} catch ( e ) {
			forma.classList.remove( 'pn-priprava' );
			el.snemaj.disabled = false;
			const ni = e && ( 'NotFoundError' === e.name || 'OverconstrainedError' === e.name );
			stanje( '' );
			napaka(
				ni
					? ( 'video' === v ? 'Ne najdemo kamere ali mikrofona.' : 'Ne najdemo mikrofona.' ) + ' Posnetek lahko naložite z gumbom »Naloži«.'
					: 'Dostop ni dovoljen. Dovolite ga v nastavitvah brskalnika ali posnetek naložite z gumbom »Naloži«.'
			);
			return;
		}
		if ( vrsta() !== v ) {
			ustaviTok();
			return;
		}

		const mime = izberiMime( v );
		try {
			s.recorder = new MediaRecorder(
				s.stream,
				Object.assign( mime ? { mimeType: mime } : {}, 'video' === v ? { videoBitsPerSecond: 2000000, audioBitsPerSecond: 96000 } : { audioBitsPerSecond: 96000 } )
			);
		} catch ( e ) {
			ustaviTok();
			forma.classList.remove( 'pn-priprava' );
			el.snemaj.disabled = false;
			napaka( 'Snemanje v tem brskalniku ne deluje. Posnetek naložite z gumbom »Naloži«.' );
			return;
		}

		if ( 'video' === v ) {
			el.predogled.srcObject = s.stream;
			el.predogled.muted = true;
			el.predogled.controls = false;
			el.predogled.classList.add( 'pn-zivo' );
			el.predogled.hidden = false;
			el.predogled.play().catch( () => {} );
		} else {
			valovanje();
		}

		s.kosi = [];
		s.zavrzi = false;
		s.recorder.addEventListener( 'dataavailable', ( e ) => {
			if ( e.data && e.data.size ) {
				s.kosi.push( e.data );
			}
		} );
		s.recorder.addEventListener( 'stop', () => {
			const tip = ( s.recorder && s.recorder.mimeType ) || mime || ( 'video' === v ? 'video/webm' : 'audio/webm' );
			forma.classList.remove( 'pn-snema' );
			if ( s.zavrzi ) {
				s.zavrzi = false;
				return;
			}
			const sek = Math.round( ( Date.now() - s.zacetek ) / 1000 );
			s.blob = new Blob( s.kosi, { type: tip.split( ';' )[ 0 ] } );
			s.blob.koncnica = koncnica( tip, v );
			s.trajanje = sek;
			el.trajanje.value = String( sek );
			if ( meje[ v ].bajti && s.blob.size > meje[ v ].bajti ) {
				napaka( 'Posnetek je prevelik (' + velikost( s.blob.size ) + '). Posnemite krajšega.' );
			}
			pokaziPosnetek( s.blob, 'Posnetek je pripravljen (' + mmss( sek ) + '). ' + ( 'glas' === v ? 'Poslušajte ga' : 'Poglejte ga' ) + ', nato pošljite ali posnemite znova.' );
			el.znovaNapis.textContent = 'Posnemi znova';
		} );

		s.recorder.start( 1000 );
		s.zacetek = Date.now();
		s.casovnik = setInterval( osveziCas, 250 );
		osveziCas();
		forma.classList.remove( 'pn-priprava' );
		forma.classList.add( 'pn-snema' );
		el.snemaj.disabled = false;
		el.snemajOznaka.textContent = 'Ustavi snemanje';
		el.snemajNapis.textContent = 'Ustavi';
		stanje( 'Snemanje teče. Ko končate, pritisnite »Ustavi«.' );
	}

	function ustavi() {
		clearInterval( s.casovnik );
		if ( s.recorder && 'inactive' !== s.recorder.state ) {
			s.recorder.stop();
		}
		ustaviTok();
	}

	el.snemaj.addEventListener( 'click', () => {
		if ( s.recorder && 'recording' === s.recorder.state ) {
			ustavi();
		} else {
			ponastavi();
			zacni();
		}
	} );

	el.znova.addEventListener( 'click', () => {
		ponastavi();
		napaka( '' );
		( lahkoSnema ? el.snemaj : el.datoteka ).focus();
	} );

	el.poglej.addEventListener( 'click', () => {
		const medij = 'glas' === vrsta() ? el.zvok : el.predogled;
		medij.currentTime = 0;
		medij.play().catch( () => {} );
	} );

	/* ---------- Nalaganje datoteke ---------- */
	function izberiDatoteko( f ) {
		if ( ! f ) {
			return;
		}
		const v = vrsta();
		if ( 'zapis' === v ) {
			return;
		}
		ponastavi();
		napaka( '' );
		const dovoljene = ( el.datoteka.dataset[ v ] || '' ).split( ',' ).filter( ( x ) => x.startsWith( '.' ) );
		const kon = '.' + ( f.name.split( '.' ).pop() || '' ).toLowerCase();
		if ( ! dovoljene.includes( kon ) ) {
			napaka( 'video' === v ? 'Izberite video v obliki MP4, WEBM ali MOV.' : 'Izberite zvočni posnetek M4A, MP3, OGG, WAV ali WEBM.' );
			return;
		}
		if ( meje[ v ].bajti && f.size > meje[ v ].bajti ) {
			napaka( 'Datoteka je prevelika (' + velikost( f.size ) + '). Največ ' + velikost( meje[ v ].bajti ) + '.' );
			return;
		}
		s.file = f;
		el.znovaNapis.textContent = 'Izberi drugo';
		pokaziPosnetek( f, 'Izbrana datoteka: ' + f.name + ' (' + velikost( f.size ) + ').' );
	}

	el.datoteka.addEventListener( 'change', () => {
		const f = el.datoteka.files && el.datoteka.files[ 0 ];
		izberiDatoteko( f );
	} );

	[ 'dragenter', 'dragover' ].forEach( ( t ) =>
		el.oder.addEventListener( t, ( e ) => {
			if ( 'zapis' === vrsta() || ! e.dataTransfer || ! Array.from( e.dataTransfer.types || [] ).includes( 'Files' ) ) {
				return;
			}
			e.preventDefault();
			forma.classList.add( 'pn-vlecenje' );
		} )
	);
	[ 'dragleave', 'drop' ].forEach( ( t ) =>
		el.oder.addEventListener( t, () => forma.classList.remove( 'pn-vlecenje' ) )
	);
	el.oder.addEventListener( 'drop', ( e ) => {
		if ( 'zapis' === vrsta() || ! e.dataTransfer || ! e.dataTransfer.files.length ) {
			return;
		}
		e.preventDefault();
		izberiDatoteko( e.dataTransfer.files[ 0 ] );
	} );

	/* ---------- Vrsta ---------- */
	forma.querySelectorAll( 'input[name="pn_vrsta"]' ).forEach( ( r ) =>
		r.addEventListener( 'change', () => {
			ponastavi();
			napaka( '' );
			nastaviVrsto();
		} )
	);

	if ( el.zapis ) {
		const max = +el.zapis.maxLength || 6000;
		el.zapis.addEventListener( 'input', () => {
			el.zapisStevec.textContent = el.zapis.value.length + ' / ' + max;
		} );
	}

	/* ---------- Pošiljanje ---------- */
	function neveljavno( polje, besedilo ) {
		polje.setAttribute( 'aria-invalid', 'true' );
		napaka( besedilo );
		polje.focus();
		return false;
	}

	function preveri() {
		[ el.ime, el.eposta, el.polnoleten, el.zapis ].forEach( ( p ) => p && p.removeAttribute( 'aria-invalid' ) );
		const v = vrsta();
		if ( s.recorder && 'recording' === s.recorder.state ) {
			napaka( 'Najprej ustavite snemanje.' );
			el.snemaj.focus();
			return false;
		}
		if ( 'zapis' === v && ! el.zapis.value.trim() ) {
			return neveljavno( el.zapis, 'Zapišite svojo zgodbo.' );
		}
		if ( 'zapis' !== v && ! s.blob && ! s.file ) {
			napaka( lahkoSnema ? 'Posnemite ali naložite posnetek.' : 'Naložite posnetek z gumbom »Naloži«.' );
			( lahkoSnema ? el.snemaj : el.datoteka ).focus();
			return false;
		}
		const izbran = s.blob || s.file;
		if ( izbran && meje[ v ].bajti && izbran.size > meje[ v ].bajti ) {
			napaka( 'Posnetek je prevelik (' + velikost( izbran.size ) + '). Največ ' + velikost( meje[ v ].bajti ) + '.' );
			return false;
		}
		if ( ! el.ime.value.trim() ) {
			return neveljavno( el.ime, 'Vpišite svoje ime.' );
		}
		if ( ! el.eposta.value.trim() || ! el.eposta.checkValidity() ) {
			return neveljavno( el.eposta, 'Vpišite veljaven e-naslov, da vam lahko odgovorimo.' );
		}
		if ( ! el.polnoleten.checked ) {
			return neveljavno( el.polnoleten, 'Potrdite, da ste polnoletni oz. imate soglasje staršev.' );
		}
		return true;
	}

	function napredek( odstotek ) {
		el.trak.setAttribute( 'aria-valuenow', String( odstotek ) );
		el.trak.firstElementChild.style.width = odstotek + '%';
		el.napredekBesedilo.textContent = odstotek < 100 ? 'Pošiljam … ' + odstotek + ' %' : 'Shranjujem …';
	}

	function konec( zasedeno ) {
		el.poslji.disabled = zasedeno;
		el.poslji.textContent = zasedeno ? 'Pošiljam …' : 'Pošlji zgodbo';
		el.napredek.hidden = ! zasedeno;
	}

	forma.addEventListener( 'submit', ( e ) => {
		e.preventDefault();
		if ( el.streznikNapaka ) {
			el.streznikNapaka.remove();
			el.streznikNapaka = null;
		}
		napaka( '' );
		if ( ! preveri() ) {
			return;
		}
		const v = vrsta();
		const fd = new FormData( forma );
		fd.delete( 'pn_posnetek' );
		if ( 'zapis' !== v ) {
			if ( s.blob ) {
				fd.append( 'pn_posnetek', s.blob, 'posnetek.' + ( s.blob.koncnica || 'webm' ) );
			} else if ( s.file ) {
				fd.append( 'pn_posnetek', s.file, s.file.name );
			}
		} else {
			fd.delete( 'pn_trajanje' );
		}

		konec( true );
		napredek( 0 );
		const xhr = new XMLHttpRequest();
		xhr.open( 'POST', akcija + ( akcija.includes( '?' ) ? '&' : '?' ) + 'ajax=1' );
		xhr.responseType = 'json';
		xhr.upload.addEventListener( 'progress', ( ev ) => {
			if ( ev.lengthComputable ) {
				napredek( Math.min( 100, Math.round( ( ev.loaded / ev.total ) * 100 ) ) );
			}
		} );
		xhr.addEventListener( 'load', () => {
			const odg = xhr.response || {};
			konec( false );
			if ( odg.ok ) {
				ponastavi();
				forma.reset();
				forma.hidden = true;
				hvala.hidden = false;
				hvala.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				hvala.focus( { preventScroll: true } );
				return;
			}
			napaka( odg.sporocilo || ( 413 === xhr.status ? 'Posnetek je prevelik za strežnik.' : 'Pošiljanje ni uspelo. Poskusite znova.' ) );
			el.napaka.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		} );
		xhr.addEventListener( 'error', () => {
			konec( false );
			napaka( 'Povezava je prekinjena. Preverite internet in poskusite znova.' );
		} );
		xhr.send( fd );
	} );

	nastaviVrsto();
	privzetiStevci();
} )();

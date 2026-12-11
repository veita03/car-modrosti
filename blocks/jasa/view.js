/**
 * Gozdna jasa – izbira točke na namizju.
 *
 * Klik na predmet takoj odpre njegovo stran.
 * Prehod z miško ali fokus s tipkovnico pokaže panel z opisom in gumbom.
 * Brez JavaScripta so točke navadne povezave.
 */
/**
 * Čarobni portal (telefon): gumb »Meni« odpre kažipot kot predal z desne.
 * Brez JavaScripta predal odpre sidro #jasa-kazipot (:target).
 */
( function () {
	const root = document.querySelector( '.jasa--portal' );
	if ( ! root ) {
		return;
	}
	const gumb = root.querySelector( '.portal-meni' );
	const predal = root.querySelector( '.kp' );
	const zapri = root.querySelector( '.kp-zapri' );
	const zavesa = root.querySelector( '.kp-zavesa' );
	if ( ! gumb || ! predal || ! zapri || ! zavesa ) {
		return;
	}

	function odpri( da ) {
		root.classList.toggle( 'kopen', da );
		gumb.setAttribute( 'aria-expanded', da ? 'true' : 'false' );
		zavesa.hidden = ! da;
		document.documentElement.style.overflow = da ? 'hidden' : '';
		if ( da ) {
			predal.setAttribute( 'role', 'dialog' );
			predal.setAttribute( 'aria-modal', 'true' );
			setTimeout( () => zapri.focus(), 60 );
		} else {
			predal.removeAttribute( 'role' );
			predal.removeAttribute( 'aria-modal' );
			if ( predal.contains( document.activeElement ) ) {
				gumb.focus();
			}
		}
	}

	gumb.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		odpri( ! root.classList.contains( 'kopen' ) );
	} );
	zapri.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		odpri( false );
	} );
	zavesa.addEventListener( 'click', () => odpri( false ) );
	document.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key && root.classList.contains( 'kopen' ) ) {
			odpri( false );
		}
	} );
	window.matchMedia( '(min-width: 761px)' ).addEventListener( 'change', ( m ) => {
		if ( m.matches ) {
			odpri( false );
		}
	} );
	// Ob vrnitvi s podstrani (bfcache) naj bo predal zaprt.
	window.addEventListener( 'pageshow', () => odpri( false ) );
} )();

( function () {
	const jasa = document.querySelector( '.jasa' );
	const vir = document.getElementById( 'jasa-podatki' );
	if ( ! jasa || ! vir ) {
		return;
	}

	let podatki;
	try {
		podatki = JSON.parse( vir.textContent );
	} catch ( e ) {
		return;
	}

	const panel = jasa.querySelector( '.jasa-panel' );
	const polja = {
		thing: panel.querySelector( '[data-p="thing"]' ),
		label: panel.querySelector( '[data-p="label"]' ),
		text: panel.querySelector( '[data-p="text"]' ),
		cta: panel.querySelector( '[data-p="cta"]' ),
	};
	const izbirni = jasa.querySelectorAll( '.hs[data-id], .chip[data-id]' );
	let izbrano = 'domov';

	function izberi( id ) {
		const t = podatki[ id ];
		if ( ! t ) {
			return;
		}
		izbrano = id;
		polja.thing.textContent = t.thing;
		polja.label.textContent = t.label;
		polja.text.textContent = t.text;
		polja.cta.firstChild.textContent = t.cta + ' ';
		polja.cta.href = t.url;

		izbirni.forEach( ( el ) => {
			const on = el.dataset.id === id;
			el.classList.toggle( 'on', on );
			if ( el.classList.contains( 'chip' ) ) {
				el.setAttribute( 'aria-current', on ? 'true' : 'false' );
			}
		} );
	}

	izbirni.forEach( ( el ) => {
		const id = el.dataset.id;
		el.addEventListener( 'mouseenter', () => izberi( id ) );
		el.addEventListener( 'focus', () => izberi( id ) );
		el.addEventListener( 'click', ( dogodek ) => {
			// Predmeti s pravo stranjo se odprejo takoj (privzeto vedenje povezave).
			if ( ( el.getAttribute( 'href' ) || '' ).charAt( 0 ) !== '#' ) {
				return;
			}
			// Sidra (npr. glavna tablica) samo izberejo predmet in pokažejo panel.
			dogodek.preventDefault();
			izberi( id );
			const r = panel.getBoundingClientRect();
			if ( r.bottom > window.innerHeight || r.top < 0 ) {
				panel.scrollIntoView( {
					behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth',
					block: 'nearest',
				} );
			}
		} );
	} );
} )();

<?php
/**
 * Točke na jasi – en vir podatkov za namizno sceno, mobilni kažipot, glavo in nogo.
 *
 * Položaj (x, y, w, h) je v odstotkih ilustracije, središče točke.
 * Kažipot: širina tablice v px, odmik od levega roba, zasuk in smer puščice (r/l).
 * V 6. fazi to postane urejljivo v adminu.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL cilja točke. Stran po slugu, trgovina prek WooCommerce, sicer zasnovan naslov.
 */
function car_modrosti_url( string $pot ): string {
	if ( '' === $pot ) {
		return home_url( '/' );
	}
	if ( 'trgovina' === $pot && function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}
	if ( str_starts_with( $pot, '#' ) ) {
		return $pot;
	}
	$stran = get_page_by_path( $pot );
	return $stran ? get_permalink( $stran ) : home_url( '/' . trim( $pot, '/' ) . '/' );
}

/**
 * Vse točke. Ključ = id.
 *
 * @return array<string, array<string, mixed>>
 */
function car_modrosti_tocke(): array {
	$t = array(
		'domov'       => array(
			'label' => 'Čar modrosti',
			'thing' => 'glavna tablica',
			'x' => 51.4, 'y' => 20.5, 'w' => 38.6, 'h' => 25,
			'text'  => 'Vsaka želja si zasluži prostor, da zraste. Dobrodošli na naši jasi.',
			'cta'   => 'Razišči jaso',
			'pot'   => '#jasa-poti',
		),
		'onas'        => array(
			'label' => 'O nas',
			'thing' => 'srček O nas',
			'x' => 77.4, 'y' => 13.4, 'w' => 8.8, 'h' => 10.5,
			'text'  => 'Kdo smo in kaj nas povezuje: ustvarjalnost, narava, zgodbe in sanje.',
			'cta'   => 'Spoznaj nas',
			'pot'   => 'o-nas',
			'kp'    => array( 196, 121, -3 ),
		),
		'podpora'     => array(
			'label' => 'Podprite nas',
			'thing' => 'srček Podprite nas',
			'x' => 89.6, 'y' => 13.3, 'w' => 11.4, 'h' => 10.5,
			'text'  => 'Vsak prispevek nam pomaga, da lahko še naprej ustvarjamo in se družimo.',
			'cta'   => 'Želim podpreti',
			'pot'   => 'podprite-nas',
			'kp'    => array( 285, 18, 2 ),
		),
		'zgodbe'      => array(
			'label' => 'Zgodbe',
			'thing' => 'čarobna knjiga',
			'x' => 21.5, 'y' => 59.5, 'w' => 22, 'h' => 19,
			'text'  => 'Pravljice za male in velike, ki odpirajo srce in prebujajo domišljijo.',
			'cta'   => 'Beri zgodbe',
			'pot'   => 'zgodbe',
			'kp'    => array( 219, 59, 2.5 ),
		),
		'trgovinica'  => array(
			'label' => 'Trgovinica',
			'thing' => 'kozarec z zlatniki',
			'x' => 39.9, 'y' => 50.7, 'w' => 12.3, 'h' => 24,
			'text'  => 'Izdelki z naših delavnic in drobna darila, s katerimi podprete društvo.',
			'cta'   => 'V trgovinico',
			'pot'   => 'trgovina',
			'kp'    => array( 260, 34, 2 ),
		),
		'ustvarjanje' => array(
			'label' => 'Ustvarjanje',
			'thing' => 'lonček s čopiči',
			'x' => 52.8, 'y' => 51, 'w' => 11.4, 'h' => 28,
			'text'  => 'Ustvarjalne delavnice in projekti iz naravnih materialov.',
			'cta'   => 'Ustvarjajmo',
			'pot'   => 'ustvarjanje',
			'kp'    => array( 274, 91, -2 ),
		),
		'ideje'       => array(
			'label' => 'Ideje',
			'thing' => 'svetilka',
			'x' => 68.5, 'y' => 51.3, 'w' => 11.4, 'h' => 30,
			'text'  => 'Navdih za ustvarjanje doma: preprosti projekti, ki prižgejo lučko.',
			'cta'   => 'Odkrij ideje',
			'pot'   => 'ideje',
			'kp'    => array( 190, 77, 3 ),
		),
		'dogodki'     => array(
			'label' => 'Dogodki',
			'thing' => 'koledar',
			'x' => 88.1, 'y' => 55.2, 'w' => 15, 'h' => 23.5,
			'text'  => 'Prihajajoče delavnice, pravljični večeri in srečanja v naravi.',
			'cta'   => 'Poglej koledar',
			'pot'   => 'dogodki',
			'kp'    => array( 230, 108, -2.5 ),
		),
		'vtisi'       => array(
			'label' => 'Skrinja vtisov',
			'thing' => 'skrinjica',
			'x' => 13.9, 'y' => 81.3, 'w' => 20.6, 'h' => 18,
			'text'  => 'Preberite, kaj so ob obisku zapisali drugi, in dodajte svoj vtis.',
			'cta'   => 'Odpri skrinjo vtisov',
			'pot'   => 'knjiga-vtisov',
			'kp'    => array( 293, 13, 2.5 ),
		),
		'povejte'     => array(
			'label' => 'Povejte nam',
			'thing' => 'tablica z videom',
			'x' => 48.5, 'y' => 83.2, 'w' => 23.6, 'h' => 13.5,
			'text'  => 'Posnemite kratek video ali nam napišite, kaj si mislite o nas.',
			'cta'   => 'Povej nam',
			'pot'   => 'povejte-nam',
			'kp'    => array( 318, 64, -1.5 ),
			'video' => true,
		),
		'misli'       => array(
			'label' => 'Vaše misli',
			'thing' => 'tablica Vaše misli',
			'x' => 92.4, 'y' => 75.4, 'w' => 12.8, 'h' => 11,
			'text'  => 'Prostor za vaše predloge, želje in ideje za nove delavnice.',
			'cta'   => 'Deli misel',
			'pot'   => 'vase-misli',
			'kp'    => array( 250, 100, -3 ),
		),
	);

	// Začasno združeno v Knjigo vtisov (podatki ostanejo, da jih lahko kasneje vrnemo).
	foreach ( car_modrosti_skrite_tocke() as $skrita ) {
		unset( $t[ $skrita ] );
	}

	foreach ( $t as $id => &$tocka ) {
		$tocka['id']      = $id;
		$tocka['url']     = car_modrosti_url( $tocka['pot'] );
		$stran            = ( '' !== $tocka['pot'] && ! str_starts_with( $tocka['pot'], '#' ) ) ? get_page_by_path( $tocka['pot'] ) : null;
		$tocka['page_id'] = $stran ? (int) $stran->ID : 0;
		if ( 'trgovina' === $tocka['pot'] && function_exists( 'wc_get_page_id' ) ) {
			$tocka['page_id'] = max( 0, (int) wc_get_page_id( 'shop' ) );
		}
	}
	unset( $tocka );

	return apply_filters( 'car_modrosti_tocke', $t );
}

/**
 * Točke, ki so trenutno skrite (Povejte nam in Vaše misli sta združeni v Knjigo vtisov).
 * Za vrnitev točke jo odstrani s seznama.
 */
function car_modrosti_skrite_tocke(): array {
	return array( 'povejte', 'misli' );
}

/**
 * Vrstni red tablic na mobilnem kažipotu (primer 7).
 */
function car_modrosti_kazipot_vrstni_red(): array {
	return array( 'onas', 'zgodbe', 'ustvarjanje', 'ideje', 'dogodki', 'trgovinica', 'povejte', 'vtisi', 'misli', 'podpora' );
}

<?php
/**
 * Kažipot – narisane lesene tablice (mobilni primer 7).
 *
 * Oblike so SVG, besedilo je pravo besedilo, zato so tablice ostre in urejljive.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Barvne sheme lesa. Obe shemi sta poenoteni na zlati les; parameter ostaja za morebitne različice.
 */
function car_modrosti_les( string $shema = 'gozd' ): array {
	$sheme = array(
		// Enoten les povsod (jasa, glava, meni, Zgodbe) – barve iz dizajna »Zlati sij«.
		'gozd' => array( 'grad' => array( '#F3D9A8', '#E4C08A', '#CFA167' ), 'rob' => '#7A5528', 'zebelj' => '#4A3A24', 'crnilo' => '#3B3A1E' ),
		'sij'  => array( 'grad' => array( '#F3D9A8', '#E4C08A', '#CFA167' ), 'rob' => '#7A5528', 'zebelj' => '#4A3A24', 'crnilo' => '#3B3A1E' ),
	);
	return $sheme[ $shema ] ?? $sheme['gozd'];
}

/**
 * Skupne SVG definicije: lesni gradient in trije filtri za letnice (različen seed).
 * $pfx loči definicije, kadar je na strani več kažipotov (npr. glava + Zgodbe).
 */
function car_modrosti_kazipot_defs( string $pfx = 'kp', string $shema = 'gozd' ): string {
	$les    = car_modrosti_les( $shema );
	$filtri = '';
	foreach ( array( 3, 10, 17 ) as $i => $seed ) {
		$filtri .= sprintf(
			'<filter id="%3$swood%1$d" x="0" y="0" width="100%%" height="100%%" color-interpolation-filters="sRGB">'
			. '<feTurbulence type="fractalNoise" baseFrequency="0.006 0.21" numOctaves="4" seed="%2$d" result="n"/>'
			. '<feColorMatrix in="n" type="matrix" values="0 0 0 0 0.32  0 0 0 0 0.18  0 0 0 0 0.08  1.6 0 0 0 -0.8" result="g"/>'
			. '<feComposite in="g" in2="SourceGraphic" operator="in" result="gi"/>'
			. '<feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="gi"/></feMerge></filter>',
			$i,
			$seed,
			esc_attr( $pfx )
		);
	}
	return '<svg class="kp-defs" width="0" height="0" aria-hidden="true" focusable="false"><defs>'
		. '<linearGradient id="' . esc_attr( $pfx ) . 'grad" x1="0" y1="0" x2="0" y2="1">'
		. '<stop offset="0" stop-color="' . $les['grad'][0] . '"/><stop offset=".55" stop-color="' . $les['grad'][1] . '"/><stop offset="1" stop-color="' . $les['grad'][2] . '"/>'
		. '</linearGradient>' . $filtri
		. '<filter id="' . esc_attr( $pfx ) . 'burn" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="2.4"/></filter>'
		. car_modrosti_kora_defs( esc_attr( $pfx ) . 'kora', esc_attr( $pfx ) . 'korat' )
		. '</defs></svg>';
}

/**
 * Srček za besedilom tablice.
 */
function car_modrosti_srcek( string $razred = 'kp-h' ): string {
	return '<svg class="' . esc_attr( $razred ) . '" viewBox="0 0 24 22" aria-hidden="true" focusable="false"><path d="M12 20C5 14 2 10.5 2 7a4.8 4.8 0 0 1 10-2.4A4.8 4.8 0 0 1 22 7c0 3.5-3 7-10 13Z"/></svg>';
}

/**
 * Ikona filmske klapne (Povejte nam).
 */
function car_modrosti_klapna(): string {
	return '<svg class="kp-c" viewBox="0 0 30 26" aria-hidden="true" focusable="false"><rect x="2" y="9" width="26" height="15" rx="2" fill="#3A3A38"/><path d="M2 3.5 27 0l1 5.5L3 9Z" fill="#3A3A38"/><path d="M6 3 9 8M12 2l3 5M18 1.2 21 6" stroke="#E8E2D4" stroke-width="2.4"/><path d="M12.5 12.5v8l6-4z" fill="#E8E2D4"/></svg>';
}

/**
 * SVG lesene tablice s puščico (brez besedila).
 */
function car_modrosti_tablica_svg( int $w, string $smer, int $seed, int $i, string $pfx = 'kp', string $shema = 'gozd' ): string {
	$z = car_modrosti_tablica_zebelj( $w, $smer );
	return car_modrosti_deska_svg(
		$w,
		62,
		$smer,
		$seed,
		array(
			'pfx'    => $pfx,
			'les'    => $i,
			'zeblji' => array( array( $z, 10 ), array( $z, 52 ) ),
		)
	);
}

/**
 * X žeblja na tablici – tam tablica sede na drog.
 */
function car_modrosti_tablica_zebelj( int $w, string $smer ): int {
	return (int) round( 'r' === $smer ? $w * 0.38 : $w * 0.62 );
}

/**
 * Ena tablica kažipota kot povezava (prva stran, mobilno).
 */
function car_modrosti_tablica( array $t, int $i ): string {
	list( $w, $odmik, $zasuk ) = $t['kp'];
	$smer = 0 === $i % 2 ? 'r' : 'l';

	return sprintf(
		'<a class="kp-a %1$s" href="%2$s" style="width:%3$s%%;margin-left:%4$s%%;--kp-r:%5$sdeg">%6$s<span class="kp-t">%7$s%8$s%9$s</span></a>',
		$smer,
		esc_url( $t['url'] ),
		round( $w / 390 * 100, 2 ),
		round( $odmik / 390 * 100, 2 ),
		esc_attr( (string) $zasuk ),
		car_modrosti_tablica_svg( $w, $smer, crc32( $t['id'] ), $i ),
		empty( $t['video'] ) ? '' : car_modrosti_klapna(),
		esc_html( $t['label'] ),
		car_modrosti_srcek()
	);
}

/**
 * Glavna tablica na vrhu kažipota (naslov + slogan).
 */
function car_modrosti_kazipot_vrh( ?string $naslov = null, ?string $podnapis = null, string $pfx = 'kp', string $shema = 'gozd', string $naslov_tag = 'span' ): string {
	$naslov   = $naslov ?? ( get_bloginfo( 'name' ) ?: 'Čar modrosti' );
	$podnapis = $podnapis ?? car_modrosti_slogan();
	$vitica = '<svg class="kp-vine %s" viewBox="0 0 70 60" aria-hidden="true" focusable="false"><path d="M4 4C14 18 20 30 34 40S58 52 66 56" fill="none" stroke="#4E6B2E" stroke-width="2"/><g fill="#6C8C3C" stroke="#3F5A24" stroke-width=".8"><path d="M12 14c-6-1-9 3-9 7 5 0 9-2 9-7Z"/><path d="M20 24c2-6 8-7 11-5-2 5-6 7-11 5Z"/><path d="M30 37c-6 0-9 4-8 8 5-1 8-3 8-8Z"/><path d="M44 45c3-5 9-5 11-2-3 4-7 5-11 2Z"/><path d="M56 52c-3 4-2 7 1 8 2-3 2-6-1-8Z"/></g></svg>';

	return '<div class="kp-top">'
		. car_modrosti_deska_svg( 352, 150, 'n', crc32( 'vrh' . $naslov ), array( 'pfx' => $pfx, 'les' => 1, 'zeblji' => array( array( 176, 20 ), array( 176, 128 ) ) ) )
		. ( true ? str_replace( array( '#4E6B2E', '#6C8C3C', '#3F5A24' ), array( '#6E7F3C', '#93A35C', '#5F6B2E' ), sprintf( $vitica, 'vl' ) . sprintf( $vitica, 'vr' ) ) : sprintf( $vitica, 'vl' ) . sprintf( $vitica, 'vr' ) )
		. '<' . $naslov_tag . ' class="kp-tt">' . esc_html( $naslov ) . '</' . $naslov_tag . '>'
		. '<svg class="kp-div" viewBox="0 0 220 22" aria-hidden="true" focusable="false"><path d="M4 11h86M130 11h86" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M110 19C103 13 100 10 100 7a4.6 4.6 0 0 1 10-2.3A4.6 4.6 0 0 1 120 7c0 3-3 6-10 12Z" fill="none" stroke="currentColor" stroke-width="2"/></svg>'
		. ( '' === $podnapis ? '' : '<span class="kp-tag">' . esc_html( $podnapis ) . '</span>' )
		. '</div>';
}

/**
 * Slogan: opis spletnega mesta ali privzeti stavek iz dizajna.
 */
function car_modrosti_slogan(): string {
	$opis = get_bloginfo( 'description' );
	return $opis ?: 'Vsaka želja si zasluži prostor, da zraste.';
}

/**
 * Logotip za glavo podstrani: obešena lesena tablica »Čar modrosti« (enaka kot vrh kažipota).
 * Vključuje SVG definicije, zato naj bo na strani samo enkrat.
 */
function car_modrosti_logo(): string {
	$les   = car_modrosti_les();
	return car_modrosti_kazipot_defs()
		. '<a class="car-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">'
		. '<span class="car-logo-verige" aria-hidden="true"></span>'
		. car_modrosti_deska_svg( 352, 150, 'n', 7, array( 'pfx' => 'kp', 'les' => 1, 'luknje' => array( array( 60, 30 ), array( 292, 30 ) ) ) )
		. '<span class="car-logo-ime">' . esc_html( get_bloginfo( 'name' ) ?: 'Čar modrosti' ) . '</span>'
		. '<svg class="car-logo-crta" viewBox="0 0 220 22" aria-hidden="true" focusable="false"><path d="M4 11h86M130 11h86" stroke="' . $les['crnilo'] . '" stroke-width="2" stroke-linecap="round"/><path d="M110 19C103 13 100 10 100 7a4.6 4.6 0 0 1 10-2.3A4.6 4.6 0 0 1 120 7c0 3-3 6-10 12Z" fill="none" stroke="' . $les['crnilo'] . '" stroke-width="2"/></svg>'
		. '</a>';
}

/**
 * Lesene tablice kot CSS slike (za meni): enak les, letnice, obroba in žeblji kot na kažipotu.
 *
 * --car-deska    ravna deska (meni v glavi; raztegne se na širino napisa)
 * --car-deska-r  tablica s puščico desno (celozaslonski meni)
 * --car-deska-l  tablica s puščico levo
 */
function car_modrosti_deske_css(): string {
	$les = car_modrosti_les();
	$url = static fn( string $svg ): string => 'url("data:image/svg+xml,' . strtr( str_replace( '"', "'", $svg ), array( '%' => '%25', '#' => '%23', '<' => '%3C', '>' => '%3E' ) ) . '")';
	$css = '';
	// Vse deske (meni, naslovi, celozaslonski meni) so iz iste serije fotografij.
	for ( $k = 0; $k < 10; $k++ ) {
		$css .= '--car-deska-' . ( $k + 1 ) . ':url("' . esc_url( car_modrosti_deska_foto( $k ) ) . '");';
	}
	for ( $k = 0; $k < 5; $k++ ) {
		$css .= '--car-deska-r' . ( $k + 1 ) . ':url("' . esc_url( car_modrosti_deska_foto( $k + 2 ) ) . '");';
		$css .= '--car-deska-l' . ( $k + 1 ) . ':url("' . esc_url( car_modrosti_deska_foto( $k + 5 ) ) . '");';
	}
	$css .= '--car-tabla:url("' . esc_url( car_modrosti_deska_foto( 0, true ) ) . '");';
	return ':root{' . $css . '--car-deska:var(--car-deska-1);--car-deska-r:var(--car-deska-r1);--car-deska-l:var(--car-deska-l1);--car-les-rob:' . $les['rob'] . ';--car-zebelj:' . $les['zebelj'] . ';--car-crnilo:' . $les['crnilo'] . '}';
}

/**
 * Tablice kot CSS datoteka v uploads (brskalnik jo shrani). Ključ = različica teme + čas spremembe generatorja.
 * Vrne URL ali null, če pisanje ne uspe.
 */
function car_modrosti_deske_datoteka(): ?string {
	$up = wp_upload_dir( null, false );
	if ( ! empty( $up['error'] ) ) {
		return null;
	}
	$kljuc = substr( md5( CAR_MODROSTI_VERSION . filemtime( __DIR__ . '/deske.php' ) . filemtime( __FILE__ ) ), 0, 10 );
	$mapa  = trailingslashit( $up['basedir'] ) . 'car-modrosti';
	$ime   = 'deske-' . $kljuc . '.css';
	if ( ! file_exists( $mapa . '/' . $ime ) ) {
		if ( ! wp_mkdir_p( $mapa ) ) {
			return null;
		}
		foreach ( (array) glob( $mapa . '/deske-*.css' ) as $star ) {
			wp_delete_file( $star );
		}
		if ( false === file_put_contents( $mapa . '/' . $ime, car_modrosti_deske_css() ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return null;
		}
	}
	return trailingslashit( $up['baseurl'] ) . 'car-modrosti/' . $ime;
}

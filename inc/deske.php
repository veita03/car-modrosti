<?php
/**
 * Naravne lesene tablice v slogu naplavljenega lesa: mehko valovit obris z
 * izboklinami, temno lubje na robu (debelejše spodaj), svetla sredina z
 * letnicami, grčo, razpokami in tu pa tam mahom. Vsaka tablica je drugačna
 * (seed), a ob vsakem nalaganju enaka.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zgladi zaprt seznam točk v pot (Catmull-Rom → kubične Bézierjeve krivulje).
 *
 * @param array<int, array{0: float, 1: float}> $p  Točke.
 * @param callable                               $fx Preslikava x (zrcaljenje).
 */
function car_modrosti_gladka_pot( array $p, callable $fx ): string {
	$n = count( $p );
	$d = 'M' . $fx( $p[0][0] ) . ' ' . round( $p[0][1], 1 );
	for ( $i = 0; $i < $n; $i++ ) {
		$p0 = $p[ ( $i - 1 + $n ) % $n ];
		$p1 = $p[ $i ];
		$p2 = $p[ ( $i + 1 ) % $n ];
		$p3 = $p[ ( $i + 2 ) % $n ];
		$d .= 'C' . $fx( $p1[0] + ( $p2[0] - $p0[0] ) / 6 ) . ' ' . round( $p1[1] + ( $p2[1] - $p0[1] ) / 6, 1 )
			. ' ' . $fx( $p2[0] - ( $p3[0] - $p1[0] ) / 6 ) . ' ' . round( $p2[1] - ( $p3[1] - $p1[1] ) / 6, 1 )
			. ' ' . $fx( $p2[0] ) . ' ' . round( $p2[1], 1 );
	}
	return $d . 'Z';
}

/**
 * Oblika tablice. $smer: 'r' zožana proti desni (kaže desno), 'l' proti levi, 'n' ravna.
 *
 * @return array{zunaj:string, notri:string, zrna:string[], razpoke:string[], grca:?array, mah:array, odtenek:float}
 */
function car_modrosti_deska_oblika( int $w, int $h, int $seed, string $smer ): array {
	mt_srand( $seed );
	$r = static fn( float $a, float $b ): float => $a + ( $b - $a ) * mt_rand() / mt_getrandmax();

	// Pri velikih tablicah lubje in izbokline ne rastejo sorazmerno (ostane prostor za napis).
	$hk      = $h <= 70 ? $h : 70 + ( $h - 70 ) * .4;
	$amp     = $hk * $r( .045, .075 );  // velikost izboklin
	$m       = $amp + 1.6;              // rob platna
	$cx      = $w / 2;
	$cy      = $h / 2;
	$a       = $w / 2 - $m;
	$b       = $h / 2 - $m;
	$exp     = $r( 3.2, 5.2 );          // kako oglati so konci (višje = bolj pravokotno)
	$puscica = 'n' !== $smer;

	// Izbokline: vsota nizkih frekvenc z naključnimi fazami.
	$val = array();
	foreach ( array( 2, 3, 4, 5, 6, 7, 9 ) as $k ) {
		$val[] = array( $k, $r( 0, 6.283 ), $r( .25, 1 ) / sqrt( $k ) );
	}
	$vsota = array_sum( array_column( $val, 2 ) );
	// Drobna hrapavost lubja.
	$hrap = array();
	foreach ( array( 13, 17, 23, 29 ) as $k ) {
		$hrap[] = array( $k, $r( 0, 6.283 ) );
	}
	// Debelina lubja: osnova + spodaj več + rahlo valovanje.
	$kora0 = $hk * $r( .075, .1 );
	$kora1 = $hk * $r( .05, .09 );
	$korav = array( array( 2, $r( 0, 6.283 ) ), array( 3, $r( 0, 6.283 ) ), array( 5, $r( 0, 6.283 ) ) );

	$n    = 48;
	$baza = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$t = 2 * M_PI * $i / $n;
		$c = cos( $t );
		$s = sin( $t );
		$x = $a * ( $c < 0 ? -1 : 1 ) * pow( abs( $c ), 2 / $exp );
		$y = $b * ( $s < 0 ? -1 : 1 ) * pow( abs( $s ), 2 / $exp );
		if ( $puscica ) {
			// Zožitev proti konici (desno), mehko zaobljena konica.
			$u  = ( $x / $a + 1 ) / 2;
			$y *= $u < .62 ? 1 : 1 - .6 * pow( ( $u - .62 ) / .38, 1.6 );
		}
		$baza[] = array( $cx + $x, $cy + $y, $t );
	}

	$zunaj = array();
	$notri = array();
	for ( $i = 0; $i < $n; $i++ ) {
		list( $x, $y, $t ) = $baza[ $i ];
		$pa = $baza[ ( $i - 1 + $n ) % $n ];
		$pb = $baza[ ( $i + 1 ) % $n ];
		$tx = $pb[0] - $pa[0];
		$ty = $pb[1] - $pa[1];
		$l  = max( .001, sqrt( $tx * $tx + $ty * $ty ) );
		$nx = $ty / $l;
		$ny = -$tx / $l;

		$dv = 0;
		foreach ( $val as $v ) {
			$dv += sin( $v[0] * $t + $v[1] ) * $v[2];
		}
		$dv = $dv / $vsota * $amp * 1.6;
		$dh = 0;
		foreach ( $hrap as $v ) {
			$dh += sin( $v[0] * $t + $v[1] );
		}
		$dh = $dh / 4 * $hk * .012;

		$kd = $kora0 + $kora1 * max( 0, sin( $t ) ) ** 2;
		foreach ( $korav as $v ) {
			$kd += sin( $v[0] * $t + $v[1] ) * $hk * .016;
		}
		$kd = max( $hk * .05, $kd );

		$ox      = $x + $nx * $dv;
		$oy      = $y + $ny * $dv;
		$zunaj[] = array( $ox + $nx * $dh, $oy + $ny * $dh );
		$notri[] = array( $ox - $nx * $kd, $oy - $ny * $kd );
	}

	$zrcali = 'l' === $smer;
	$fx     = static fn( float $x ): float => round( $zrcali ? $w - $x : $x, 1 );

	// Meje svetle sredine (za letnice in grčo).
	$nx0 = min( array_column( $notri, 0 ) );
	$nx1 = max( array_column( $notri, 0 ) );
	$ny0 = min( array_column( $notri, 1 ) );
	$ny1 = max( array_column( $notri, 1 ) );
	$sir = $nx1 - $nx0;
	$vis = $ny1 - $ny0;

	// Letnice: dolge, valovite črte vzdolž tablice.
	$zrna = array();
	$st   = (int) round( $r( 4, 7 ) );
	for ( $k = 0; $k < $st; $k++ ) {
		$y  = $ny0 + $vis * ( ( $k + $r( .2, .8 ) ) / $st );
		$xa = $nx0 - 4 + $r( 0, $sir * .25 );
		$xb = $nx1 + 4 - $r( 0, $sir * .25 );
		$z  = 'M' . $fx( $xa ) . ' ' . round( $y, 1 );
		for ( $s = 1; $s <= 5; $s++ ) {
			$y += $r( -1.4, 1.4 ) * $h / 50;
			$z .= ' Q' . $fx( $xa + ( $xb - $xa ) * ( $s - .5 ) / 5 ) . ' ' . round( $y + $r( -1.6, 1.6 ) * $h / 50, 1 ) . ' ' . $fx( $xa + ( $xb - $xa ) * $s / 5 ) . ' ' . round( $y, 1 );
		}
		$zrna[] = $z;
	}

	// Razpoke vzdolž vlaken, od roba navznoter.
	$razpoke = array();
	$st      = (int) round( $r( 1, 3 ) );
	for ( $k = 0; $k < $st; $k++ ) {
		$z_leve    = $r( 0, 1 ) < .5;
		$x         = $z_leve ? $nx0 + $r( 0, 4 ) : $nx1 - $r( 0, 4 );
		$y         = $ny0 + $vis * $r( .2, .8 );
		$dol       = $r( $w * .05, $w * .18 ) * ( $z_leve ? 1 : -1 );
		$razpoke[] = 'M' . $fx( $x ) . ' ' . round( $y, 1 )
			. ' Q' . $fx( $x + $dol * .5 ) . ' ' . round( $y + $r( -1.5, 1.5 ), 1 )
			. ' ' . $fx( $x + $dol ) . ' ' . round( $y + $r( -2, 2 ), 1 );
	}

	// Grča: blizu enega od koncev, da ne moti napisa.
	$grca = null;
	if ( $r( 0, 1 ) < .6 ) {
		$rx   = $r( $h * .05, $h * .09 );
		$gx   = $r( 0, 1 ) < .5 ? $r( $nx0 + $sir * .06, $nx0 + $sir * .2 ) : $r( $nx1 - $sir * .2, $nx1 - $sir * .06 );
		$grca = array( $fx( $gx ), round( $r( $ny0 + $vis * .3, $ny1 - $vis * .3 ), 1 ), round( $rx, 1 ), round( $rx * $r( .45, .65 ), 1 ) );
	}

	// Mah: šopki na zgornjem (večkrat) ali spodnjem robu.
	$mah = array();
	$st  = $r( 0, 1 ) < .7 ? (int) round( $r( 1, 2.2 ) ) : 0;
	for ( $k = 0; $k < $st; $k++ ) {
		$i   = (int) round( $r( 0, 1 ) < .65 ? $r( $n * .58, $n * .92 ) : $r( $n * .1, $n * .42 ) ) % $n;
		$ras = (int) round( $r( 2, 4 ) );
		for ( $j = -$ras; $j <= $ras; $j++ ) {
			$p   = $zunaj[ ( $i + $j + $n ) % $n ];
			$q   = $notri[ ( $i + $j + $n ) % $n ];
			$kaj = 1 - abs( $j ) / ( $ras + 1 );
			$kos = (int) round( $r( 4, 7 ) );
			for ( $o = 0; $o < $kos; $o++ ) {
				$f     = $r( -.05, .7 );
				$mah[] = array(
					$fx( $p[0] + ( $q[0] - $p[0] ) * $f + $r( -2.5, 2.5 ) ),
					round( $p[1] + ( $q[1] - $p[1] ) * $f + $r( -1.5, 1.5 ), 1 ),
					round( $hk * $r( .03, .06 ) * ( .45 + $kaj ), 1 ),
					(int) floor( $r( 0, 3.99 ) ),
				);
			}
		}
	}

	return array(
		'zunaj'   => car_modrosti_gladka_pot( $zunaj, $fx ),
		'notri'   => car_modrosti_gladka_pot( $notri, $fx ),
		'zrna'    => $zrna,
		'razpoke' => $razpoke,
		'grca'    => $grca,
		'mah'     => $mah,
		'odtenek' => round( $r( -1, 1 ), 2 ),
	);
}

/**
 * URL fotografije lesene deske z mahom (ena serija za vso stran).
 * $velika = true: širša tabla (logotip, velike table).
 */
function car_modrosti_deska_foto( int $seed, bool $velika = false ): string {
	$ime = $velika ? 'velika-' . ( 1 + $seed % 2 ) : 'deska-' . ( 1 + $seed % 6 );
	return car_modrosti_deska_url( $ime );
}

/**
 * URL slike deske z različico (sprememba slike = nov URL).
 */
function car_modrosti_deska_url( string $ime ): string {
	$pot = 'assets/images/deske/' . $ime . '.webp';
	return add_query_arg( 'v', (string) @filemtime( get_theme_file_path( $pot ) ), get_theme_file_uri( $pot ) );
}

/**
 * Tablica iz fotografije: ravna deska je cela fotografija, deska s konico je
 * fotografija, obrezana na obris s konico. Žeblji in luknje ostanejo.
 */
function car_modrosti_deska_foto_svg( int $w, int $h, string $smer, int $seed, array $f, array $o ): string {
	$les  = car_modrosti_les();
	$id   = esc_attr( ( $o['pfx'] ?? 'kp' ) . 'f' . $seed . '_' . $w . $smer );
	$src  = esc_url( $h > 100 ? car_modrosti_deska_url( 'velika-' . ( $w / $h < 3.2 ? 1 : 2 ) ) : car_modrosti_deska_foto( $seed ) );
	$flip = $seed % 2 ? ' transform="translate(' . $w . ' 0) scale(-1 1)"' : '';
	$svg  = '<svg class="' . esc_attr( $o['razred'] ?? 'kp-pl' ) . '" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">';
	if ( 'n' === $smer ) {
		$svg .= '<image href="' . $src . '" width="' . $w . '" height="' . $h . '" preserveAspectRatio="none"' . $flip . '/>';
	} else {
		$svg .= '<defs><clipPath id="' . $id . '"><path d="' . $f['zunaj'] . '"/></clipPath></defs>'
			. '<g clip-path="url(#' . $id . ')"><image href="' . $src . '" x="-' . round( $w * .04 ) . '" y="-' . round( $h * .1 ) . '" width="' . round( $w * 1.08 ) . '" height="' . round( $h * 1.2 ) . '" preserveAspectRatio="none"' . $flip . '/></g>'
			. '<path d="' . $f['zunaj'] . '" fill="none" stroke="#4A2A10" stroke-width="1.4" opacity=".75" vector-effect="non-scaling-stroke"/>';
	}
	foreach ( $o['luknje'] ?? array() as $z ) {
		$rz   = $h > 70 ? 5 : 3.4;
		$ry   = round( $rz * .85, 1 );
		$svg .= '<ellipse cx="' . $z[0] . '" cy="' . $z[1] . '" rx="' . $rz . '" ry="' . $ry . '" fill="#2A1808"/>';
	}
	foreach ( $o['zeblji'] ?? array() as $z ) {
		$rz   = $h > 70 ? 3.8 : 3;
		$svg .= '<circle cx="' . $z[0] . '" cy="' . $z[1] . '" r="' . $rz . '" fill="' . $les['zebelj'] . '"/><circle cx="' . ( $z[0] - .9 ) . '" cy="' . ( $z[1] - .9 ) . '" r="' . round( $rz * .3, 1 ) . '" fill="#9C8B76"/>';
	}
	return $svg . '</svg>';
}

/**
 * SVG tablice.
 *
 * $o['pfx']        predpona skupnih definicij (gradienti, letnice, lubje, ožig) – za tablice v HTML
 * $o['les']        številka filtra letnic (0–2)
 * $o['samostojna'] true = vse definicije v SVG (za CSS sliko)
 * $o['zeblji']     seznam [x, y] žebljev
 * $o['luknje']     seznam [x, y] lukenj za vrv
 * $o['mah']        false = brez mahu
 * $o['razred']     CSS razred
 */
function car_modrosti_deska_svg( int $w, int $h, string $smer, int $seed, array $o = array() ): string {
	$les  = car_modrosti_les();
	$f    = car_modrosti_deska_oblika( $w, $h, $seed, $smer );
	$sam  = ! empty( $o['samostojna'] );
	if ( ! $sam ) {
		return car_modrosti_deska_foto_svg( $w, $h, $smer, $seed, $f, $o );
	}
	$pfx  = $sam ? '' : esc_attr( $o['pfx'] ?? 'kp' );
	$clip = $sam ? 'c' : $pfx . 'c' . $seed . '_' . $w;
	$grad = $sam ? 'g' : $pfx . 'grad';
	$wood = $sam ? 'w' : $pfx . 'wood' . ( (int) ( $o['les'] ?? 1 ) % 3 );
	$burn = $sam ? 'b' : $pfx . 'burn';
	$kora = $sam ? 'k' : $pfx . 'kora';
	$korf = $sam ? 'kt' : $pfx . 'korat';
	$ozig = round( max( 5, $h * .13 ), 1 );

	$io   = $clip . 'o';
	$ii   = $clip . 'i';
	$defs = '<path id="' . $io . '" d="' . $f['zunaj'] . '"/><path id="' . $ii . '" d="' . $f['notri'] . '"/>'
		. '<clipPath id="' . $clip . '"><use href="#' . $ii . '"/></clipPath>';
	if ( $sam ) {
		$defs .= car_modrosti_les_defs( 'g', 'w', 'b', $h > 70 ? '0.004 0.09' : '0.007 0.22', 10 + $seed % 7 )
			. car_modrosti_kora_defs( 'k', 'kt', 20 + $seed % 5 );
	}

	$svg = $sam
		? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none">'
		: '<svg class="' . esc_attr( $o['razred'] ?? 'kp-pl' ) . '" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true" focusable="false">';
	$svg .= '<defs>' . $defs . '</defs>';

	// Lubje, nato svetla sredina.
	$svg .= '<use href="#' . $io . '" fill="url(#' . $kora . ')" filter="url(#' . $korf . ')"/>';
	$svg .= '<use href="#' . $ii . '" fill="url(#' . $grad . ')" filter="url(#' . $wood . ')"/>';
	$svg .= '<g clip-path="url(#' . $clip . ')">';
	if ( $f['odtenek'] > 0 ) {
		$svg .= '<rect width="100%" height="100%" fill="#6B3E16" opacity="' . round( $f['odtenek'] * .12, 3 ) . '"/>';
	} else {
		$svg .= '<rect width="100%" height="100%" fill="#FFF3D8" opacity="' . round( -$f['odtenek'] * .16, 3 ) . '"/>';
	}
	$svg .= '<g fill="none" stroke="rgba(110,66,28,.26)">';
	foreach ( $f['zrna'] as $z ) {
		$svg .= '<path d="' . $z . '"/>';
	}
	$svg .= '</g>';
	if ( $f['grca'] ) {
		list( $gx, $gy, $grx, $gry ) = $f['grca'];
		$svg .= '<ellipse cx="' . $gx . '" cy="' . $gy . '" rx="' . ( $grx + 3 ) . '" ry="' . ( $gry + 1.8 ) . '" fill="none" stroke="rgba(110,66,28,.28)"/>'
			. '<ellipse cx="' . $gx . '" cy="' . $gy . '" rx="' . $grx . '" ry="' . $gry . '" fill="rgba(96,54,20,.4)"/>';
	}
	$svg .= '<g fill="none" stroke="rgba(70,38,14,.55)" stroke-width="1.1" stroke-linecap="round">';
	foreach ( $f['razpoke'] as $z ) {
		$svg .= '<path d="' . $z . '"/>';
	}
	$svg .= '</g>';
	// Potemnjen prehod v lubje.
	$svg .= '<use href="#' . $ii . '" fill="none" stroke="#5A3212" stroke-width="' . $ozig . '" opacity=".42" filter="url(#' . $burn . ')"/>';
	$svg .= '</g>';
	$svg .= '<use href="#' . $ii . '" fill="none" stroke="#5A3814" opacity=".55" vector-effect="non-scaling-stroke"/>';
	$svg .= '<use href="#' . $io . '" fill="none" stroke="#3A2210" stroke-width="1.2" opacity=".7" vector-effect="non-scaling-stroke"/>';

	// Mah, po barvah.
	if ( ( $o['mah'] ?? true ) && $f['mah'] ) {
		$zel = array( '#5E6B22', '#7C8B32', '#97A443', '#4B561B' );
		$po  = array();
		foreach ( $f['mah'] as $m ) {
			$po[ $m[3] ] = ( $po[ $m[3] ] ?? '' ) . '<circle cx="' . $m[0] . '" cy="' . $m[1] . '" r="' . $m[2] . '"/>';
		}
		$svg .= '<g opacity=".92">';
		foreach ( $po as $b => $krogi ) {
			$svg .= '<g fill="' . $zel[ $b ] . '">' . $krogi . '</g>';
		}
		$svg .= '</g>';
	}

	foreach ( $o['luknje'] ?? array() as $z ) {
		$rz   = $h > 70 ? 5 : 3.4;
		$ry   = round( $rz * .85, 1 );
		$svg .= '<ellipse cx="' . $z[0] . '" cy="' . $z[1] . '" rx="' . $rz . '" ry="' . $ry . '" fill="#2A1808"/>'
			. '<path d="M' . ( $z[0] - $rz ) . ' ' . $z[1] . 'a' . $rz . ' ' . $ry . ' 0 0 0 ' . ( 2 * $rz ) . ' 0" fill="none" stroke="rgba(255,236,200,.45)" stroke-width="1"/>';
	}
	foreach ( $o['zeblji'] ?? array() as $z ) {
		$rz   = $h > 70 ? 3.8 : 3;
		$svg .= '<circle cx="' . $z[0] . '" cy="' . $z[1] . '" r="' . $rz . '" fill="' . $les['zebelj'] . '"/><circle cx="' . ( $z[0] - .9 ) . '" cy="' . ( $z[1] - .9 ) . '" r="' . round( $rz * .3, 1 ) . '" fill="#9C8B76"/>';
	}
	return $svg . '</svg>';
}

/**
 * Definicije lesa: gradient, letnice (filter) in ožig (zameglitev robu).
 */
function car_modrosti_les_defs( string $grad, string $wood, string $burn, string $freq, int $seed ): string {
	$les = car_modrosti_les();
	return '<linearGradient id="' . $grad . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $les['grad'][0] . '"/><stop offset=".55" stop-color="' . $les['grad'][1] . '"/><stop offset="1" stop-color="' . $les['grad'][2] . '"/></linearGradient>'
		. '<filter id="' . $wood . '" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feTurbulence type="fractalNoise" baseFrequency="' . $freq . '" numOctaves="4" seed="' . $seed . '" result="n"/>'
		. '<feColorMatrix in="n" type="matrix" values="0 0 0 0 0.36  0 0 0 0 0.21  0 0 0 0 0.09  1.5 0 0 0 -0.78" result="r"/><feComposite in="r" in2="SourceGraphic" operator="in" result="ri"/>'
		. '<feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="ri"/></feMerge></filter>'
		. '<filter id="' . $burn . '" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="2.4"/></filter>';
}

/**
 * Definicije lubja: temen gradient in hrapava tekstura s temnimi in svetlimi lisami.
 */
function car_modrosti_kora_defs( string $grad, string $filter, int $seed = 21 ): string {
	return '<linearGradient id="' . $grad . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9A6A3C"/><stop offset=".5" stop-color="#6E4524"/><stop offset="1" stop-color="#4A2C14"/></linearGradient>'
		. '<filter id="' . $filter . '" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">'
		. '<feTurbulence type="fractalNoise" baseFrequency="0.06 0.3" numOctaves="3" seed="' . $seed . '" result="n"/>'
		. '<feColorMatrix in="n" type="matrix" values="0 0 0 0 0.16  0 0 0 0 0.09  0 0 0 0 0.04  2.4 0 0 0 -1.05" result="t"/>'
		. '<feColorMatrix in="n" type="matrix" values="0 0 0 0 0.82  0 0 0 0 0.64  0 0 0 0 0.42  0 2.6 0 0 -1.62" result="s"/>'
		. '<feComposite in="t" in2="SourceGraphic" operator="in" result="ti"/><feComposite in="s" in2="SourceGraphic" operator="in" result="si"/>'
		. '<feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="ti"/><feMergeNode in="si"/></feMerge></filter>';
}

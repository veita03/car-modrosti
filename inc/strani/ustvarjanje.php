<?php
/**
 * Ustvarjanje: knjižnica projektov (/ustvarjanje/) in stran projekta (/projekt/<ime>/).
 *
 * Podatki:
 * - vrsta vsebine car_projekt (javna, /projekt/<ime>/, REST),
 * - taksonomiji tehnika in letni_cas (brez lastnih arhivov: povezava na izraz vodi v
 *   knjižnico z ustreznim filtrom),
 * - meta polja (vsa z _car_projekt_ predpono, urejajo se v okvirju »Podatki o projektu«):
 *   starost, zahtevnost (1–3), čas (min), video (URL), poglavja (»mm:ss Naslov« v vrstici),
 *   potrebuješ (en pripomoček v vrstici), koraki (seznam {naslov, besedilo, namig, slika}),
 *   predloga (ID priponke PDF), izdelek (ID izdelka WooCommerce), dogodek (ID car_dogodek),
 *   primer (1 = primer za prikaz oblikovanja; varno ga je izbrisati).
 *
 * Bloka: car-modrosti/ustvarjanje (knjižnica s filtri) in car-modrosti/projekt (stran projekta).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   Šifranti
   ========================================================================== */

/**
 * Starostne skupine: ključ (v URL in meta) => oznake.
 *
 * @return array<string, array{filter:string, oznaka:string}>
 */
function car_ustvarjanje_starosti(): array {
	return array(
		'3-5' => array(
			'filter' => '3–5 let',
			'oznaka' => '3–5 let',
		),
		'6-9' => array(
			'filter' => '6–9 let',
			'oznaka' => '6–9 let',
		),
		'10'  => array(
			'filter' => '10+ let',
			'oznaka' => '10+ let',
		),
		'vsi' => array(
			'filter' => 'za vso družino',
			'oznaka' => 'za vso družino',
		),
	);
}

/**
 * Zahtevnost 1–3.
 *
 * @return array<int, string>
 */
function car_ustvarjanje_zahtevnosti(): array {
	return array(
		1 => __( 'Lahko', 'car-modrosti' ),
		2 => __( 'Srednje', 'car-modrosti' ),
		3 => __( 'Zahtevno', 'car-modrosti' ),
	);
}

/**
 * Privzeti letni časi (vrstni red v filtru).
 *
 * @return array<string, string>
 */
function car_ustvarjanje_letni_casi(): array {
	return array(
		'pomlad'  => 'Pomlad',
		'poletje' => 'Poletje',
		'jesen'   => 'Jesen',
		'zima'    => 'Zima',
	);
}

/* ==========================================================================
   Registracija
   ========================================================================== */

add_action(
	'init',
	function () {
		register_post_type(
			'car_projekt',
			array(
				'labels'          => array(
					'name'               => __( 'Projekti', 'car-modrosti' ),
					'singular_name'      => __( 'Projekt', 'car-modrosti' ),
					'menu_name'          => __( 'Ustvarjanje', 'car-modrosti' ),
					'all_items'          => __( 'Vsi projekti', 'car-modrosti' ),
					'add_new'            => __( 'Dodaj projekt', 'car-modrosti' ),
					'add_new_item'       => __( 'Dodaj nov projekt', 'car-modrosti' ),
					'edit_item'          => __( 'Uredi projekt', 'car-modrosti' ),
					'new_item'           => __( 'Nov projekt', 'car-modrosti' ),
					'view_item'          => __( 'Poglej projekt', 'car-modrosti' ),
					'search_items'       => __( 'Išči projekte', 'car-modrosti' ),
					'not_found'          => __( 'Ni projektov.', 'car-modrosti' ),
					'not_found_in_trash' => __( 'V košu ni projektov.', 'car-modrosti' ),
					'featured_image'     => __( 'Slika projekta', 'car-modrosti' ),
					'set_featured_image' => __( 'Nastavi sliko projekta', 'car-modrosti' ),
				),
				'description'     => __( 'Ustvarjalni projekti z videom, pripomočki in koraki.', 'car-modrosti' ),
				'public'          => true,
				'show_in_rest'    => true,
				'has_archive'     => false,
				'rewrite'         => array(
					'slug'       => 'projekt',
					'with_front' => false,
				),
				'menu_position'   => 21,
				'menu_icon'       => 'dashicons-art',
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);

		$tax = static function ( string $ime, string $mnozina, string $ednina ): array {
			return array(
				'labels'             => array(
					'name'          => $mnozina,
					'singular_name' => $ednina,
					'menu_name'     => $mnozina,
					'all_items'     => sprintf( /* translators: %s: množina */ __( 'Vse: %s', 'car-modrosti' ), $mnozina ),
					'edit_item'     => sprintf( /* translators: %s: ednina */ __( 'Uredi: %s', 'car-modrosti' ), $ednina ),
					'add_new_item'  => sprintf( /* translators: %s: ednina */ __( 'Dodaj: %s', 'car-modrosti' ), $ednina ),
					'search_items'  => __( 'Išči', 'car-modrosti' ),
					'not_found'     => __( 'Ni najdeno.', 'car-modrosti' ),
				),
				'hierarchical'       => true, // Potrditvena polja v urejevalniku.
				'public'             => true,
				'publicly_queryable' => false, // Brez arhivov: filtrira knjižnica (?tehnika=…).
				'query_var'          => false,
				'rewrite'            => false,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'show_tagcloud'      => false,
			);
		};
		register_taxonomy( 'tehnika', 'car_projekt', $tax( 'tehnika', __( 'Tehnike', 'car-modrosti' ), __( 'Tehnika', 'car-modrosti' ) ) );
		register_taxonomy( 'letni_cas', 'car_projekt', $tax( 'letni_cas', __( 'Letni časi', 'car-modrosti' ), __( 'Letni čas', 'car-modrosti' ) ) );

		car_ustvarjanje_registriraj_meta();

		// Sloga in skripta (bloka ju naložita samo, ko sta na strani).
		$pot = dirname( __DIR__, 2 );
		wp_register_style(
			'car-modrosti-ustvarjanje',
			get_theme_file_uri( 'blocks/ustvarjanje/style.css' ),
			array(),
			CAR_MODROSTI_VERSION . '.' . (int) @filemtime( $pot . '/blocks/ustvarjanje/style.css' ) // phpcs:ignore WordPress.PHP.NoSilencedErrors
		);
		wp_register_script(
			'car-modrosti-ustvarjanje',
			get_theme_file_uri( 'assets/js/ustvarjanje.js' ),
			array(),
			CAR_MODROSTI_VERSION . '.' . (int) @filemtime( $pot . '/assets/js/ustvarjanje.js' ), // phpcs:ignore WordPress.PHP.NoSilencedErrors
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		register_block_type( $pot . '/blocks/ustvarjanje/knjiznica' );
		register_block_type( $pot . '/blocks/ustvarjanje/projekt' );
	}
);

/**
 * Enkratno: privzeti letni časi in osvežitev povezav (/projekt/<ime>/). Teče po »init«,
 * ko so registrirane vse vrste vsebin (tudi tiste z drugih podstrani).
 */
add_action(
	'wp_loaded',
	function () {
		if ( '2' === get_option( 'car_ustvarjanje_namestitev' ) ) {
			return;
		}
		foreach ( car_ustvarjanje_letni_casi() as $slug => $ime ) {
			if ( ! term_exists( $slug, 'letni_cas' ) ) {
				wp_insert_term( $ime, 'letni_cas', array( 'slug' => $slug ) );
			}
		}
		flush_rewrite_rules( false );
		update_option( 'car_ustvarjanje_namestitev', '2', true );
	}
);

/**
 * Meta polja projekta (vsa zaščitena z _ in dostopna prek REST za urednike).
 */
function car_ustvarjanje_registriraj_meta(): void {
	$auth = static fn( $dovoli, $kljuc, $post_id ): bool => current_user_can( 'edit_post', (int) $post_id );

	$polja = array(
		'_car_projekt_starost'    => array( 'string', 'car_ustvarjanje_san_starost' ),
		'_car_projekt_zahtevnost' => array( 'integer', 'car_ustvarjanje_san_zahtevnost' ),
		'_car_projekt_cas'        => array( 'integer', 'car_ustvarjanje_san_cas' ),
		'_car_projekt_video'      => array( 'string', 'car_ustvarjanje_san_url' ),
		'_car_projekt_poglavja'   => array( 'string', 'sanitize_textarea_field' ),
		'_car_projekt_potrebujes' => array( 'string', 'sanitize_textarea_field' ),
		'_car_projekt_predloga'   => array( 'integer', 'absint' ),
		'_car_projekt_izdelek'    => array( 'integer', 'absint' ),
		'_car_projekt_dogodek'    => array( 'integer', 'absint' ),
		'_car_projekt_primer'     => array( 'boolean', 'rest_sanitize_boolean' ),
	);
	foreach ( $polja as $kljuc => $p ) {
		register_post_meta(
			'car_projekt',
			$kljuc,
			array(
				'type'              => $p[0],
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $p[1],
				'auth_callback'     => $auth,
			)
		);
	}
	register_post_meta(
		'car_projekt',
		'_car_projekt_koraki',
		array(
			'type'              => 'array',
			'single'            => true,
			'default'           => array(),
			'sanitize_callback' => 'car_ustvarjanje_san_koraki',
			'auth_callback'     => $auth,
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'naslov'   => array( 'type' => 'string' ),
							'besedilo' => array( 'type' => 'string' ),
							'namig'    => array( 'type' => 'string' ),
							'slika'    => array( 'type' => 'integer' ),
						),
					),
				),
			),
		)
	);
}

/* ---------- Čiščenje vnosov ---------- */

/** @param mixed $v Vrednost. */
function car_ustvarjanje_san_starost( $v ): string {
	$v = sanitize_key( (string) $v );
	return isset( car_ustvarjanje_starosti()[ $v ] ) ? $v : '';
}

/** @param mixed $v Vrednost. */
function car_ustvarjanje_san_zahtevnost( $v ): int {
	return min( 3, max( 1, absint( $v ) ) );
}

/** @param mixed $v Vrednost. */
function car_ustvarjanje_san_cas( $v ): int {
	return min( 1440, absint( $v ) );
}

/** @param mixed $v Vrednost. */
function car_ustvarjanje_san_url( $v ): string {
	return esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) );
}

/**
 * @param mixed $v Seznam korakov.
 * @return array<int, array{naslov:string, besedilo:string, namig:string, slika:int}>
 */
function car_ustvarjanje_san_koraki( $v ): array {
	$izhod = array();
	foreach ( is_array( $v ) ? $v : array() as $k ) {
		if ( ! is_array( $k ) ) {
			continue;
		}
		$korak = array(
			'naslov'   => sanitize_text_field( (string) ( $k['naslov'] ?? '' ) ),
			'besedilo' => sanitize_textarea_field( (string) ( $k['besedilo'] ?? '' ) ),
			'namig'    => sanitize_text_field( (string) ( $k['namig'] ?? '' ) ),
			'slika'    => absint( $k['slika'] ?? 0 ),
		);
		if ( $korak['slika'] && ! wp_attachment_is_image( $korak['slika'] ) ) {
			$korak['slika'] = 0;
		}
		if ( '' === $korak['naslov'] && '' === $korak['besedilo'] ) {
			continue;
		}
		$izhod[] = $korak;
		if ( count( $izhod ) >= 40 ) {
			break;
		}
	}
	return $izhod;
}

/* ==========================================================================
   Pomožne funkcije
   ========================================================================== */

/**
 * URL knjižnice projektov (stran z izrazom »ustvarjanje«).
 */
function car_ustvarjanje_url(): string {
	static $url = null;
	if ( null === $url ) {
		$stran = get_page_by_path( 'ustvarjanje' );
		$url   = $stran && 'publish' === $stran->post_status ? get_permalink( $stran ) : home_url( '/ustvarjanje/' );
	}
	return $url;
}

/**
 * Število s pravilno slovensko množinsko obliko (1 projekt, 2 projekta, 3 projekti, 5 projektov).
 */
function car_ustvarjanje_st_projektov( int $n ): string {
	$m    = $n % 100;
	$oblika = 1 === $m ? 'projekt' : ( 2 === $m ? 'projekta' : ( 3 === $m || 4 === $m ? 'projekti' : 'projektov' ) );
	return $n . ' ' . $oblika;
}

/**
 * Sekunde v »m:ss« ali »h:mm:ss«.
 */
function car_ustvarjanje_cas_zapis( int $s ): string {
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	$s = $s % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
}

/**
 * Minute v berljiv zapis (45 min, 1 h 30 min).
 */
function car_ustvarjanje_minute( int $min ): string {
	if ( $min < 60 ) {
		return $min . ' min';
	}
	$ure = intdiv( $min, 60 );
	$ost = $min % 60;
	return $ure . ' h' . ( $ost ? ' ' . $ost . ' min' : '' );
}

/**
 * Poglavja iz besedila: vsaka vrstica »mm:ss Naslov« (ali »h:mm:ss Naslov«).
 *
 * @return array<int, array{s:int, naslov:string}>
 */
function car_ustvarjanje_poglavja( string $besedilo ): array {
	$izhod = array();
	foreach ( preg_split( '/\R/u', $besedilo ) as $vrstica ) {
		if ( preg_match( '/^\s*(?:(\d{1,2}):)?(\d{1,3}):([0-5]\d)\s*[-–·.:]?\s*(.+?)\s*$/u', $vrstica, $m ) ) {
			$izhod[] = array(
				's'      => (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3],
				'naslov' => $m[4],
			);
		}
	}
	usort( $izhod, static fn( $a, $b ) => $a['s'] <=> $b['s'] );
	return $izhod;
}

/**
 * Seznam vrstic (pripomočki), brez praznih in brez začetnih alinej.
 *
 * @return string[]
 */
function car_ustvarjanje_vrstice( string $besedilo ): array {
	$izhod = array();
	foreach ( preg_split( '/\R/u', $besedilo ) as $vrstica ) {
		$vrstica = trim( preg_replace( '/^\s*[-–•*]\s*/u', '', $vrstica ) );
		if ( '' !== $vrstica ) {
			$izhod[] = $vrstica;
		}
	}
	return $izhod;
}

/**
 * Prepozna video: YouTube, Vimeo ali datoteka (mp4, webm, ogg, mov).
 *
 * @return array{vrsta:string, id:string, src:string, url:string}|null
 */
function car_ustvarjanje_video( string $url ): ?array {
	$url = trim( $url );
	if ( '' === $url ) {
		return null;
	}
	if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		$p = wp_parse_url( home_url() );
		return array(
			'vrsta' => 'youtube',
			'id'    => $m[1],
			'src'   => add_query_arg(
				array(
					'enablejsapi'    => 1,
					'rel'            => 0,
					'modestbranding' => 1,
					'playsinline'    => 1,
					'origin'         => rawurlencode( ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ) ),
				),
				'https://www.youtube-nocookie.com/embed/' . $m[1]
			),
			'url'   => 'https://www.youtube.com/watch?v=' . $m[1],
		);
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?(\d{6,12})~', $url, $m ) ) {
		return array(
			'vrsta' => 'vimeo',
			'id'    => $m[1],
			'src'   => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1&title=0&byline=0&portrait=0',
			'url'   => 'https://vimeo.com/' . $m[1],
		);
	}
	$pot = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( preg_match( '/\.(mp4|m4v|webm|ogv|ogg|mov)$/i', $pot ) ) {
		return array(
			'vrsta' => 'datoteka',
			'id'    => '',
			'src'   => $url,
			'url'   => $url,
		);
	}
	return array(
		'vrsta' => 'povezava',
		'id'    => '',
		'src'   => '',
		'url'   => $url,
	);
}

/**
 * Povezava, ki skoči na čas v videu tudi brez JavaScripta.
 *
 * @param array{vrsta:string, url:string} $video Video.
 */
function car_ustvarjanje_video_na_cas( array $video, int $s ): string {
	switch ( $video['vrsta'] ) {
		case 'youtube':
			return add_query_arg( 't', $s . 's', $video['url'] );
		case 'vimeo':
			return $video['url'] . '#t=' . $s . 's';
		default:
			return $video['url'] . '#t=' . $s;
	}
}

/**
 * Vsi podatki projekta za prikaz.
 *
 * @return array<string, mixed>
 */
function car_ustvarjanje_projekt( int $id ): array {
	$meta     = static fn( string $k ) => get_post_meta( $id, '_car_projekt_' . $k, true );
	$tehnike  = get_the_terms( $id, 'tehnika' );
	$casi     = get_the_terms( $id, 'letni_cas' );
	$starost  = car_ustvarjanje_san_starost( $meta( 'starost' ) );
	$koraki   = $meta( 'koraki' );
	return array(
		'id'         => $id,
		'tehnike'    => is_array( $tehnike ) ? $tehnike : array(),
		'casi'       => is_array( $casi ) ? $casi : array(),
		'starost'    => $starost,
		'starost_t'  => $starost ? car_ustvarjanje_starosti()[ $starost ]['oznaka'] : '',
		'zahtevnost' => (int) $meta( 'zahtevnost' ) ? car_ustvarjanje_san_zahtevnost( $meta( 'zahtevnost' ) ) : 0,
		'cas'        => absint( $meta( 'cas' ) ),
		'video'      => car_ustvarjanje_video( (string) $meta( 'video' ) ),
		'poglavja'   => car_ustvarjanje_poglavja( (string) $meta( 'poglavja' ) ),
		'potrebujes' => car_ustvarjanje_vrstice( (string) $meta( 'potrebujes' ) ),
		'koraki'     => car_ustvarjanje_san_koraki( is_array( $koraki ) ? $koraki : array() ),
		'predloga'   => absint( $meta( 'predloga' ) ),
		'izdelek'    => absint( $meta( 'izdelek' ) ),
		'dogodek'    => absint( $meta( 'dogodek' ) ),
	);
}

/**
 * Vsebina projekta (urejevalnik) kot HTML, zaščiteno pred vgnezditvijo bloka v lastno vsebino.
 */
function car_ustvarjanje_vsebina( int $id ): string {
	static $v_teku = false;
	$surovo = (string) get_post_field( 'post_content', $id );
	if ( $v_teku || '' === trim( $surovo ) ) {
		return '';
	}
	$v_teku = true;
	$html   = (string) apply_filters( 'the_content', str_replace( '<!-- wp:car-modrosti/projekt', '<!-- wp:car-modrosti/x-projekt', $surovo ) );
	$v_teku = false;
	return $html;
}

/**
 * Oznaka nad naslovom: »Iz narave · Jesen«.
 *
 * @param array<string, mixed> $p Podatki projekta.
 */
function car_ustvarjanje_oznaka( array $p ): string {
	$deli = array_merge( wp_list_pluck( $p['tehnike'], 'name' ), wp_list_pluck( $p['casi'], 'name' ) );
	return implode( ' · ', $deli );
}

/**
 * Slika projekta ali koraka. Izrezane ilustracije (png, webp, gif) so prikazane cele,
 * fotografije (jpg) zapolnijo okvir.
 *
 * @param int    $id    ID priponke (0 = privzeta ilustracija).
 * @param string $size  Velikost.
 * @param string $alt   Nadomestno besedilo, če priponka nima svojega.
 * @param array  $attr  Dodatni atributi.
 * @return array{html:string, izrez:bool}
 */
function car_ustvarjanje_slika( int $id, string $size, string $alt = '', array $attr = array() ): array {
	if ( $id && wp_attachment_is_image( $id ) ) {
		$mime  = (string) get_post_mime_type( $id );
		$izrez = (bool) apply_filters( 'car_ustvarjanje_slika_izrez', in_array( $mime, array( 'image/png', 'image/webp', 'image/gif', 'image/avif' ), true ), $id );
		$a     = $attr + array( 'loading' => 'lazy', 'decoding' => 'async' );
		if ( '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
			$a['alt'] = $alt;
		}
		return array(
			'html'  => wp_get_attachment_image( $id, $size, false, $a ),
			'izrez' => $izrez,
		);
	}
	return array(
		'html'  => '<img src="' . esc_url( get_theme_file_uri( 'assets/images/ustvarjanje/copici.webp' ) ) . '" alt="" width="367" height="405" loading="lazy" decoding="async">',
		'izrez' => true,
	);
}

/**
 * Preproste črtne ikone (24 × 24).
 */
function car_ustvarjanje_ikona( string $ime, int $vel = 18 ): string {
	$poti = array(
		'cas'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'video'    => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3"/>',
		'starost'  => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9.5" r="2.2"/><path d="M15.5 14.3c2.6-.4 4.6 1.2 5 4.2"/>',
		'pomlad'   => '<circle cx="12" cy="12" r="2.6"/><path d="M12 4.5a3 3 0 0 1 0 5M12 14.5a3 3 0 0 1 0 5M4.5 12a3 3 0 0 1 5 0M14.5 12a3 3 0 0 1 5 0"/>',
		'poletje'  => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
		'jesen'    => '<path d="M5 19C5 10 11 5 20 4c-1 9-6 15-15 15Z"/><path d="M5 19 13 11"/>',
		'zima'     => '<path d="M12 3v18M4.2 7.5l15.6 9M4.2 16.5l15.6-9M9.5 4.5 12 6.5l2.5-2M9.5 19.5 12 17.5l2.5 2"/>',
		'trgovina' => '<path d="M7 10c0-3 2-6 5-6s5 3 5 6"/><path d="M3 10h18l-2 9.5H5Z"/>',
		'koledar'  => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
		'prenos'   => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
		'nazaj'    => '<path d="M15 5l-7 7 7 7"/>',
		'namig'    => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
		'koraki'   => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
	);
	if ( 'predvajaj' === $ime ) {
		return '<svg viewBox="0 0 24 24" width="' . $vel . '" height="' . $vel . '" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg>';
	}
	if ( 'list' === $ime ) {
		return '<svg viewBox="0 0 24 24" width="' . $vel . '" height="' . $vel . '" aria-hidden="true" focusable="false"><path d="M5 19C5 10 11 5 20 4c-1 9-6 15-15 15Z" fill="currentColor"/><path d="M6 18 14 10" fill="none" stroke="#FFFBF0" stroke-width="1.4"/></svg>';
	}
	return '<svg viewBox="0 0 24 24" width="' . $vel . '" height="' . $vel . '" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ( $poti[ $ime ] ?? $poti['jesen'] ) . '</svg>';
}

/**
 * Zahtevnost kot listki (polni/prazni) z dostopnim opisom.
 */
function car_ustvarjanje_listki( int $z ): string {
	if ( $z < 1 ) {
		return '';
	}
	$oznaka = car_ustvarjanje_zahtevnosti()[ $z ];
	$html   = '<span class="us-listki" role="img" aria-label="' . esc_attr( sprintf( /* translators: 1: oznaka, 2: stopnja */ __( 'Zahtevnost: %1$s (%2$d od 3)', 'car-modrosti' ), $oznaka, $z ) ) . '">';
	for ( $i = 1; $i <= 3; $i++ ) {
		$html .= '<span class="us-listek' . ( $i <= $z ? ' is-poln' : '' ) . '">' . car_ustvarjanje_ikona( 'list', 14 ) . '</span>';
	}
	return $html . '</span>';
}

/* ==========================================================================
   Filtri knjižnice (?tehnika=…&letni-cas=…&starost=…)
   ========================================================================== */

/**
 * Izbrani filtri iz zahteve (samo obstoječe vrednosti).
 *
 * @return array{tehnika:string, letni-cas:string, starost:string}
 */
function car_ustvarjanje_izbrani_filtri(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- javni filtri samo za branje.
	$t = isset( $_GET['tehnika'] ) ? sanitize_title( wp_unslash( (string) $_GET['tehnika'] ) ) : '';
	$c = isset( $_GET['letni-cas'] ) ? sanitize_title( wp_unslash( (string) $_GET['letni-cas'] ) ) : '';
	$s = isset( $_GET['starost'] ) ? car_ustvarjanje_san_starost( wp_unslash( (string) $_GET['starost'] ) ) : '';
	// phpcs:enable
	return array(
		'tehnika'   => $t && term_exists( $t, 'tehnika' ) ? $t : '',
		'letni-cas' => $c && term_exists( $c, 'letni_cas' ) ? $c : '',
		'starost'   => $s,
	);
}

/**
 * URL knjižnice z zamenjanim filtrom. Klik na že izbrano vrednost filter odstrani.
 *
 * @param array<string, string> $izbrani Trenutni filtri.
 */
function car_ustvarjanje_filter_url( array $izbrani, string $kljuc, string $vrednost ): string {
	$izbrani[ $kljuc ] = ( $izbrani[ $kljuc ] ?? '' ) === $vrednost ? '' : $vrednost;
	$izbrani           = array_filter( $izbrani, static fn( $v ) => '' !== $v );
	return $izbrani ? add_query_arg( array_map( 'rawurlencode', $izbrani ), car_ustvarjanje_url() ) : car_ustvarjanje_url();
}

/* ==========================================================================
   Povezave na izraze vodijo v knjižnico s filtrom
   ========================================================================== */

add_filter(
	'term_link',
	function ( $url, $term, $taxonomy ) {
		if ( 'tehnika' === $taxonomy ) {
			return add_query_arg( 'tehnika', rawurlencode( $term->slug ), car_ustvarjanje_url() );
		}
		if ( 'letni_cas' === $taxonomy ) {
			return add_query_arg( 'letni-cas', rawurlencode( $term->slug ), car_ustvarjanje_url() );
		}
		return $url;
	},
	10,
	3
);

/**
 * Na strani projekta je v meniju označena deska »Ustvarjanje«.
 */
add_filter(
	'render_block_core/navigation-link',
	function ( $html, $block ) {
		if ( ! is_singular( 'car_projekt' ) ) {
			return $html;
		}
		$stran = get_page_by_path( 'ustvarjanje' );
		if ( ! $stran || (int) ( $block['attrs']['id'] ?? 0 ) !== (int) $stran->ID ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'li' ) ) {
			$p->add_class( 'current-menu-item' );
			if ( $p->next_tag( 'a' ) ) {
				$p->set_attribute( 'aria-current', 'page' );
			}
		}
		return $p->get_updated_html();
	},
	10,
	2
);

/* ==========================================================================
   Administracija: okvir »Podatki o projektu«
   ========================================================================== */

add_action(
	'add_meta_boxes_car_projekt',
	function () {
		add_meta_box( 'car-projekt-podatki', __( 'Podatki o projektu', 'car-modrosti' ), 'car_ustvarjanje_meta_box', 'car_projekt', 'normal', 'high' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$zaslon = get_current_screen();
		if ( ! $zaslon || 'car_projekt' !== $zaslon->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		$pot = dirname( __DIR__, 2 ) . '/assets/js/ustvarjanje-admin.js';
		wp_enqueue_script( 'car-ustvarjanje-admin', get_theme_file_uri( 'assets/js/ustvarjanje-admin.js' ), array( 'jquery' ), CAR_MODROSTI_VERSION . '.' . (int) @filemtime( $pot ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_register_style( 'car-ustvarjanje-admin', false, array(), CAR_MODROSTI_VERSION );
		wp_enqueue_style( 'car-ustvarjanje-admin' );
		wp_add_inline_style( 'car-ustvarjanje-admin', car_ustvarjanje_admin_css() );
	}
);

/**
 * Slog okvirja v administraciji.
 */
function car_ustvarjanje_admin_css(): string {
	return '
#car-projekt-podatki .inside{margin:0;padding:0}
.cu-sekcija{padding:16px 18px;border-top:1px solid #eee}
.cu-sekcija:first-child{border-top:0}
.cu-sekcija h3{margin:0 0 4px;font-size:14px}
.cu-sekcija>.description{margin:0 0 12px}
.cu-mreza{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(200px,1fr))}
.cu-polje label{display:block;font-weight:600;margin-bottom:4px}
.cu-polje input[type=text],.cu-polje input[type=url],.cu-polje input[type=number],.cu-polje select,.cu-polje textarea{width:100%;max-width:100%}
.cu-polje textarea{font-family:Menlo,Consolas,monospace;font-size:13px}
.cu-vrsta{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.cu-vrsta input[type=url]{flex:1;min-width:220px}
.cu-zahtevnost{display:flex;gap:14px;flex-wrap:wrap;padding-top:4px}
.cu-zahtevnost label{font-weight:400}
.cu-koraki{margin:0;padding:0;list-style:none;counter-reset:cu}
.cu-korak{display:grid;grid-template-columns:120px 1fr;gap:14px;margin:0 0 12px;padding:12px;border:1px solid #dcdcde;border-radius:6px;background:#fcfcfc}
.cu-korak-st{display:flex;align-items:center;justify-content:space-between;gap:6px;grid-column:1/-1;margin:-2px 0 -4px}
.cu-korak-st strong{font-size:13px}
.cu-korak-st strong::before{counter-increment:cu;content:"Korak " counter(cu)}
.cu-korak-gumbi{display:flex;gap:4px}
.cu-slika{display:flex;flex-direction:column;gap:6px;align-items:stretch}
.cu-predogled{display:flex;align-items:center;justify-content:center;aspect-ratio:1;border:1px dashed #c3c4c7;border-radius:4px;background:#f6f7f7;overflow:hidden;color:#646970;font-size:12px;text-align:center}
.cu-predogled img{width:100%;height:100%;object-fit:cover}
.cu-korak-polja{display:flex;flex-direction:column;gap:8px}
.cu-predloga-ime{font-style:italic}
@media (max-width:600px){.cu-korak{grid-template-columns:1fr}}
';
}

/**
 * Ena vrstica koraka v okvirju (tudi kot predloga za nove).
 *
 * @param array{naslov:string, besedilo:string, namig:string, slika:int} $k Korak.
 */
function car_ustvarjanje_meta_korak( array $k ): string {
	$slika = $k['slika'] ? wp_get_attachment_image( $k['slika'], 'thumbnail' ) : '';
	ob_start();
	?>
	<li class="cu-korak">
		<div class="cu-korak-st">
			<strong></strong>
			<span class="cu-korak-gumbi">
				<button type="button" class="button button-small" data-cu="gor" aria-label="<?php esc_attr_e( 'Premakni korak gor', 'car-modrosti' ); ?>">↑</button>
				<button type="button" class="button button-small" data-cu="dol" aria-label="<?php esc_attr_e( 'Premakni korak dol', 'car-modrosti' ); ?>">↓</button>
				<button type="button" class="button button-small button-link-delete" data-cu="odstrani"><?php esc_html_e( 'Odstrani', 'car-modrosti' ); ?></button>
			</span>
		</div>
		<div class="cu-slika">
			<input type="hidden" name="car_projekt[koraki][slika][]" value="<?php echo esc_attr( (string) $k['slika'] ); ?>">
			<span class="cu-predogled"><?php echo $slika ? wp_kses_post( $slika ) : esc_html__( 'Brez fotografije', 'car-modrosti' ); ?></span>
			<button type="button" class="button button-small" data-cu="slika"><?php esc_html_e( 'Izberi fotografijo', 'car-modrosti' ); ?></button>
			<button type="button" class="button-link" data-cu="brez-slike"<?php echo $k['slika'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Odstrani fotografijo', 'car-modrosti' ); ?></button>
		</div>
		<div class="cu-korak-polja cu-polje">
			<label><?php esc_html_e( 'Naslov koraka', 'car-modrosti' ); ?>
				<input type="text" name="car_projekt[koraki][naslov][]" value="<?php echo esc_attr( $k['naslov'] ); ?>" placeholder="<?php esc_attr_e( 'npr. Nalepi listje na kozarec', 'car-modrosti' ); ?>">
			</label>
			<label><?php esc_html_e( 'Opis', 'car-modrosti' ); ?>
				<textarea name="car_projekt[koraki][besedilo][]" rows="3"><?php echo esc_textarea( $k['besedilo'] ); ?></textarea>
			</label>
			<label><?php esc_html_e( 'Namig za starše (neobvezno)', 'car-modrosti' ); ?>
				<input type="text" name="car_projekt[koraki][namig][]" value="<?php echo esc_attr( $k['namig'] ); ?>">
			</label>
		</div>
	</li>
	<?php
	return (string) ob_get_clean();
}

/**
 * Vsebina okvirja »Podatki o projektu«.
 *
 * @param WP_Post $post Projekt.
 */
function car_ustvarjanje_meta_box( WP_Post $post ): void {
	$m        = static fn( string $k ) => get_post_meta( $post->ID, '_car_projekt_' . $k, true );
	$koraki   = car_ustvarjanje_san_koraki( is_array( $m( 'koraki' ) ) ? $m( 'koraki' ) : array() );
	$prazen   = array(
		'naslov'   => '',
		'besedilo' => '',
		'namig'    => '',
		'slika'    => 0,
	);
	$zahtevn  = (int) $m( 'zahtevnost' ) ?: 1;
	$predloga = absint( $m( 'predloga' ) );
	wp_nonce_field( 'car_projekt_shrani', 'car_projekt_nonce' );
	?>
	<div class="cu-sekcija">
		<h3><?php esc_html_e( 'Osnovni podatki', 'car-modrosti' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Tehniko in letni čas izberite v stranskem stolpcu. Kratek opis za kartico vpišite v »Izvleček«, daljše besedilo pa v vsebino projekta.', 'car-modrosti' ); ?></p>
		<div class="cu-mreza">
			<p class="cu-polje">
				<label for="cu-starost"><?php esc_html_e( 'Starost', 'car-modrosti' ); ?></label>
				<select id="cu-starost" name="car_projekt[starost]">
					<option value=""><?php esc_html_e( '— izberite —', 'car-modrosti' ); ?></option>
					<?php foreach ( car_ustvarjanje_starosti() as $k => $s ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'starost' ), $k ); ?>><?php echo esc_html( $s['oznaka'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="cu-polje">
				<label for="cu-cas"><?php esc_html_e( 'Čas (minute)', 'car-modrosti' ); ?></label>
				<input type="number" id="cu-cas" name="car_projekt[cas]" min="0" max="1440" step="5" value="<?php echo esc_attr( (string) absint( $m( 'cas' ) ) ); ?>">
			</p>
			<fieldset class="cu-polje">
				<legend><strong><?php esc_html_e( 'Zahtevnost', 'car-modrosti' ); ?></strong></legend>
				<span class="cu-zahtevnost">
					<?php foreach ( car_ustvarjanje_zahtevnosti() as $k => $z ) : ?>
						<label><input type="radio" name="car_projekt[zahtevnost]" value="<?php echo esc_attr( (string) $k ); ?>" <?php checked( $zahtevn, $k ); ?>> <?php echo esc_html( $z ); ?></label>
					<?php endforeach; ?>
				</span>
			</fieldset>
		</div>
	</div>

	<div class="cu-sekcija">
		<h3><?php esc_html_e( 'Video', 'car-modrosti' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Povezava na YouTube ali Vimeo ali video iz knjižnice predstavnosti (mp4, webm). Če je prazno, je na strani lep nadomestni okvir.', 'car-modrosti' ); ?></p>
		<p class="cu-polje">
			<label for="cu-video"><?php esc_html_e( 'URL videa', 'car-modrosti' ); ?></label>
			<span class="cu-vrsta">
				<input type="url" id="cu-video" name="car_projekt[video]" value="<?php echo esc_attr( (string) $m( 'video' ) ); ?>" placeholder="https://www.youtube.com/watch?v=…">
				<button type="button" class="button" data-cu="video"><?php esc_html_e( 'Izberi iz knjižnice', 'car-modrosti' ); ?></button>
			</span>
		</p>
		<p class="cu-polje">
			<label for="cu-poglavja"><?php esc_html_e( 'Poglavja videa', 'car-modrosti' ); ?></label>
			<textarea id="cu-poglavja" name="car_projekt[poglavja]" rows="5" placeholder="0:00 Kozarec&#10;1:24 Lučke&#10;3:05 Vrvica"><?php echo esc_textarea( (string) $m( 'poglavja' ) ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Eno poglavje v vrstici: čas (mm:ss) in naslov. Klik na poglavje na strani preskoči na ta čas v videu.', 'car-modrosti' ); ?></span>
		</p>
	</div>

	<div class="cu-sekcija">
		<h3><?php esc_html_e( 'Potrebuješ', 'car-modrosti' ); ?></h3>
		<p class="cu-polje">
			<label for="cu-potrebujes" class="screen-reader-text"><?php esc_html_e( 'Pripomočki in materiali', 'car-modrosti' ); ?></label>
			<textarea id="cu-potrebujes" name="car_projekt[potrebujes]" rows="6" placeholder="kozarec 0,5 l&#10;niz lučk LED&#10;jutina vrvica"><?php echo esc_textarea( (string) $m( 'potrebujes' ) ); ?></textarea>
			<span class="description"><?php esc_html_e( 'En material ali pripomoček v vrstici.', 'car-modrosti' ); ?></span>
		</p>
	</div>

	<div class="cu-sekcija">
		<h3><?php esc_html_e( 'Koraki', 'car-modrosti' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Vsak korak ima naslov, opis, neobvezen namig in fotografijo. Vrstni red spremenite s puščicama; prazni koraki se ne shranijo.', 'car-modrosti' ); ?></p>
		<ol class="cu-koraki" data-cu-koraki>
			<?php
			foreach ( $koraki ?: array( $prazen ) as $k ) {
				echo car_ustvarjanje_meta_korak( $k ); // phpcs:ignore WordPress.Security.EscapeOutput -- ubežano v funkciji.
			}
			?>
		</ol>
		<template id="cu-korak-predloga"><?php echo car_ustvarjanje_meta_korak( $prazen ); // phpcs:ignore WordPress.Security.EscapeOutput ?></template>
		<button type="button" class="button button-secondary" data-cu="dodaj"><?php esc_html_e( '+ Dodaj korak', 'car-modrosti' ); ?></button>
	</div>

	<div class="cu-sekcija">
		<h3><?php esc_html_e( 'Predloga in povezave', 'car-modrosti' ); ?></h3>
		<div class="cu-mreza">
			<div class="cu-polje">
				<label for="cu-predloga-gumb"><?php esc_html_e( 'Predloga za tisk (PDF)', 'car-modrosti' ); ?></label>
				<input type="hidden" name="car_projekt[predloga]" value="<?php echo esc_attr( (string) $predloga ); ?>" data-cu-predloga>
				<p class="cu-predloga-ime" data-cu-predloga-ime><?php echo $predloga ? esc_html( get_the_title( $predloga ) ) : esc_html__( 'Ni predloge', 'car-modrosti' ); ?></p>
				<span class="cu-vrsta">
					<button type="button" class="button" id="cu-predloga-gumb" data-cu="predloga"><?php esc_html_e( 'Izberi PDF', 'car-modrosti' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-cu="brez-predloge"<?php echo $predloga ? '' : ' hidden'; ?>><?php esc_html_e( 'Odstrani', 'car-modrosti' ); ?></button>
				</span>
			</div>
			<p class="cu-polje">
				<label for="cu-izdelek"><?php esc_html_e( 'Komplet v Trgovinici', 'car-modrosti' ); ?></label>
				<?php if ( function_exists( 'wc_get_products' ) ) : ?>
					<select id="cu-izdelek" name="car_projekt[izdelek]">
						<option value="0"><?php esc_html_e( '— brez —', 'car-modrosti' ); ?></option>
						<?php
						$izdelki = wc_get_products(
							array(
								'status'  => array( 'publish', 'private', 'draft' ),
								'limit'   => 300,
								'orderby' => 'title',
								'order'   => 'ASC',
							)
						);
						foreach ( $izdelki as $izd ) :
							?>
							<option value="<?php echo esc_attr( (string) $izd->get_id() ); ?>" <?php selected( absint( $m( 'izdelek' ) ), $izd->get_id() ); ?>><?php echo esc_html( $izd->get_name() . ( 'publish' !== $izd->get_status() ? ' (' . $izd->get_status() . ')' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="number" id="cu-izdelek" name="car_projekt[izdelek]" min="0" value="<?php echo esc_attr( (string) absint( $m( 'izdelek' ) ) ); ?>">
				<?php endif; ?>
			</p>
			<p class="cu-polje">
				<label for="cu-dogodek"><?php esc_html_e( 'Delavnica (dogodek)', 'car-modrosti' ); ?></label>
				<?php if ( post_type_exists( 'car_dogodek' ) ) : ?>
					<select id="cu-dogodek" name="car_projekt[dogodek]">
						<option value="0"><?php esc_html_e( '— brez —', 'car-modrosti' ); ?></option>
						<?php
						$dogodki = get_posts(
							array(
								'post_type'      => 'car_dogodek',
								'post_status'    => array( 'publish', 'future', 'draft', 'private' ),
								'posts_per_page' => 300,
								'orderby'        => 'date',
								'order'          => 'DESC',
								'no_found_rows'  => true,
							)
						);
						foreach ( $dogodki as $d ) :
							?>
							<option value="<?php echo esc_attr( (string) $d->ID ); ?>" <?php selected( absint( $m( 'dogodek' ) ), $d->ID ); ?>><?php echo esc_html( get_the_title( $d ) . ( 'publish' !== $d->post_status ? ' (' . $d->post_status . ')' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="number" id="cu-dogodek" name="car_projekt[dogodek]" min="0" value="<?php echo esc_attr( (string) absint( $m( 'dogodek' ) ) ); ?>">
					<span class="description"><?php esc_html_e( 'Dogodki še niso nameščeni; vpišete lahko ID dogodka.', 'car-modrosti' ); ?></span>
				<?php endif; ?>
			</p>
		</div>
	</div>
	<?php
}

add_action(
	'save_post_car_projekt',
	function ( $post_id ) {
		if ( ! isset( $_POST['car_projekt_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['car_projekt_nonce'] ) ), 'car_projekt_shrani' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$v = isset( $_POST['car_projekt'] ) && is_array( $_POST['car_projekt'] ) ? wp_unslash( $_POST['car_projekt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- vsako polje očiščeno spodaj.

		$shrani = static function ( string $kljuc, $vrednost ) use ( $post_id ) {
			if ( '' === $vrednost || 0 === $vrednost || array() === $vrednost ) {
				delete_post_meta( $post_id, '_car_projekt_' . $kljuc );
			} else {
				update_post_meta( $post_id, '_car_projekt_' . $kljuc, $vrednost );
			}
		};

		$shrani( 'starost', car_ustvarjanje_san_starost( $v['starost'] ?? '' ) );
		$shrani( 'zahtevnost', car_ustvarjanje_san_zahtevnost( $v['zahtevnost'] ?? 1 ) );
		$shrani( 'cas', car_ustvarjanje_san_cas( $v['cas'] ?? 0 ) );
		$shrani( 'video', car_ustvarjanje_san_url( $v['video'] ?? '' ) );
		$shrani( 'poglavja', sanitize_textarea_field( (string) ( $v['poglavja'] ?? '' ) ) );
		$shrani( 'potrebujes', sanitize_textarea_field( (string) ( $v['potrebujes'] ?? '' ) ) );

		$k      = isset( $v['koraki'] ) && is_array( $v['koraki'] ) ? $v['koraki'] : array();
		$koraki = array();
		foreach ( (array) ( $k['naslov'] ?? array() ) as $i => $naslov ) {
			$koraki[] = array(
				'naslov'   => $naslov,
				'besedilo' => $k['besedilo'][ $i ] ?? '',
				'namig'    => $k['namig'][ $i ] ?? '',
				'slika'    => $k['slika'][ $i ] ?? 0,
			);
		}
		$shrani( 'koraki', car_ustvarjanje_san_koraki( $koraki ) );

		$predloga = absint( $v['predloga'] ?? 0 );
		$shrani( 'predloga', $predloga && 'attachment' === get_post_type( $predloga ) ? $predloga : 0 );

		$izdelek = absint( $v['izdelek'] ?? 0 );
		$shrani( 'izdelek', $izdelek && 'product' === get_post_type( $izdelek ) ? $izdelek : 0 );

		$dogodek = absint( $v['dogodek'] ?? 0 );
		if ( $dogodek && post_type_exists( 'car_dogodek' ) && 'car_dogodek' !== get_post_type( $dogodek ) ) {
			$dogodek = 0;
		}
		$shrani( 'dogodek', $dogodek );
	}
);

/* ---------- Stolpci v seznamu projektov ---------- */

add_filter(
	'manage_car_projekt_posts_columns',
	function ( $stolpci ) {
		$novi = array();
		foreach ( $stolpci as $k => $v ) {
			$novi[ $k ] = $v;
			if ( 'title' === $k ) {
				$novi['car_starost']    = __( 'Starost', 'car-modrosti' );
				$novi['car_zahtevnost'] = __( 'Zahtevnost', 'car-modrosti' );
				$novi['car_cas']        = __( 'Čas', 'car-modrosti' );
			}
		}
		return $novi;
	}
);

add_action(
	'manage_car_projekt_posts_custom_column',
	function ( $stolpec, $post_id ) {
		if ( 'car_starost' === $stolpec ) {
			$s = car_ustvarjanje_san_starost( get_post_meta( $post_id, '_car_projekt_starost', true ) );
			echo esc_html( $s ? car_ustvarjanje_starosti()[ $s ]['oznaka'] : '—' );
		} elseif ( 'car_zahtevnost' === $stolpec ) {
			$z = (int) get_post_meta( $post_id, '_car_projekt_zahtevnost', true );
			echo esc_html( $z ? car_ustvarjanje_zahtevnosti()[ car_ustvarjanje_san_zahtevnost( $z ) ] : '—' );
		} elseif ( 'car_cas' === $stolpec ) {
			$c = absint( get_post_meta( $post_id, '_car_projekt_cas', true ) );
			echo esc_html( $c ? car_ustvarjanje_minute( $c ) : '—' );
		}
	},
	10,
	2
);

<?php
/**
 * Ideje – članki s seznami idej za družine.
 *
 * Podatki:
 * - vrsta vsebine `car_ideja` (javna, /ideja/<slug>/), urejevalnik = uvod članka;
 * - taksonomija `kategorija_idej` (Deževni dan, Izleti, Doma, Letni časi, Praznovanja);
 * - oštevilčene ideje v enem polju (meta `_car_ideje_seznam`): ideje loči vrstica »---«,
 *   vsaka ima vrstice »Naslov:«, »Opis:«, »Starost:«, »Cena:«, »Kje: notri|zunaj«, »Kraj:«, »Zemljevid:«;
 * - »Izpostavi v lanterni« (meta `_car_ideja_izpostavljena`) = članek, ki sveti na vrhu kazala.
 *
 * Prikaz: blok `car-modrosti/ideje` (pogled »kazalo« na strani /ideje/, »glava« in »seznam« v predlogi
 * single-car_ideja.html). Naključna ideja: JSON vseh idej v strani, brez JS pa /ideje/?nakljucna=1
 * preusmeri na naključni članek.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

const CAR_IDEJE_CPT         = 'car_ideja';
const CAR_IDEJE_TAX         = 'kategorija_idej';
const CAR_IDEJE_META        = '_car_ideje_seznam';
const CAR_IDEJE_META_IZP    = '_car_ideja_izpostavljena';
const CAR_IDEJE_STRAN       = 'ideje';
const CAR_IDEJE_NA_STRAN    = 9;
const CAR_IDEJE_JSON_KLJUC  = 'car_ideje_json_v1';
const CAR_IDEJE_RAZLICICA   = '1';

/**
 * Privzete kategorije v vrstnem redu prikaza (slug => ime).
 *
 * @return array<string, string>
 */
function car_ideje_privzete_kategorije(): array {
	return array(
		'dezevni-dan' => 'Deževni dan',
		'izleti'      => 'Izleti',
		'doma'        => 'Doma',
		'letni-casi'  => 'Letni časi',
		'praznovanja' => 'Praznovanja',
	);
}

/* ==========================================================
   Registracija
   ========================================================== */

add_action(
	'init',
	static function () {
		register_post_type(
			CAR_IDEJE_CPT,
			array(
				'labels'        => array(
					'name'               => __( 'Ideje', 'car-modrosti' ),
					'singular_name'      => __( 'Članek z idejami', 'car-modrosti' ),
					'menu_name'          => __( 'Ideje', 'car-modrosti' ),
					'add_new'            => __( 'Dodaj članek', 'car-modrosti' ),
					'add_new_item'       => __( 'Dodaj članek z idejami', 'car-modrosti' ),
					'edit_item'          => __( 'Uredi članek z idejami', 'car-modrosti' ),
					'new_item'           => __( 'Nov članek z idejami', 'car-modrosti' ),
					'view_item'          => __( 'Poglej članek', 'car-modrosti' ),
					'search_items'       => __( 'Išči članke z idejami', 'car-modrosti' ),
					'not_found'          => __( 'Ni člankov z idejami.', 'car-modrosti' ),
					'not_found_in_trash' => __( 'V košu ni člankov z idejami.', 'car-modrosti' ),
					'all_items'          => __( 'Vsi članki', 'car-modrosti' ),
				),
				'public'        => true,
				'has_archive'   => false,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-lightbulb',
				'menu_position' => 21,
				'rewrite'       => array(
					'slug'       => 'ideja',
					'with_front' => false,
				),
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'custom-fields' ),
			)
		);

		register_taxonomy(
			CAR_IDEJE_TAX,
			CAR_IDEJE_CPT,
			array(
				'labels'            => array(
					'name'          => __( 'Kategorije idej', 'car-modrosti' ),
					'singular_name' => __( 'Kategorija idej', 'car-modrosti' ),
					'menu_name'     => __( 'Kategorije', 'car-modrosti' ),
					'all_items'     => __( 'Vse kategorije', 'car-modrosti' ),
					'edit_item'     => __( 'Uredi kategorijo', 'car-modrosti' ),
					'add_new_item'  => __( 'Dodaj kategorijo', 'car-modrosti' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'kategorija-idej',
					'with_front' => false,
				),
			)
		);

		$avtorizacija = static function ( $dovoli, $kljuc, $post_id ) {
			return current_user_can( 'edit_post', (int) $post_id );
		};
		register_post_meta(
			CAR_IDEJE_CPT,
			CAR_IDEJE_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'car_ideje_sanitiziraj',
				'auth_callback'     => $avtorizacija,
			)
		);
		register_post_meta(
			CAR_IDEJE_CPT,
			CAR_IDEJE_META_IZP,
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'auth_callback'     => $avtorizacija,
			)
		);

		if ( file_exists( get_theme_file_path( 'blocks/ideje/block.json' ) ) ) {
			register_block_type( get_theme_file_path( 'blocks/ideje' ) );
		}

		// Enkratna nastavitev: privzete kategorije in osvežitev povezav (/ideja/…).
		if ( get_option( 'car_ideje_nastavljeno' ) !== CAR_IDEJE_RAZLICICA ) {
			foreach ( car_ideje_privzete_kategorije() as $slug => $ime ) {
				if ( ! term_exists( $slug, CAR_IDEJE_TAX ) ) {
					wp_insert_term( $ime, CAR_IDEJE_TAX, array( 'slug' => $slug ) );
				}
			}
			flush_rewrite_rules( false );
			update_option( 'car_ideje_nastavljeno', CAR_IDEJE_RAZLICICA, false );
		}
	}
);

/* ==========================================================
   Razčlenjevanje idej
   ========================================================== */

/**
 * Varna povezava na zemljevid (samo OpenStreetMap in Google Zemljevidi).
 */
function car_ideje_zemljevid_url( string $url ): string {
	$url = esc_url_raw( trim( $url ), array( 'https', 'http' ) );
	if ( '' === $url ) {
		return '';
	}
	$gostitelj = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$pot       = (string) wp_parse_url( $url, PHP_URL_PATH );
	$dovoljeno = (bool) preg_match( '/(^|\.)openstreetmap\.org$|(^|\.)osm\.org$|^maps\.app\.goo\.gl$|^goo\.gl$|^maps\.google\.[a-z.]+$/', $gostitelj )
		|| ( preg_match( '/(^|\.)google\.[a-z.]+$/', $gostitelj ) && str_starts_with( $pot, '/maps' ) );
	return $dovoljeno ? $url : '';
}

/**
 * Očisti besedilo polja »Ideje«: brez HTML in kontrolnih znakov, vrstice ostanejo.
 * (Ne uporabimo sanitize_textarea_field, ker odstrani %-kodirane znake v povezavah.)
 */
function car_ideje_sanitiziraj( $besedilo ): string {
	$besedilo = wp_check_invalid_utf8( (string) $besedilo );
	$besedilo = wp_strip_all_tags( str_replace( array( "\r\n", "\r" ), "\n", $besedilo ) );
	$besedilo = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $besedilo );
	return trim( $besedilo );
}

/**
 * Razčleni besedilo polja »Ideje« v seznam idej.
 *
 * @return array<int, array{naslov:string, opis:string, starost:string, cena:string, kje:string, kraj:string, zemljevid:string}>
 */
function car_ideje_razcleni( string $besedilo ): array {
	$kljuci = array(
		'naslov'    => 'naslov',
		'ideja'     => 'naslov',
		'opis'      => 'opis',
		'starost'   => 'starost',
		'cena'      => 'cena',
		'kje'       => 'kje',
		'kraj'      => 'kraj',
		'lokacija'  => 'kraj',
		'zemljevid' => 'zemljevid',
		'karta'     => 'zemljevid',
	);
	$prazna = array(
		'naslov'    => '',
		'opis'      => '',
		'starost'   => '',
		'cena'      => '',
		'kje'       => '',
		'kraj'      => '',
		'zemljevid' => '',
	);
	$besedilo = str_replace( array( "\r\n", "\r" ), "\n", $besedilo );
	$ideje    = array();
	foreach ( preg_split( '/^[ \t]*-{3,}[ \t]*$/m', $besedilo ) as $blok ) {
		$i      = $prazna;
		$zadnji = null;
		foreach ( explode( "\n", $blok ) as $vrstica ) {
			$vrstica = trim( $vrstica );
			if ( '' === $vrstica ) {
				continue;
			}
			if ( preg_match( '/^([\p{L}]+)\s*:\s*(.*)$/u', $vrstica, $m ) ) {
				$k = strtolower( remove_accents( $m[1] ) );
				if ( isset( $kljuci[ $k ] ) ) {
					$zadnji       = $kljuci[ $k ];
					$i[ $zadnji ] = trim( $i[ $zadnji ] . ' ' . $m[2] );
					continue;
				}
			}
			if ( null === $zadnji && '' === $i['naslov'] ) {
				$zadnji      = 'naslov'; // prva vrstica brez oznake = naslov
				$i['naslov'] = $vrstica;
			} elseif ( null !== $zadnji ) {
				$i[ $zadnji ] = trim( $i[ $zadnji ] . ' ' . $vrstica );
			}
		}
		foreach ( $i as $k => $v ) {
			// Povezava ohrani %-kodirane znake (sanitize_text_field bi jih odstranil).
			$i[ $k ] = 'zemljevid' === $k ? trim( wp_strip_all_tags( $v ) ) : sanitize_text_field( $v );
		}
		if ( '' === $i['naslov'] && '' === $i['opis'] ) {
			continue;
		}
		$kje     = strtolower( remove_accents( $i['kje'] ) );
		$notri   = str_contains( $kje, 'notri' ) || str_contains( $kje, 'znotraj' );
		$zunaj   = str_contains( $kje, 'zunaj' ) || str_contains( $kje, 'zunanj' );
		$i['kje'] = $notri && $zunaj ? 'oboje' : ( $notri ? 'notri' : ( $zunaj ? 'zunaj' : '' ) );
		$i['zemljevid'] = car_ideje_zemljevid_url( $i['zemljevid'] );
		$ideje[]        = $i;
	}
	return $ideje;
}

/**
 * Ideje članka (predpomnjeno za en zahtevek).
 */
function car_ideje_seznam( int $post_id ): array {
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$cache[ $post_id ] = car_ideje_razcleni( (string) get_post_meta( $post_id, CAR_IDEJE_META, true ) );
	}
	return $cache[ $post_id ];
}

/**
 * Slovenska dvojina/množina: 1 ideja, 2 ideji, 3 ideje, 5 idej.
 */
function car_ideje_st_idej( int $n ): string {
	$o = $n % 100;
	if ( 1 === $o ) {
		$beseda = 'ideja';
	} elseif ( 2 === $o ) {
		$beseda = 'ideji';
	} elseif ( 3 === $o || 4 === $o ) {
		$beseda = 'ideje';
	} else {
		$beseda = 'idej';
	}
	return $n . ' ' . $beseda;
}

/**
 * Povzetek članka: število idej, razpon starosti, notri/zunaj, čas branja.
 *
 * @return array{st:int, starost:string, kje:string, branje:int}
 */
function car_ideje_povzetek( WP_Post $post ): array {
	$ideje = car_ideje_seznam( $post->ID );
	$min   = null;
	$max   = 0;
	$plus  = false;
	$kje   = array();
	$besed = str_word_count( wp_strip_all_tags( $post->post_content ) );
	foreach ( $ideje as $i ) {
		$besed += str_word_count( $i['naslov'] . ' ' . $i['opis'] );
		if ( $i['kje'] ) {
			$kje[ $i['kje'] ] = true;
		}
		if ( ! preg_match_all( '/\d+/', $i['starost'], $m ) ) {
			continue;
		}
		$st  = array_map( 'intval', $m[0] );
		$min = null === $min ? $st[0] : min( $min, $st[0] );
		if ( count( $st ) > 1 ) {
			$max = max( $max, end( $st ) );
		} elseif ( str_contains( $i['starost'], '+' ) ) {
			$plus = max( (int) $plus, $st[0] );
		} else {
			$max = max( $max, $st[0] );
		}
	}
	$starost = '';
	if ( null !== $min ) {
		if ( false !== $plus && $plus >= $max ) {
			$starost = $min . '+ let';
		} elseif ( $min === $max ) {
			$starost = $min . ' let';
		} else {
			$starost = $min . '–' . $max . ' let';
		}
	}
	if ( isset( $kje['oboje'] ) || ( isset( $kje['notri'] ) && isset( $kje['zunaj'] ) ) ) {
		$kje_t = 'Notri in zunaj';
	} elseif ( isset( $kje['notri'] ) ) {
		$kje_t = 'Notri';
	} elseif ( isset( $kje['zunaj'] ) ) {
		$kje_t = 'Zunaj';
	} else {
		$kje_t = '';
	}
	return array(
		'st'      => count( $ideje ),
		'starost' => $starost,
		'kje'     => $kje_t,
		'branje'  => max( 1, (int) ceil( $besed / 180 ) ),
	);
}

/* ==========================================================
   Kategorije in povezave
   ========================================================== */

/**
 * Kategorije idej v vrstnem redu (privzete najprej, nato dodane).
 *
 * @return WP_Term[]
 */
function car_ideje_kategorije(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => CAR_IDEJE_TAX,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$red = array_flip( array_keys( car_ideje_privzete_kategorije() ) );
	usort(
		$terms,
		static function ( WP_Term $a, WP_Term $b ) use ( $red ): int {
			return ( $red[ $a->slug ] ?? 100 + $a->term_id ) <=> ( $red[ $b->slug ] ?? 100 + $b->term_id );
		}
	);
	return $terms;
}

/**
 * Prva kategorija članka ali null.
 */
function car_ideje_kategorija_clanka( int $post_id ): ?WP_Term {
	$t = get_the_terms( $post_id, CAR_IDEJE_TAX );
	return is_array( $t ) && $t ? $t[0] : null;
}

/**
 * URL kazala /ideje/ (stran s slugom »ideje«).
 */
function car_ideje_url( array $args = array() ): string {
	$stran = get_page_by_path( CAR_IDEJE_STRAN );
	$url   = $stran instanceof WP_Post ? get_permalink( $stran ) : home_url( '/' . CAR_IDEJE_STRAN . '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

// Povezave kategorij vodijo na kazalo s filtrom (namesto splošnega arhiva).
add_filter(
	'term_link',
	static function ( $url, $term, $taxonomy ) {
		return CAR_IDEJE_TAX === $taxonomy ? car_ideje_url( array( 'kategorija' => $term->slug ) ) : $url;
	},
	10,
	3
);

add_action(
	'template_redirect',
	static function () {
		// Arhiv kategorije → kazalo s filtrom.
		if ( is_tax( CAR_IDEJE_TAX ) ) {
			$t = get_queried_object();
			if ( $t instanceof WP_Term ) {
				wp_safe_redirect( car_ideje_url( array( 'kategorija' => $t->slug ) ), 301 );
				exit;
			}
		}
		// Brez JS: »Prižgi lanterno« → naključni članek.
		if ( isset( $_GET['nakljucna'] ) && is_page( CAR_IDEJE_STRAN ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$izbor = get_posts(
				array(
					'post_type'        => CAR_IDEJE_CPT,
					'post_status'      => 'publish',
					'posts_per_page'   => 1,
					'orderby'          => 'rand',
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
			nocache_headers();
			wp_safe_redirect( $izbor ? get_permalink( (int) $izbor[0] ) : car_ideje_url(), 302 );
			exit;
		}
	}
);

/* ==========================================================
   Podatki za naključno lanterno (JSON, predpomnjen)
   ========================================================== */

/**
 * Vse ideje iz objavljenih člankov za naključno lanterno.
 *
 * @return array<int, array<string, mixed>>
 */
function car_ideje_vse_ideje(): array {
	$podatki = get_transient( CAR_IDEJE_JSON_KLJUC );
	if ( is_array( $podatki ) ) {
		return $podatki;
	}
	$podatki = array();
	$clanki  = get_posts(
		array(
			'post_type'      => CAR_IDEJE_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 150,
			'no_found_rows'  => true,
		)
	);
	foreach ( $clanki as $c ) {
		foreach ( car_ideje_seznam( $c->ID ) as $i ) {
			if ( '' === $i['naslov'] ) {
				continue;
			}
			$podatki[] = array(
				'n' => $i['naslov'],
				'o' => $i['opis'],
				's' => $i['starost'],
				'c' => $i['cena'],
				'k' => $i['kje'],
				'a' => get_the_title( $c ),
				'u' => get_permalink( $c ),
			);
			if ( count( $podatki ) >= 400 ) {
				break 2;
			}
		}
	}
	set_transient( CAR_IDEJE_JSON_KLJUC, $podatki, DAY_IN_SECONDS );
	return $podatki;
}

$car_ideje_pocisti = static function ( $post_id = 0 ) {
	if ( ! $post_id || CAR_IDEJE_CPT === get_post_type( (int) $post_id ) ) {
		delete_transient( CAR_IDEJE_JSON_KLJUC );
	}
};
add_action( 'save_post_' . CAR_IDEJE_CPT, $car_ideje_pocisti );
add_action( 'deleted_post', $car_ideje_pocisti );
add_action( 'trashed_post', $car_ideje_pocisti );
add_action( 'untrashed_post', $car_ideje_pocisti );
add_action( 'updated_post_meta', static function ( $mid, $post_id, $kljuc ) use ( $car_ideje_pocisti ) {
	if ( CAR_IDEJE_META === $kljuc ) {
		$car_ideje_pocisti( $post_id );
	}
}, 10, 3 );
add_action( 'added_post_meta', static function ( $mid, $post_id, $kljuc ) use ( $car_ideje_pocisti ) {
	if ( CAR_IDEJE_META === $kljuc ) {
		$car_ideje_pocisti( $post_id );
	}
}, 10, 3 );
add_action( 'edited_' . CAR_IDEJE_TAX, static fn() => delete_transient( CAR_IDEJE_JSON_KLJUC ) );
unset( $car_ideje_pocisti );

/* ==========================================================
   Izpis: oznake in kartice
   ========================================================== */

/**
 * Ikona žebljička (za kraj).
 */
function car_ideje_ikona_kraj(): string {
	return '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M12 22s7-7.2 7-12a7 7 0 1 0-14 0c0 4.8 7 12 7 12z" fill="#8A3E1C"/><circle cx="12" cy="10" r="2.6" fill="#FFFBF0"/></svg>';
}

/**
 * Oznake ene ideje (kraj, starost, cena, notri/zunaj).
 */
function car_ideje_oznake_html( array $i, bool $s_krajem = true ): string {
	$o = array();
	if ( $s_krajem && '' !== $i['kraj'] ) {
		$o[] = '<li class="idj-tg">' . car_ideje_ikona_kraj() . '<span class="screen-reader-text">' . esc_html__( 'Kraj:', 'car-modrosti' ) . ' </span>' . esc_html( $i['kraj'] ) . '</li>';
	}
	if ( '' !== $i['starost'] ) {
		$o[] = '<li class="idj-tg"><span class="screen-reader-text">' . esc_html__( 'Starost:', 'car-modrosti' ) . ' </span>' . esc_html( $i['starost'] ) . '</li>';
	}
	if ( '' !== $i['cena'] ) {
		$o[] = '<li class="idj-tg"><span class="screen-reader-text">' . esc_html__( 'Cena:', 'car-modrosti' ) . ' </span>' . esc_html( $i['cena'] ) . '</li>';
	}
	$kje = array(
		'notri' => array( 'z', __( 'Notri', 'car-modrosti' ) ),
		'zunaj' => array( 'r', __( 'Zunaj', 'car-modrosti' ) ),
		'oboje' => array( 'z', __( 'Notri in zunaj', 'car-modrosti' ) ),
	);
	if ( isset( $kje[ $i['kje'] ] ) ) {
		$o[] = '<li class="idj-tg ' . $kje[ $i['kje'] ][0] . '">' . esc_html( $kje[ $i['kje'] ][1] ) . '</li>';
	}
	return $o ? '<ul class="idj-oznake" role="list">' . implode( '', $o ) . '</ul>' : '';
}

/**
 * Kartica članka (kazalo in »Še več idej«).
 */
function car_ideje_kartica_html( WP_Post $post, string $naslov_tag = 'h3' ): string {
	$p   = car_ideje_povzetek( $post );
	$kat = car_ideje_kategorija_clanka( $post->ID );
	$ton = $kat ? ( array( 'dezevni-dan' => '', 'izleti' => ' z', 'doma' => '', 'letni-casi' => ' z', 'praznovanja' => ' r' )[ $kat->slug ] ?? '' ) : '';
	$meta = array();
	if ( $p['st'] ) {
		$meta[] = car_ideje_st_idej( $p['st'] );
	}
	if ( $p['starost'] ) {
		$meta[] = $p['starost'];
	}
	$meta[] = sprintf( /* translators: %d: minute */ __( '%d min branja', 'car-modrosti' ), $p['branje'] );
	$tag    = in_array( $naslov_tag, array( 'h2', 'h3' ), true ) ? $naslov_tag : 'h3';
	return sprintf(
		'<article class="idj-kartica">%1$s<%2$s class="idj-kartica-naslov"><a href="%3$s">%4$s</a></%2$s><p class="idj-kartica-meta">%5$s</p></article>',
		$kat ? '<span class="idj-tg' . esc_attr( $ton ) . '">' . esc_html( $kat->name ) . '</span>' : '',
		$tag,
		esc_url( get_permalink( $post ) ),
		esc_html( get_the_title( $post ) ),
		esc_html( implode( ' · ', $meta ) )
	);
}

/* ==========================================================
   Administracija: polje »Ideje v članku«
   ========================================================== */

add_action(
	'add_meta_boxes_' . CAR_IDEJE_CPT,
	static function () {
		add_meta_box( 'car-ideje-seznam', __( 'Oštevilčene ideje v članku', 'car-modrosti' ), 'car_ideje_meta_box', CAR_IDEJE_CPT, 'normal', 'high' );
	}
);

/**
 * Polje z idejami (ena ideja = en blok, ločen z »---«).
 */
function car_ideje_meta_box( WP_Post $post ): void {
	$vrednost = (string) get_post_meta( $post->ID, CAR_IDEJE_META, true );
	$ideje    = car_ideje_razcleni( $vrednost );
	$predloga = "Naslov: Pravljična ura v mestni knjižnici\nOpis: Vsako sredo popoldne, z blazinami in lutkami.\nStarost: 2–5 let\nCena: Brezplačno\nKje: notri\nKraj: Mestna knjižnica\nZemljevid: https://www.openstreetmap.org/…\n---\nNaslov: Druga ideja\nOpis: …";
	wp_nonce_field( 'car_ideje_shrani', 'car_ideje_nonce' );
	?>
	<p><?php esc_html_e( 'Vsako idejo zapišite v svoje vrstice in jih ločite z vrstico »---«. Vrstni red = številke na strani. Uvod članka napišite zgoraj v urejevalnik, kratek povzetek za kartico pa v »Izvleček«.', 'car-modrosti' ); ?></p>
	<p class="description">
		<?php esc_html_e( 'Vrstice: Naslov: · Opis: · Starost: (npr. 2–5 let ali 3+ let) · Cena: (Brezplačno ali npr. 6 € / uro) · Kje: notri | zunaj · Kraj: (npr. Mestna knjižnica) · Zemljevid: (neobvezna povezava na OpenStreetMap ali Google Zemljevide). Prazna polja se ne prikažejo.', 'car-modrosti' ); ?>
	</p>
	<p>
		<label for="car-ideje-besedilo" class="screen-reader-text"><?php esc_html_e( 'Ideje', 'car-modrosti' ); ?></label>
		<textarea id="car-ideje-besedilo" name="car_ideje_besedilo" rows="18" style="width:100%;font-family:Menlo,Consolas,monospace;font-size:13px;line-height:1.5" placeholder="<?php echo esc_attr( $predloga ); ?>"><?php echo esc_textarea( $vrednost ); ?></textarea>
	</p>
	<p>
		<label>
			<input type="checkbox" name="car_ideja_izpostavljena" value="1" <?php checked( (bool) get_post_meta( $post->ID, CAR_IDEJE_META_IZP, true ) ); ?>>
			<?php esc_html_e( 'Izpostavi v lanterni (na vrhu strani Ideje; če jih je več, velja najnovejši)', 'car-modrosti' ); ?>
		</label>
	</p>
	<?php if ( $ideje ) : ?>
		<p><strong><?php echo esc_html( sprintf( /* translators: %s: število idej */ __( 'Shranjeno: %s', 'car-modrosti' ), car_ideje_st_idej( count( $ideje ) ) ) ); ?></strong></p>
		<ol style="margin-top:0">
			<?php foreach ( $ideje as $i ) : ?>
				<li>
					<?php echo esc_html( $i['naslov'] ?: __( '(brez naslova)', 'car-modrosti' ) ); ?>
					<?php if ( $i['zemljevid'] ) : ?>
						– <a href="<?php echo esc_url( $i['zemljevid'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'zemljevid', 'car-modrosti' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php
	endif;
}

add_action(
	'save_post_' . CAR_IDEJE_CPT,
	static function ( int $post_id ) {
		if ( ! isset( $_POST['car_ideje_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['car_ideje_nonce'] ) ), 'car_ideje_shrani' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$besedilo = isset( $_POST['car_ideje_besedilo'] ) ? car_ideje_sanitiziraj( wp_unslash( $_POST['car_ideje_besedilo'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- car_ideje_sanitiziraj.
		update_post_meta( $post_id, CAR_IDEJE_META, $besedilo );
		update_post_meta( $post_id, CAR_IDEJE_META_IZP, ! empty( $_POST['car_ideja_izpostavljena'] ) );
		delete_transient( CAR_IDEJE_JSON_KLJUC );
	}
);

// Stolpca v seznamu člankov: število idej in izpostavljenost.
add_filter(
	'manage_' . CAR_IDEJE_CPT . '_posts_columns',
	static function ( array $stolpci ): array {
		$novi = array();
		foreach ( $stolpci as $k => $v ) {
			$novi[ $k ] = $v;
			if ( 'title' === $k ) {
				$novi['car_ideje_st']  = __( 'Ideje', 'car-modrosti' );
				$novi['car_ideje_izp'] = __( 'Lanterna', 'car-modrosti' );
			}
		}
		return $novi;
	}
);
add_action(
	'manage_' . CAR_IDEJE_CPT . '_posts_custom_column',
	static function ( string $stolpec, int $post_id ) {
		if ( 'car_ideje_st' === $stolpec ) {
			echo esc_html( (string) count( car_ideje_seznam( $post_id ) ) );
		} elseif ( 'car_ideje_izp' === $stolpec ) {
			echo get_post_meta( $post_id, CAR_IDEJE_META_IZP, true ) ? '<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Izpostavljeno', 'car-modrosti' ) . '</span>' : '–';
		}
	},
	10,
	2
);

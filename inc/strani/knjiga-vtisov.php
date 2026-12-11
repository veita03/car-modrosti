<?php
/**
 * Knjiga vtisov – »Pisma v skrinjici«.
 *
 * Vtisi so komentarji (tip "comment") na strani s potjo knjiga-vtisov:
 *  - comment_author   = ime (podpis),
 *  - comment_content  = besedilo pisma,
 *  - meta car_vtis_kraj  = kraj ali vloga (neobvezno),
 *  - meta _car_vtis_zeton = HMAC žetona, ki ga ima pisec v piškotku (za »samo vi vidite«, urejanje, umik),
 *  - meta car_vtis_primer = 1 pri vzorčnih pismih.
 * Vsak nov vtis gre v moderacijo (comment_approved = 0), ne glede na nastavitve razprave.
 * Obrazec se odda na admin-post.php (nonce, past za robote, omejitev pogostosti, Akismet prek wp_new_comment).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

const CAR_VTISI_POT          = 'knjiga-vtisov';
const CAR_VTISI_PISKOTEK     = 'car_vtisi_pisma';
const CAR_VTISI_NA_STRAN     = 6;
const CAR_VTISI_MAX_BESEDILO = 600;
const CAR_VTISI_MAX_IME      = 60;
const CAR_VTISI_MAX_KRAJ     = 60;
const CAR_VTISI_OMEJITEV     = 5;  // največ oddaj ...
const CAR_VTISI_OKNO         = 10; // ... v toliko minutah z istega naslova IP.

/**
 * ID strani »Knjiga vtisov« (0, če je ni).
 */
function car_vtisi_stran_id(): int {
	static $id = null;
	if ( null === $id ) {
		$stran = get_page_by_path( CAR_VTISI_POT );
		$id    = ( $stran && 'publish' === $stran->post_status ) ? (int) $stran->ID : 0;
	}
	return $id;
}

/**
 * Enkratno preimenovanje strani »Knjiga vtisov« v »Skrinja vtisov« (tudi na živi strani ob objavi teme).
 * Naslov in meni se spremenita, povezava /knjiga-vtisov/ ostane ista.
 */
add_action(
	'init',
	static function (): void {
		if ( get_option( 'car_vtisi_preimenovano' ) ) {
			return;
		}
		$stran = get_page_by_path( CAR_VTISI_POT );
		if ( $stran && 'Knjiga vtisov' === $stran->post_title ) {
			wp_update_post(
				array(
					'ID'         => $stran->ID,
					'post_title' => 'Skrinja vtisov',
				)
			);
		}
		foreach ( wp_get_nav_menus() as $meni ) {
			foreach ( (array) wp_get_nav_menu_items( $meni->term_id ) as $el ) {
				if ( 'Knjiga vtisov' === $el->title && ! empty( $el->db_id ) ) {
					wp_update_post( array( 'ID' => (int) $el->db_id, 'post_title' => 'Skrinja vtisov' ) );
				}
			}
		}
		update_option( 'car_vtisi_preimenovano', 1, false );
	},
	20
);

/**
 * Ali komentar pripada knjigi vtisov.
 */
function car_vtisi_je_vtis( $komentar ): bool {
	$komentar = get_comment( $komentar );
	return $komentar && car_vtisi_stran_id() && (int) $komentar->comment_post_ID === car_vtisi_stran_id();
}

/**
 * Slovenska dvojina/množina: 1 pismo, 2 pismi, 3 pisma, 5 pisem.
 */
function car_vtisi_pisem( int $n ): string {
	$m = $n % 100;
	if ( 1 === $m ) {
		$beseda = 'pismo';
	} elseif ( 2 === $m ) {
		$beseda = 'pismi';
	} elseif ( 3 === $m || 4 === $m ) {
		$beseda = 'pisma';
	} else {
		$beseda = 'pisem';
	}
	return number_format_i18n( $n ) . ' ' . $beseda;
}

/* ==========================================================
   Lastništvo pisma: žeton v piškotku ali WP-jev »moderation-hash«
   ========================================================== */

function car_vtisi_zeton_hash( string $zeton ): string {
	return hash_hmac( 'sha256', $zeton, wp_salt( 'auth' ) );
}

/**
 * Pari [ID komentarja => žeton] iz piškotka pisca.
 */
function car_vtisi_piskotek(): array {
	$pari = array();
	if ( empty( $_COOKIE[ CAR_VTISI_PISKOTEK ] ) || ! is_string( $_COOKIE[ CAR_VTISI_PISKOTEK ] ) ) {
		return $pari;
	}
	$surovo = sanitize_text_field( wp_unslash( $_COOKIE[ CAR_VTISI_PISKOTEK ] ) );
	foreach ( array_slice( explode( '|', $surovo ), 0, 10 ) as $del ) {
		if ( preg_match( '/^(\d{1,20})\.([A-Za-z0-9]{32})$/', $del, $m ) ) {
			$pari[ (int) $m[1] ] = $m[2];
		}
	}
	return $pari;
}

function car_vtisi_shrani_piskotek( array $pari ): void {
	$pari   = array_slice( $pari, -10, null, true );
	$vrsta  = array();
	foreach ( $pari as $id => $zeton ) {
		$vrsta[] = (int) $id . '.' . $zeton;
	}
	$vrednost = implode( '|', $vrsta );
	setcookie(
		CAR_VTISI_PISKOTEK,
		$vrednost,
		array(
			'expires'  => $vrednost ? time() + 60 * DAY_IN_SECONDS : time() - YEAR_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
}

/**
 * Ali je trenutni obiskovalec pisec tega pisma.
 *
 * @param WP_Comment $komentar Pismo.
 * @param string     $mod_hash WP-jev moderation-hash iz povezave po oddaji (neobvezno).
 */
function car_vtisi_lastnik( WP_Comment $komentar, string $mod_hash = '' ): bool {
	if ( ! car_vtisi_je_vtis( $komentar ) ) {
		return false;
	}
	$pari = car_vtisi_piskotek();
	$id   = (int) $komentar->comment_ID;
	if ( isset( $pari[ $id ] ) ) {
		$shranjen = (string) get_comment_meta( $id, '_car_vtis_zeton', true );
		if ( $shranjen && hash_equals( $shranjen, car_vtisi_zeton_hash( $pari[ $id ] ) ) ) {
			return true;
		}
	}
	return '' !== $mod_hash && hash_equals( wp_hash( $komentar->comment_date_gmt ), $mod_hash );
}

/**
 * Moderation-hash iz povezave (WP-jev mehanizem »unapproved« po oddaji).
 */
function car_vtisi_mod_hash_iz( array $vir ): string {
	return isset( $vir['moderation-hash'] ) && is_string( $vir['moderation-hash'] )
		? preg_replace( '/[^a-f0-9]/', '', strtolower( wp_unslash( $vir['moderation-hash'] ) ) )
		: '';
}

/**
 * Pisca še neodobrena pisma (vidi jih samo on).
 *
 * @return WP_Comment[]
 */
function car_vtisi_moja_cakajoca(): array {
	$ids        = array_keys( car_vtisi_piskotek() );
	$unapproved = isset( $_GET['unapproved'] ) ? absint( $_GET['unapproved'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$mod_hash   = car_vtisi_mod_hash_iz( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $unapproved ) {
		$ids[] = $unapproved;
	}
	$pisma = array();
	foreach ( array_unique( $ids ) as $id ) {
		$k = get_comment( $id );
		if ( ! $k || '0' !== (string) $k->comment_approved ) {
			continue;
		}
		if ( car_vtisi_lastnik( $k, $id === $unapproved ? $mod_hash : '' ) ) {
			$pisma[] = $k;
		}
	}
	usort( $pisma, static fn( $a, $b ) => strcmp( $b->comment_date_gmt, $a->comment_date_gmt ) );
	return $pisma;
}

/* ==========================================================
   Branje pisem
   ========================================================== */

function car_vtisi_stevilo(): int {
	if ( ! car_vtisi_stran_id() ) {
		return 0;
	}
	return (int) get_comments(
		array(
			'post_id' => car_vtisi_stran_id(),
			'status'  => 'approve',
			'type'    => 'comment',
			'parent'  => 0,
			'count'   => true,
		)
	);
}

/**
 * Odobrena pisma ene strani skrinjice, najnovejša najprej.
 *
 * @return WP_Comment[]
 */
function car_vtisi_pisma( int $stran ): array {
	if ( ! car_vtisi_stran_id() ) {
		return array();
	}
	return get_comments(
		array(
			'post_id'                   => car_vtisi_stran_id(),
			'status'                    => 'approve',
			'type'                      => 'comment',
			'parent'                    => 0,
			'orderby'                   => 'comment_date_gmt',
			'order'                     => 'DESC',
			'number'                    => CAR_VTISI_NA_STRAN,
			'offset'                    => max( 0, $stran - 1 ) * CAR_VTISI_NA_STRAN,
			'update_comment_meta_cache' => true,
		)
	);
}

/**
 * Odobreni odgovori skrbnikov na dana pisma: [ID pisma => WP_Comment].
 */
function car_vtisi_odgovori( array $ids ): array {
	if ( ! $ids ) {
		return array();
	}
	$odg = array();
	foreach ( get_comments(
		array(
			'parent__in' => array_map( 'intval', $ids ),
			'status'     => 'approve',
			'orderby'    => 'comment_date_gmt',
			'order'      => 'ASC',
		)
	) as $k ) {
		$odg[ (int) $k->comment_parent ] ??= $k;
	}
	return $odg;
}

/* ==========================================================
   Oddaja, urejanje in umik pisma
   ========================================================== */

/**
 * Preusmeritev nazaj na knjigo vtisov z oznako stanja.
 */
function car_vtisi_preusmeri( string $stanje, array $dodatno = array(), string $sidro = 'skrinjica' ): void {
	$url = get_permalink( car_vtisi_stran_id() );
	if ( ! $url ) {
		$url = home_url( '/' );
	}
	$url = add_query_arg( array_merge( array( 'vtis' => $stanje ), $dodatno ), $url );
	wp_safe_redirect( $url . '#' . $sidro, 303 );
	exit;
}

/**
 * Prebere in preveri polja pisma. Vrne [podatki, koda_napake].
 */
function car_vtisi_preberi_polja(): array {
	// phpcs:disable WordPress.Security.NonceVerification -- nonce preveri klicatelj.
	$ime      = isset( $_POST['vtis_ime'] ) ? sanitize_text_field( wp_unslash( $_POST['vtis_ime'] ) ) : '';
	$kraj     = isset( $_POST['vtis_kraj'] ) ? sanitize_text_field( wp_unslash( $_POST['vtis_kraj'] ) ) : '';
	$besedilo = isset( $_POST['vtis_besedilo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['vtis_besedilo'] ) ) : '';
	// phpcs:enable
	$besedilo = trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', $besedilo ) ) );
	$podatki  = array(
		'ime'      => trim( $ime ),
		'kraj'     => trim( $kraj ),
		'besedilo' => $besedilo,
	);
	$napaka   = '';
	if ( '' === $podatki['ime'] || mb_strlen( $podatki['ime'] ) > CAR_VTISI_MAX_IME ) {
		$napaka = 'ime';
	} elseif ( mb_strlen( $podatki['kraj'] ) > CAR_VTISI_MAX_KRAJ ) {
		$napaka = 'kraj';
	} elseif ( mb_strlen( $podatki['besedilo'] ) < 3 ) {
		$napaka = 'besedilo';
	} elseif ( mb_strlen( $podatki['besedilo'] ) > CAR_VTISI_MAX_BESEDILO ) {
		$napaka = 'dolzina';
	}
	return array( $podatki, $napaka );
}

/**
 * Shrani osnutek (da obiskovalec po napaki ne izgubi besedila) in vrne ključ.
 */
function car_vtisi_osnutek( array $podatki ): string {
	$kljuc = wp_generate_password( 16, false );
	set_transient( 'car_vtis_osnutek_' . $kljuc, $podatki, 10 * MINUTE_IN_SECONDS );
	return $kljuc;
}

function car_vtisi_ip_kljuc(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'car_vtis_rl_' . md5( $ip . wp_salt( 'nonce' ) );
}

function car_vtisi_oddaj(): void {
	if ( ! car_vtisi_stran_id() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$nonce = isset( $_POST['_car_vtis_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_car_vtis_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'car_vtis_oddaj' ) ) {
		car_vtisi_preusmeri( 'napaka', array( 'koda' => 'seja' ), 'pisi' );
	}
	// Past za robote: človek tega polja ne vidi. Robot dobi enak odgovor kot človek.
	if ( ! empty( $_POST['spletna_stran'] ) ) {
		car_vtisi_preusmeri( 'poslan' );
	}

	list( $podatki, $napaka ) = car_vtisi_preberi_polja();
	if ( $napaka ) {
		car_vtisi_preusmeri( 'napaka', array( 'koda' => $napaka, 'osnutek' => car_vtisi_osnutek( $podatki ) ), 'pisi' );
	}

	// Omejitev pogostosti (poleg WP-jeve zaščite pred poplavo komentarjev).
	$rl     = car_vtisi_ip_kljuc();
	$oddaje = (int) get_transient( $rl );
	if ( $oddaje >= CAR_VTISI_OMEJITEV ) {
		car_vtisi_preusmeri( 'napaka', array( 'koda' => 'prehitro', 'osnutek' => car_vtisi_osnutek( $podatki ) ), 'pisi' );
	}
	set_transient( $rl, $oddaje + 1, CAR_VTISI_OKNO * MINUTE_IN_SECONDS );

	$zeton = wp_generate_password( 32, false );
	$id    = wp_new_comment(
		wp_slash(
			array(
				'comment_post_ID'      => car_vtisi_stran_id(),
				'comment_author'       => $podatki['ime'],
				'comment_author_email' => '',
				'comment_author_url'   => '',
				'comment_content'      => $podatki['besedilo'],
				'comment_type'         => 'comment',
				'comment_parent'       => 0,
				'user_id'              => get_current_user_id(),
				'comment_meta'         => array(
					'car_vtis_kraj'   => $podatki['kraj'],
					'_car_vtis_zeton' => car_vtisi_zeton_hash( $zeton ),
				),
			)
		),
		true
	);

	if ( is_wp_error( $id ) || ! $id ) {
		$koda = is_wp_error( $id ) && in_array( $id->get_error_code(), array( 'comment_duplicate', 'comment_flood' ), true )
			? ( 'comment_duplicate' === $id->get_error_code() ? 'podvojeno' : 'prehitro' )
			: 'shranjevanje';
		car_vtisi_preusmeri( 'napaka', array( 'koda' => $koda, 'osnutek' => car_vtisi_osnutek( $podatki ) ), 'pisi' );
	}

	$komentar = get_comment( $id );
	$pari     = car_vtisi_piskotek();
	$pari[ (int) $id ] = $zeton;
	car_vtisi_shrani_piskotek( $pari );

	car_vtisi_preusmeri(
		'poslan',
		array(
			'unapproved'      => (int) $id,
			'moderation-hash' => wp_hash( $komentar->comment_date_gmt ),
		)
	);
}
add_action( 'admin_post_nopriv_car_vtis_oddaj', 'car_vtisi_oddaj' );
add_action( 'admin_post_car_vtis_oddaj', 'car_vtisi_oddaj' );

/**
 * Pisec ureja ali umakne svoje še neodobreno pismo.
 */
function car_vtisi_pisec_ukrep(): void {
	$ukrep = ( isset( $_POST['action'] ) && 'car_vtis_umakni' === $_POST['action'] ) ? 'umakni' : 'uredi'; // phpcs:ignore WordPress.Security.NonceVerification
	$id    = isset( $_POST['vtis_id'] ) ? absint( $_POST['vtis_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$nonce = isset( $_POST['_car_vtis_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_car_vtis_nonce'] ) ) : '';
	if ( ! car_vtisi_stran_id() || ! $id || ! wp_verify_nonce( $nonce, 'car_vtis_lastnik_' . $id ) ) {
		car_vtisi_preusmeri( 'napaka', array( 'koda' => 'seja', 'v' => 'pismo' ), 'pisma' );
	}
	$mod_hash = car_vtisi_mod_hash_iz( $_POST );
	$komentar = get_comment( $id );
	if ( ! $komentar || '0' !== (string) $komentar->comment_approved || ! car_vtisi_lastnik( $komentar, $mod_hash ) ) {
		car_vtisi_preusmeri( 'napaka', array( 'koda' => 'dostop', 'v' => 'pismo' ), 'pisma' );
	}
	$ohrani = $mod_hash ? array(
		'unapproved'      => $id,
		'moderation-hash' => $mod_hash,
	) : array();

	if ( 'umakni' === $ukrep ) {
		wp_trash_comment( $id );
		$pari = car_vtisi_piskotek();
		unset( $pari[ $id ] );
		car_vtisi_shrani_piskotek( $pari );
		car_vtisi_preusmeri( 'umaknjen', array(), 'pisma' );
	}

	list( $podatki, $napaka ) = car_vtisi_preberi_polja();
	if ( $napaka ) {
		car_vtisi_preusmeri( 'napaka', array_merge( $ohrani, array( 'koda' => $napaka, 'v' => 'pismo' ) ), 'pisma' );
	}
	wp_update_comment(
		wp_slash(
			array(
				'comment_ID'      => $id,
				'comment_author'  => $podatki['ime'],
				'comment_content' => $podatki['besedilo'],
			)
		)
	);
	update_comment_meta( $id, 'car_vtis_kraj', $podatki['kraj'] );
	car_vtisi_preusmeri( 'urejen', $ohrani, 'pisma' );
}
add_action( 'admin_post_nopriv_car_vtis_uredi', 'car_vtisi_pisec_ukrep' );
add_action( 'admin_post_car_vtis_uredi', 'car_vtisi_pisec_ukrep' );
add_action( 'admin_post_nopriv_car_vtis_umakni', 'car_vtisi_pisec_ukrep' );
add_action( 'admin_post_car_vtis_umakni', 'car_vtisi_pisec_ukrep' );

/**
 * Vsak vtis obiskovalca najprej čaka na odobritev (tudi če je moderacija sicer izklopljena).
 * Skrbniki (moderate_comments) lahko odgovarjajo neposredno.
 */
add_filter(
	'pre_comment_approved',
	static function ( $odobreno, $podatki ) {
		if ( is_wp_error( $odobreno ) || in_array( $odobreno, array( 'spam', 'trash' ), true ) ) {
			return $odobreno;
		}
		if ( car_vtisi_stran_id() && (int) ( $podatki['comment_post_ID'] ?? 0 ) === car_vtisi_stran_id() && ! current_user_can( 'moderate_comments' ) ) {
			return 0;
		}
		return $odobreno;
	},
	99,
	2
);

/**
 * Običajni obrazec za komentarje je na tej strani zaprt – pisma gredo samo skozi skrinjico.
 */
add_filter(
	'comments_open',
	static fn( $odprto, $post_id ) => ( car_vtisi_stran_id() && (int) $post_id === car_vtisi_stran_id() ) ? false : $odprto,
	10,
	2
);

/* ==========================================================
   Blok
   ========================================================== */

add_action(
	'init',
	static function () {
		register_block_type( get_theme_file_path( 'blocks/knjiga-vtisov' ) );
	}
);

/* ==========================================================
   Skrbništvo: Komentarji › Skrinja vtisov
   ========================================================== */

add_action(
	'admin_menu',
	static function () {
		$id = car_vtisi_stran_id();
		if ( ! $id ) {
			return;
		}
		$caka   = (int) get_comments(
			array(
				'post_id' => $id,
				'status'  => 'hold',
				'count'   => true,
			)
		);
		$oznaka = __( 'Skrinja vtisov', 'car-modrosti' );
		if ( $caka ) {
			$oznaka .= sprintf( ' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $caka );
		}
		add_submenu_page(
			'edit-comments.php',
			__( 'Skrinja vtisov', 'car-modrosti' ),
			$oznaka,
			'moderate_comments',
			'edit-comments.php?p=' . $id . ( $caka ? '&comment_status=moderated' : '' )
		);
	}
);

/**
 * V seznamu komentarjev pokaži kraj/vlogo in oznako vzorca.
 */
add_filter(
	'comment_text',
	static function ( $besedilo, $komentar = null ) {
		if ( ! is_admin() || ! $komentar instanceof WP_Comment || ! car_vtisi_je_vtis( $komentar ) || $komentar->comment_parent ) {
			return $besedilo;
		}
		$kraj   = (string) get_comment_meta( $komentar->comment_ID, 'car_vtis_kraj', true );
		$primer = get_comment_meta( $komentar->comment_ID, 'car_vtis_primer', true );
		$glava  = '<p style="margin:0 0 .4em;color:#5F6B2E"><strong>' . esc_html__( 'Skrinja vtisov', 'car-modrosti' ) . '</strong>';
		if ( '' !== $kraj ) {
			$glava .= ' · ' . esc_html__( 'kraj ali vloga:', 'car-modrosti' ) . ' ' . esc_html( $kraj );
		}
		if ( $primer ) {
			$glava .= ' · <em>' . esc_html__( 'vzorčno pismo (lahko ga izbrišete)', 'car-modrosti' ) . '</em>';
		}
		return $glava . '</p>' . $besedilo;
	},
	10,
	2
);

/**
 * Urejanje kraja/vloge na zaslonu »Uredi komentar«.
 */
add_action(
	'add_meta_boxes_comment',
	static function ( $komentar ) {
		if ( ! car_vtisi_je_vtis( $komentar ) || $komentar->comment_parent ) {
			return;
		}
		add_meta_box(
			'car-vtis-kraj',
			__( 'Skrinja vtisov – podpis', 'car-modrosti' ),
			static function ( $k ) {
				wp_nonce_field( 'car_vtis_kraj_' . $k->comment_ID, '_car_vtis_kraj_nonce' );
				printf(
					'<p><label for="car-vtis-kraj">%1$s</label><br><input type="text" class="widefat" id="car-vtis-kraj" name="car_vtis_kraj" maxlength="%2$d" value="%3$s"></p>',
					esc_html__( 'Kraj ali vloga (neobvezno)', 'car-modrosti' ),
					(int) CAR_VTISI_MAX_KRAJ,
					esc_attr( (string) get_comment_meta( $k->comment_ID, 'car_vtis_kraj', true ) )
				);
			},
			'comment',
			'normal'
		);
	}
);

add_action(
	'edit_comment',
	static function ( $id ) {
		if ( ! isset( $_POST['_car_vtis_kraj_nonce'], $_POST['car_vtis_kraj'] ) || ! current_user_can( 'edit_comment', $id ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_car_vtis_kraj_nonce'] ) ), 'car_vtis_kraj_' . $id ) ) {
			return;
		}
		$kraj = mb_substr( sanitize_text_field( wp_unslash( $_POST['car_vtis_kraj'] ) ), 0, CAR_VTISI_MAX_KRAJ );
		update_comment_meta( $id, 'car_vtis_kraj', $kraj );
	}
);

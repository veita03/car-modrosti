<?php
/**
 * Povejte nam – »Povej svojo zgodbo«.
 *
 * Obiskovalec pošlje zgodbo kot video, glasovno sporočilo ali zapis. Vse gre
 * zasebno k skrbniku (CPT car_zgodba, status »Čaka na pregled«). Posnetki so
 * priponke zgodbe v zaščiteni mapi uploads/car-zgodbe/ in se strežejo samo prek
 * preverjenega posrednika. V »Video kotičku« so le videi, ki jih je skrbnik
 * odobril (objavil) in obkljukal »Prikaži v video kotičku« – in le, če je
 * obiskovalec dovolil objavo.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

const CAR_PN_CPT       = 'car_zgodba';
const CAR_PN_AKCIJA    = 'car_povejte_nam';
const CAR_PN_POSNETEK  = 'car_zgodba_posnetek';
const CAR_PN_MAPA      = 'car-zgodbe';
const CAR_PN_NA_URO    = 4;  // oddaj na IP v eni uri
const CAR_PN_NA_DAN    = 60; // vseh oddaj v enem dnevu (varovalka pred poplavo)
const CAR_PN_MAX_ZAPIS = 6000;

/**
 * Dovoljene vrste, končnice in omejitve.
 *
 * @return array<string, array{ime:string, koncnice:string[], mb:int, sekund:int}>
 */
function car_pn_vrste(): array {
	return array(
		'video' => array(
			'ime'      => __( 'Video', 'car-modrosti' ),
			'koncnice' => array( 'mp4', 'm4v', 'webm', 'mov' ),
			'mb'       => 100,
			'sekund'   => 120,
		),
		'glas'  => array(
			'ime'      => __( 'Glas', 'car-modrosti' ),
			'koncnice' => array( 'm4a', 'mp3', 'ogg', 'oga', 'opus', 'wav', 'webm' ),
			'mb'       => 20,
			'sekund'   => 180,
		),
		'zapis' => array(
			'ime'      => __( 'Zapis', 'car-modrosti' ),
			'koncnice' => array(),
			'mb'       => 0,
			'sekund'   => 0,
		),
	);
}

/**
 * Največja velikost datoteke za vrsto v bajtih (upošteva tudi omejitve PHP).
 */
function car_pn_max_bajtov( string $vrsta ): int {
	$v = car_pn_vrste()[ $vrsta ] ?? null;
	if ( ! $v || ! $v['mb'] ) {
		return 0;
	}
	return (int) min( $v['mb'] * MB_IN_BYTES, wp_max_upload_size() );
}

/**
 * MIME za shranjeno priponko (iz končnice in vrste – ne iz brskalnika).
 */
function car_pn_mime( string $koncnica, string $vrsta ): string {
	$mime = array(
		'mp4'  => 'video/mp4',
		'm4v'  => 'video/mp4',
		'mov'  => 'video/quicktime',
		'm4a'  => 'audio/mp4',
		'mp3'  => 'audio/mpeg',
		'ogg'  => 'audio/ogg',
		'oga'  => 'audio/ogg',
		'opus' => 'audio/ogg',
		'wav'  => 'audio/wav',
	);
	if ( 'webm' === $koncnica ) {
		return 'glas' === $vrsta ? 'audio/webm' : 'video/webm';
	}
	return $mime[ $koncnica ] ?? '';
}

/**
 * Ali je dejanski (finfo) MIME skladen z vrsto?
 */
function car_pn_dejanski_mime_ok( string $dejanski, string $vrsta ): bool {
	$dejanski = strtolower( $dejanski );
	if ( 'video' === $vrsta ) {
		return str_starts_with( $dejanski, 'video/' );
	}
	// Zvok: avdio, ogg ali posoda, ki jo libmagic prepozna kot video (webm/mp4 brez slike).
	return str_starts_with( $dejanski, 'audio/' )
		|| in_array( $dejanski, array( 'application/ogg', 'video/webm', 'video/mp4', 'video/ogg' ), true );
}

/* ==========================================================
   Podatki: zasebni CPT car_zgodba
   ========================================================== */
add_action(
	'init',
	function () {
		register_post_type(
			CAR_PN_CPT,
			array(
				'labels'              => array(
					'name'               => __( 'Zgodbe obiskovalcev', 'car-modrosti' ),
					'singular_name'      => __( 'Zgodba obiskovalca', 'car-modrosti' ),
					'menu_name'          => __( 'Povejte nam', 'car-modrosti' ),
					'all_items'          => __( 'Vse zgodbe', 'car-modrosti' ),
					'edit_item'          => __( 'Preglej zgodbo', 'car-modrosti' ),
					'view_item'          => __( 'Poglej zgodbo', 'car-modrosti' ),
					'search_items'       => __( 'Išči zgodbe', 'car-modrosti' ),
					'not_found'          => __( 'Še ni poslanih zgodb.', 'car-modrosti' ),
					'not_found_in_trash' => __( 'V košu ni zgodb.', 'car-modrosti' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'menu_position'       => 26,
				'menu_icon'           => 'dashicons-format-video',
				'supports'            => array( 'title', 'editor' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			)
		);

		register_block_type( get_theme_file_path( 'blocks/povejte-nam' ) );
	}
);

/**
 * Pot in URL zaščitene mape (uploads/car-zgodbe). Ob prvem klicu doda .htaccess in index.php.
 *
 * @return array{pot:string, url:string}
 */
function car_pn_mapa(): array {
	$up  = wp_get_upload_dir();
	$pot = trailingslashit( $up['basedir'] ) . CAR_PN_MAPA;
	if ( ! is_dir( $pot ) ) {
		wp_mkdir_p( $pot );
	}
	if ( is_dir( $pot ) && ! file_exists( $pot . '/.htaccess' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $pot . '/.htaccess', "# Čar modrosti: zasebni posnetki – samo prek preverjenega posrednika.\nOptions -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $pot . '/index.php', "<?php\n// Silence is golden.\n" );
	}
	return array(
		'pot' => $pot,
		'url' => trailingslashit( $up['baseurl'] ) . CAR_PN_MAPA,
	);
}

/**
 * Ali je priponka zaščiten posnetek zgodbe?
 */
function car_pn_je_posnetek( int $id ): bool {
	return (bool) get_post_meta( $id, '_car_zgodba_zasciteno', true );
}

/**
 * Javni URL posnetka (vedno prek posrednika, nikoli neposredno do datoteke).
 */
function car_pn_url_posnetka( int $priponka ): string {
	return add_query_arg(
		array(
			'action' => CAR_PN_POSNETEK,
			'id'     => $priponka,
		),
		admin_url( 'admin-post.php' )
	);
}

add_filter(
	'wp_get_attachment_url',
	function ( $url, $id ) {
		return car_pn_je_posnetek( (int) $id ) ? car_pn_url_posnetka( (int) $id ) : $url;
	},
	10,
	2
);

/**
 * Ali je zgodba prikazana v Video kotičku (odobrena + soglasje + obkljukano)?
 */
function car_pn_v_koticku( int $zgodba ): bool {
	$p = get_post( $zgodba );
	return $p
		&& CAR_PN_CPT === $p->post_type
		&& 'publish' === $p->post_status
		&& 'video' === get_post_meta( $zgodba, '_car_zgodba_vrsta', true )
		&& '1' === (string) get_post_meta( $zgodba, '_car_zgodba_soglasje_objave', true )
		&& '1' === (string) get_post_meta( $zgodba, '_car_zgodba_v_koticku', true );
}

/**
 * Zgodbe za Video kotiček.
 *
 * @return WP_Post[]
 */
function car_pn_koticek_zgodbe( int $najvec = 12 ): array {
	$q = new WP_Query(
		array(
			'post_type'              => CAR_PN_CPT,
			'post_status'            => 'publish',
			'posts_per_page'         => $najvec,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'             => array(
				'relation' => 'AND',
				array(
					'key'   => '_car_zgodba_vrsta',
					'value' => 'video',
				),
				array(
					'key'   => '_car_zgodba_soglasje_objave',
					'value' => '1',
				),
				array(
					'key'   => '_car_zgodba_v_koticku',
					'value' => '1',
				),
			),
		)
	);
	return $q->posts;
}

/**
 * Trajanje v obliki m:ss.
 */
function car_pn_cas( int $s ): string {
	return $s > 0 ? sprintf( '%d:%02d', intdiv( $s, 60 ), $s % 60 ) : '';
}

/* ==========================================================
   Posrednik za posnetke (z delnim prenosom – Range – za previjanje)
   ========================================================== */
function car_pn_strezi_posnetek() {
	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$p      = $id ? get_post( $id ) : null;
	$zgodba = $p ? (int) $p->post_parent : 0;
	if ( ! $p || 'attachment' !== $p->post_type || ! car_pn_je_posnetek( $id ) || ! $zgodba
		|| ! ( current_user_can( 'edit_post', $zgodba ) || car_pn_v_koticku( $zgodba ) ) ) {
		status_header( 404 );
		nocache_headers();
		exit;
	}

	$mapa = realpath( car_pn_mapa()['pot'] );
	$pot  = realpath( (string) get_attached_file( $id ) );
	if ( ! $mapa || ! $pot || ! str_starts_with( $pot, $mapa . DIRECTORY_SEPARATOR ) || ! is_readable( $pot ) ) {
		status_header( 404 );
		exit;
	}

	$velikost = (int) filesize( $pot );
	$zacetek  = 0;
	$konec    = $velikost - 1;
	$obseg    = isset( $_SERVER['HTTP_RANGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) : '';

	while ( ob_get_level() ) {
		ob_end_clean();
	}
	header( 'Content-Type: ' . ( get_post_mime_type( $id ) ?: 'application/octet-stream' ) );
	header( 'Accept-Ranges: bytes' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Content-Disposition: inline' );
	header( 'Cache-Control: private, max-age=0, no-store' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	if ( $obseg && preg_match( '/^bytes=(\d*)-(\d*)$/', $obseg, $m ) ) {
		if ( '' === $m[1] && '' !== $m[2] ) {
			$zacetek = max( 0, $velikost - (int) $m[2] );
		} else {
			$zacetek = (int) $m[1];
			$konec   = '' === $m[2] ? $konec : min( (int) $m[2], $velikost - 1 );
		}
		if ( $zacetek > $konec || $zacetek >= $velikost ) {
			status_header( 416 );
			header( 'Content-Range: bytes */' . $velikost );
			exit;
		}
		status_header( 206 );
		header( sprintf( 'Content-Range: bytes %d-%d/%d', $zacetek, $konec, $velikost ) );
	} else {
		status_header( 200 );
	}
	header( 'Content-Length: ' . ( $konec - $zacetek + 1 ) );

	// phpcs:disable WordPress.WP.AlternativeFunctions
	$f = fopen( $pot, 'rb' );
	if ( $f ) {
		fseek( $f, $zacetek );
		$ostane = $konec - $zacetek + 1;
		while ( $ostane > 0 && ! feof( $f ) && ! connection_aborted() ) {
			$kos = fread( $f, (int) min( 262144, $ostane ) );
			if ( false === $kos ) {
				break;
			}
			echo $kos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			flush();
			$ostane -= strlen( $kos );
		}
		fclose( $f );
	}
	// phpcs:enable
	exit;
}
add_action( 'admin_post_' . CAR_PN_POSNETEK, 'car_pn_strezi_posnetek' );
add_action( 'admin_post_nopriv_' . CAR_PN_POSNETEK, 'car_pn_strezi_posnetek' );

/* ==========================================================
   Oddaja obrazca
   ========================================================== */

/**
 * IP obiskovalca (samo REMOTE_ADDR – glavam posrednikov ne zaupamo).
 */
function car_pn_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * Sporočila za napake (koda → besedilo). Ne odbijamo vsebine uporabnika.
 */
function car_pn_sporocilo( string $koda ): string {
	$mb = static fn( string $v ): string => size_format( car_pn_max_bajtov( $v ) );
	$s  = array(
		'hvala'      => __( 'Hvala! Vašo zgodbo smo prejeli. Najprej jo pogledamo sami, odgovor dobite na vaš e-naslov.', 'car-modrosti' ),
		'seja'       => __( 'Obrazec je potekel. Osvežite stran in poskusite znova.', 'car-modrosti' ),
		'prehitro'   => __( 'Prejeli smo že več zgodb z vašega naslova. Poskusite znova čez kakšno uro.', 'car-modrosti' ),
		'polja'      => __( 'Vpišite ime in veljaven e-naslov ter potrdite soglasje.', 'car-modrosti' ),
		'vrsta'      => __( 'Izberite, kako boste povedali: video, glas ali zapis.', 'car-modrosti' ),
		'zapis'      => sprintf( /* translators: %d: največ znakov */ __( 'Zapišite svojo zgodbo (največ %d znakov).', 'car-modrosti' ), CAR_PN_MAX_ZAPIS ),
		'datoteka'   => __( 'Posnemite ali naložite posnetek.', 'car-modrosti' ),
		'prevelika'  => sprintf( /* translators: 1: video limit, 2: audio limit */ __( 'Posnetek je prevelik. Največ %1$s za video in %2$s za glasovno sporočilo.', 'car-modrosti' ), $mb( 'video' ), $mb( 'glas' ) ),
		'oblika'     => __( 'Te vrste datoteke ne moremo sprejeti. Video: MP4, WEBM ali MOV. Glas: M4A, MP3, OGG, WAV ali WEBM.', 'car-modrosti' ),
		'nalaganje'  => __( 'Nalaganje ni uspelo. Poskusite znova ali izberite manjšo datoteko.', 'car-modrosti' ),
		'napaka'     => __( 'Nekaj je šlo narobe. Poskusite znova čez trenutek.', 'car-modrosti' ),
	);
	return $s[ $koda ] ?? $s['napaka'];
}

/**
 * Konča oddajo: JSON (XHR) ali preusmeritev nazaj na stran (brez JS).
 */
function car_pn_odgovor( string $koda, bool $ajax ) {
	$ok = 'hvala' === $koda;
	if ( $ajax ) {
		wp_send_json(
			array(
				'ok'          => $ok,
				'koda'        => $koda,
				'sporocilo'   => car_pn_sporocilo( $koda ),
			),
			$ok ? 200 : 400
		);
	}
	$stran = get_page_by_path( 'povejte-nam' );
	$nazaj = $stran ? get_permalink( $stran ) : ( wp_get_referer() ?: home_url( '/' ) );
	wp_safe_redirect( add_query_arg( 'pn', $koda, remove_query_arg( 'pn', $nazaj ) ) . '#povej-zgodbo' );
	exit;
}

/**
 * Omejitev oddaj: na IP in skupno na dan. Vrne true, če je oddaja dovoljena (in jo prešteje).
 */
function car_pn_omejitev(): bool {
	$kljuc = 'car_pn_' . md5( car_pn_ip() . wp_salt( 'nonce' ) );
	$ip    = get_transient( $kljuc );
	$ip    = is_array( $ip ) ? $ip : array( 0, time() );
	$dan   = (int) get_transient( 'car_pn_dan' );
	if ( $ip[0] >= CAR_PN_NA_URO || $dan >= CAR_PN_NA_DAN ) {
		return false;
	}
	set_transient( $kljuc, array( $ip[0] + 1, $ip[1] ), max( 60, HOUR_IN_SECONDS - ( time() - $ip[1] ) ) );
	set_transient( 'car_pn_dan', $dan + 1, DAY_IN_SECONDS );
	return true;
}

/**
 * Žeton časa izrisa (past za robote, ki obrazec oddajo v trenutku).
 */
function car_pn_casovni_zeton(): string {
	$t = (string) time();
	return $t . '.' . substr( wp_hash( 'car_pn|' . $t ), 0, 16 );
}

function car_pn_oddaja() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$ajax = ! empty( $_GET['ajax'] );
	// phpcs:enable

	// Telo zahteve večje od post_max_size: PHP zavrže $_POST in $_FILES.
	$dolzina = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
	$post_max = wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );
	if ( empty( $_POST ) && $dolzina > 0 && $post_max && $dolzina > $post_max ) {
		car_pn_odgovor( 'prevelika', $ajax );
	}

	if ( ! isset( $_POST['pn_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pn_nonce'] ) ), 'car_pn_poslji' ) ) {
		car_pn_odgovor( 'seja', $ajax );
	}

	// Lonček z medom in časovna past: robotu pokažemo »uspeh«, shranimo pa nič.
	$med  = isset( $_POST['pn_spletna'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pn_spletna'] ) ) ) : '';
	$cas  = isset( $_POST['pn_cas'] ) ? sanitize_text_field( wp_unslash( $_POST['pn_cas'] ) ) : '';
	$deli = explode( '.', $cas );
	$cas_ok = 2 === count( $deli )
		&& hash_equals( substr( wp_hash( 'car_pn|' . $deli[0] ), 0, 16 ), $deli[1] )
		&& time() - (int) $deli[0] >= 3;
	if ( '' !== $med || ! $cas_ok ) {
		car_pn_odgovor( 'hvala', $ajax );
	}

	$vrste = car_pn_vrste();
	$vrsta = isset( $_POST['pn_vrsta'] ) ? sanitize_key( wp_unslash( $_POST['pn_vrsta'] ) ) : '';
	if ( ! isset( $vrste[ $vrsta ] ) ) {
		car_pn_odgovor( 'vrsta', $ajax );
	}

	$ime        = isset( $_POST['pn_ime'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['pn_ime'] ) ), 0, 80 ) : '';
	$eposta     = isset( $_POST['pn_eposta'] ) ? sanitize_email( wp_unslash( $_POST['pn_eposta'] ) ) : '';
	$naslov     = isset( $_POST['pn_naslov'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['pn_naslov'] ) ), 0, 120 ) : '';
	$polnoleten = ! empty( $_POST['pn_polnoleten'] );
	$objava     = ! empty( $_POST['pn_objava'] );
	$zapis      = isset( $_POST['pn_zapis'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pn_zapis'] ) ) : '';
	$trajanje   = isset( $_POST['pn_trajanje'] ) ? min( 900, absint( $_POST['pn_trajanje'] ) ) : 0;

	if ( '' === $ime || ! is_email( $eposta ) || ! $polnoleten ) {
		car_pn_odgovor( 'polja', $ajax );
	}
	if ( 'zapis' === $vrsta && ( '' === trim( $zapis ) || mb_strlen( $zapis ) > CAR_PN_MAX_ZAPIS ) ) {
		car_pn_odgovor( 'zapis', $ajax );
	}

	// Preverjanje datoteke (pred štetjem omejitve, da napačna datoteka ne porabi poskusa).
	$datoteka = null;
	if ( 'zapis' !== $vrsta ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- preverjeno spodaj po poljih.
		$f = isset( $_FILES['pn_posnetek'] ) && is_array( $_FILES['pn_posnetek'] ) ? $_FILES['pn_posnetek'] : null;
		if ( ! $f || ! isset( $f['error'] ) || is_array( $f['error'] ) || UPLOAD_ERR_NO_FILE === (int) $f['error'] ) {
			car_pn_odgovor( 'datoteka', $ajax );
		}
		if ( in_array( (int) $f['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			car_pn_odgovor( 'prevelika', $ajax );
		}
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
			car_pn_odgovor( 'nalaganje', $ajax );
		}
		if ( (int) $f['size'] <= 0 || (int) $f['size'] > car_pn_max_bajtov( $vrsta ) ) {
			car_pn_odgovor( 'prevelika', $ajax );
		}
		$koncnica = strtolower( (string) pathinfo( sanitize_file_name( (string) $f['name'] ), PATHINFO_EXTENSION ) );
		$dejanski = '';
		if ( function_exists( 'finfo_open' ) ) {
			$fi = finfo_open( FILEINFO_MIME_TYPE );
			if ( $fi ) {
				$dejanski = (string) finfo_file( $fi, $f['tmp_name'] );
				finfo_close( $fi );
			}
		}
		if ( ! in_array( $koncnica, $vrste[ $vrsta ]['koncnice'], true ) || ! car_pn_dejanski_mime_ok( $dejanski, $vrsta ) ) {
			car_pn_odgovor( 'oblika', $ajax );
		}
		$datoteka = array(
			'f'        => $f,
			'koncnica' => $koncnica,
		);
	}

	if ( ! car_pn_omejitev() ) {
		car_pn_odgovor( 'prehitro', $ajax );
	}

	$zgodba = wp_insert_post(
		array(
			'post_type'    => CAR_PN_CPT,
			'post_status'  => 'pending',
			'post_title'   => '' !== $naslov ? $naslov : sprintf( /* translators: 1: vrsta, 2: ime */ __( '%1$s – %2$s', 'car-modrosti' ), $vrste[ $vrsta ]['ime'], $ime ),
			'post_content' => 'zapis' === $vrsta ? $zapis : '',
			'meta_input'   => array(
				'_car_zgodba_vrsta'           => $vrsta,
				'_car_zgodba_ime'             => $ime,
				'_car_zgodba_eposta'          => $eposta,
				'_car_zgodba_naslov'          => $naslov,
				'_car_zgodba_polnoleten'      => '1',
				'_car_zgodba_soglasje_objave' => $objava ? '1' : '0',
				'_car_zgodba_v_koticku'       => '0',
				'_car_zgodba_trajanje'        => $trajanje,
			),
		),
		true
	);
	if ( is_wp_error( $zgodba ) || ! $zgodba ) {
		car_pn_odgovor( 'napaka', $ajax );
	}

	if ( $datoteka ) {
		$priponka = car_pn_shrani_posnetek( (int) $zgodba, $datoteka['f'], $datoteka['koncnica'], $vrsta, $ime );
		if ( ! $priponka ) {
			wp_delete_post( (int) $zgodba, true );
			car_pn_odgovor( 'nalaganje', $ajax );
		}
	}

	car_pn_obvesti_skrbnika( (int) $zgodba );
	car_pn_odgovor( 'hvala', $ajax );
}
add_action( 'admin_post_' . CAR_PN_AKCIJA, 'car_pn_oddaja' );
add_action( 'admin_post_nopriv_' . CAR_PN_AKCIJA, 'car_pn_oddaja' );

/**
 * Shrani naloženo datoteko v zaščiteno mapo kot priponko zgodbe.
 *
 * @param array<string, mixed> $f Element iz $_FILES (že preverjen).
 */
function car_pn_shrani_posnetek( int $zgodba, array $f, string $koncnica, string $vrsta, string $ime ): int {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	car_pn_mapa();
	$v_mapo = static function ( array $d ): array {
		$d['subdir'] = '/' . CAR_PN_MAPA . '/' . gmdate( 'Y' );
		$d['path']   = $d['basedir'] . $d['subdir'];
		$d['url']    = $d['baseurl'] . $d['subdir'];
		return $d;
	};
	add_filter( 'upload_dir', $v_mapo );

	$mime       = car_pn_mime( $koncnica, $vrsta );
	$f['name']  = 'zgodba-' . $zgodba . '-' . strtolower( wp_generate_password( 20, false ) ) . '.' . $koncnica;
	$f['type']  = $mime;
	$rezultat   = wp_handle_upload(
		$f,
		array(
			'test_form' => false,
			'test_type' => false, // vrsto smo preverili sami (končnica + finfo), WP pa ne pozna audio/webm.
			'action'    => CAR_PN_AKCIJA,
		)
	);
	remove_filter( 'upload_dir', $v_mapo );

	if ( empty( $rezultat['file'] ) || ! empty( $rezultat['error'] ) ) {
		return 0;
	}

	$id = wp_insert_attachment(
		array(
			'post_mime_type' => $mime,
			'post_title'     => sprintf( /* translators: 1: vrsta, 2: ime */ __( 'Posnetek zgodbe (%1$s) – %2$s', 'car-modrosti' ), car_pn_vrste()[ $vrsta ]['ime'], $ime ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$rezultat['file'],
		$zgodba,
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		wp_delete_file( $rezultat['file'] );
		return 0;
	}
	update_post_meta( $id, '_car_zgodba_zasciteno', '1' );
	update_post_meta( $zgodba, '_car_zgodba_datoteka', $id );

	// getID3 (v jedru) ob nepopolnih posnetkih iz MediaRecorderja (npr. webm brez »cues«) sproža
	// opozorila; med branjem metapodatkov jih utišamo – trajanje imamo tudi od brskalnika.
	// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler
	set_error_handler( static fn( int $st ): bool => in_array( $st, array( E_WARNING, E_NOTICE, E_DEPRECATED, E_USER_WARNING, E_USER_NOTICE ), true ) );
	try {
		$meta = wp_generate_attachment_metadata( $id, $rezultat['file'] );
	} catch ( Throwable $e ) {
		$meta = array();
	} finally {
		restore_error_handler();
	}
	if ( $meta ) {
		wp_update_attachment_metadata( $id, $meta );
		if ( ! empty( $meta['length'] ) ) {
			update_post_meta( $zgodba, '_car_zgodba_trajanje', (int) $meta['length'] );
		}
	}
	return (int) $id;
}

/**
 * Obvestilo skrbniku (neuspeh pošiljanja ni napaka – npr. lokalno brez sendmail).
 */
function car_pn_obvesti_skrbnika( int $zgodba ) {
	$vrsta  = (string) get_post_meta( $zgodba, '_car_zgodba_vrsta', true );
	$ime    = (string) get_post_meta( $zgodba, '_car_zgodba_ime', true );
	$eposta = (string) get_post_meta( $zgodba, '_car_zgodba_eposta', true );
	$objava = '1' === (string) get_post_meta( $zgodba, '_car_zgodba_soglasje_objave', true );
	$stran  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

	$telo = implode(
		"\n",
		array(
			__( 'Na strani »Povejte nam« je prispela nova zgodba.', 'car-modrosti' ),
			'',
			__( 'Vrsta:', 'car-modrosti' ) . ' ' . ( car_pn_vrste()[ $vrsta ]['ime'] ?? $vrsta ),
			__( 'Naslov:', 'car-modrosti' ) . ' ' . get_the_title( $zgodba ),
			__( 'Ime:', 'car-modrosti' ) . ' ' . $ime,
			__( 'E-pošta:', 'car-modrosti' ) . ' ' . $eposta,
			__( 'Dovoli objavo v video kotičku:', 'car-modrosti' ) . ' ' . ( $objava ? __( 'da', 'car-modrosti' ) : __( 'ne', 'car-modrosti' ) ),
			'',
			__( 'Preglejte jo tukaj:', 'car-modrosti' ) . ' ' . admin_url( 'post.php?post=' . $zgodba . '&action=edit' ),
		)
	);
	$glave = is_email( $eposta ) ? array( 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $eposta ) ) : array();

	// wp_mail napake ujame sam (wp_mail_failed); rezultat namerno ignoriramo.
	wp_mail(
		(string) get_option( 'admin_email' ),
		/* translators: %s: ime strani */
		sprintf( __( '[%s] Nova zgodba za pregled', 'car-modrosti' ), $stran ),
		$telo,
		$glave
	);
}

/* ==========================================================
   Skrbništvo: stolpci, podrobnosti, video kotiček
   ========================================================== */
add_filter(
	'manage_' . CAR_PN_CPT . '_posts_columns',
	function ( array $s ): array {
		return array(
			'cb'      => $s['cb'] ?? '',
			'title'   => __( 'Naslov', 'car-modrosti' ),
			'pn_vrsta'  => __( 'Vrsta', 'car-modrosti' ),
			'pn_ime'    => __( 'Ime', 'car-modrosti' ),
			'pn_objava' => __( 'Soglasje objave', 'car-modrosti' ),
			'pn_status' => __( 'Status', 'car-modrosti' ),
			'date'    => __( 'Prejeto', 'car-modrosti' ),
		);
	}
);

add_action(
	'manage_' . CAR_PN_CPT . '_posts_custom_column',
	function ( string $stolpec, int $id ) {
		switch ( $stolpec ) {
			case 'pn_vrsta':
				$v = (string) get_post_meta( $id, '_car_zgodba_vrsta', true );
				echo esc_html( car_pn_vrste()[ $v ]['ime'] ?? '—' );
				if ( get_post_meta( $id, '_car_zgodba_primer', true ) ) {
					echo ' <em>(' . esc_html__( 'primer', 'car-modrosti' ) . ')</em>';
				}
				break;
			case 'pn_ime':
				$e = (string) get_post_meta( $id, '_car_zgodba_eposta', true );
				echo esc_html( (string) get_post_meta( $id, '_car_zgodba_ime', true ) );
				if ( is_email( $e ) ) {
					echo '<br><a href="' . esc_url( 'mailto:' . $e ) . '">' . esc_html( $e ) . '</a>';
				}
				break;
			case 'pn_objava':
				echo '1' === (string) get_post_meta( $id, '_car_zgodba_soglasje_objave', true )
					? esc_html__( 'Da', 'car-modrosti' )
					: esc_html__( 'Ne', 'car-modrosti' );
				break;
			case 'pn_status':
				echo esc_html( car_pn_status( $id ) );
				break;
		}
	},
	10,
	2
);

/**
 * Človeški opis statusa zgodbe.
 */
function car_pn_status( int $id ): string {
	$s = get_post_status( $id );
	if ( 'publish' === $s ) {
		return car_pn_v_koticku( $id ) ? __( 'Odobreno · v video kotičku', 'car-modrosti' ) : __( 'Odobreno (zasebno)', 'car-modrosti' );
	}
	if ( 'pending' === $s ) {
		return __( 'Čaka na pregled', 'car-modrosti' );
	}
	$o = get_post_status_object( (string) $s );
	return $o ? (string) $o->label : (string) $s;
}

// Oznaka »Odobri« namesto »Objavi« na urejevalniku zgodbe.
add_filter(
	'gettext',
	function ( $prevod, $besedilo ) {
		if ( ( 'Publish' === $besedilo || 'Update' === $besedilo ) && function_exists( 'get_current_screen' ) ) {
			$z = get_current_screen();
			if ( $z && CAR_PN_CPT === $z->post_type && 'post' === $z->base ) {
				return 'Publish' === $besedilo ? __( 'Odobri', 'car-modrosti' ) : __( 'Shrani', 'car-modrosti' );
			}
		}
		return $prevod;
	},
	10,
	2
);

add_action(
	'add_meta_boxes_' . CAR_PN_CPT,
	function () {
		add_meta_box( 'car_pn_podrobnosti', __( 'Poslana zgodba', 'car-modrosti' ), 'car_pn_box_podrobnosti', CAR_PN_CPT, 'normal', 'high' );
		add_meta_box( 'car_pn_koticek', __( 'Video kotiček', 'car-modrosti' ), 'car_pn_box_koticek', CAR_PN_CPT, 'side', 'high' );
	}
);

/**
 * Meta polje: podatki pošiljatelja in predvajalnik.
 */
function car_pn_box_podrobnosti( WP_Post $p ) {
	$v        = (string) get_post_meta( $p->ID, '_car_zgodba_vrsta', true );
	$e        = (string) get_post_meta( $p->ID, '_car_zgodba_eposta', true );
	$priponka = (int) get_post_meta( $p->ID, '_car_zgodba_datoteka', true );
	$t        = (int) get_post_meta( $p->ID, '_car_zgodba_trajanje', true );
	$vrstice  = array(
		__( 'Vrsta', 'car-modrosti' )            => car_pn_vrste()[ $v ]['ime'] ?? '—',
		__( 'Ime', 'car-modrosti' )              => (string) get_post_meta( $p->ID, '_car_zgodba_ime', true ),
		__( 'Polnoletnost / soglasje staršev', 'car-modrosti' ) => get_post_meta( $p->ID, '_car_zgodba_polnoleten', true ) ? __( 'potrjeno', 'car-modrosti' ) : '—',
		__( 'Dovoli objavo v video kotičku', 'car-modrosti' ) => '1' === (string) get_post_meta( $p->ID, '_car_zgodba_soglasje_objave', true ) ? __( 'da', 'car-modrosti' ) : __( 'ne', 'car-modrosti' ),
		__( 'Trajanje', 'car-modrosti' )         => car_pn_cas( $t ) ?: '—',
		__( 'Status', 'car-modrosti' )           => car_pn_status( $p->ID ),
	);
	echo '<table class="widefat striped" style="border:0"><tbody>';
	foreach ( $vrstice as $k => $vr ) {
		echo '<tr><th style="width:240px">' . esc_html( $k ) . '</th><td>' . esc_html( $vr ) . '</td></tr>';
	}
	echo '<tr><th>' . esc_html__( 'E-pošta (za odgovor)', 'car-modrosti' ) . '</th><td>' . ( is_email( $e ) ? '<a href="' . esc_url( 'mailto:' . $e ) . '">' . esc_html( $e ) . '</a>' : '—' ) . '</td></tr>';
	echo '</tbody></table>';

	if ( $priponka && get_post( $priponka ) ) {
		$url = car_pn_url_posnetka( $priponka );
		echo '<p style="margin-top:16px">';
		if ( str_starts_with( (string) get_post_mime_type( $priponka ), 'video/' ) && 'glas' !== $v ) {
			echo '<video controls preload="metadata" style="max-width:100%;max-height:420px;border-radius:8px;background:#000" src="' . esc_url( $url ) . '"></video>';
		} else {
			echo '<audio controls preload="metadata" style="width:100%" src="' . esc_url( $url ) . '"></audio>';
		}
		echo '</p><p><a class="button" href="' . esc_url( $url ) . '" download>' . esc_html__( 'Prenesi posnetek', 'car-modrosti' ) . '</a></p>';
	} elseif ( 'zapis' !== $v ) {
		echo '<p><em>' . esc_html__( 'Posnetek ni priložen.', 'car-modrosti' ) . '</em></p>';
	}
	if ( 'zapis' === $v ) {
		echo '<p class="description" style="margin-top:12px">' . esc_html__( 'Besedilo zapisa je v urejevalniku spodaj.', 'car-modrosti' ) . '</p>';
	}
	echo '<p class="description" style="margin-top:12px">' . esc_html__( 'Vse zgodbe so zasebne: tip vsebine nima javnih strani. »Odobri« pomeni le, da ste zgodbo pregledali; v video kotičku se prikaže samo, če to označite desno.', 'car-modrosti' ) . '</p>';
}

/**
 * Meta polje: prikaz v video kotičku.
 */
function car_pn_box_koticek( WP_Post $p ) {
	$v       = (string) get_post_meta( $p->ID, '_car_zgodba_vrsta', true );
	$dovoli  = '1' === (string) get_post_meta( $p->ID, '_car_zgodba_soglasje_objave', true );
	$vklopljeno = '1' === (string) get_post_meta( $p->ID, '_car_zgodba_v_koticku', true );
	wp_nonce_field( 'car_pn_koticek_' . $p->ID, 'car_pn_koticek_nonce' );
	if ( 'video' !== $v ) {
		echo '<p>' . esc_html__( 'V video kotičku so samo videi.', 'car-modrosti' ) . '</p>';
		return;
	}
	if ( ! $dovoli ) {
		echo '<p>' . esc_html__( 'Obiskovalec ni dovolil objave, zato video ne more v kotiček.', 'car-modrosti' ) . '</p>';
		return;
	}
	printf(
		'<label><input type="checkbox" name="car_pn_v_koticku" value="1" %s> %s</label><p class="description">%s</p>',
		checked( $vklopljeno, true, false ),
		esc_html__( 'Prikaži v video kotičku', 'car-modrosti' ),
		esc_html__( 'Video bo viden na strani »Povejte nam«, ko je zgodba odobrena.', 'car-modrosti' )
	);
}

add_action(
	'save_post_' . CAR_PN_CPT,
	function ( int $id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['car_pn_koticek_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['car_pn_koticek_nonce'] ) ), 'car_pn_koticek_' . $id )
			|| ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$dovoli = '1' === (string) get_post_meta( $id, '_car_zgodba_soglasje_objave', true );
		$video  = 'video' === get_post_meta( $id, '_car_zgodba_vrsta', true );
		update_post_meta( $id, '_car_zgodba_v_koticku', ( $dovoli && $video && ! empty( $_POST['car_pn_v_koticku'] ) ) ? '1' : '0' );
	}
);

// Ob trajnem brisanju zgodbe izbriši tudi njene zasebne posnetke.
add_action(
	'before_delete_post',
	function ( int $id ) {
		if ( CAR_PN_CPT !== get_post_type( $id ) ) {
			return;
		}
		foreach ( get_children( array( 'post_parent' => $id, 'post_type' => 'attachment', 'fields' => 'ids' ) ) as $a ) {
			if ( car_pn_je_posnetek( (int) $a ) ) {
				wp_delete_attachment( (int) $a, true );
			}
		}
	}
);

// Število zgodb, ki čakajo na pregled, ob meniju.
add_action(
	'admin_menu',
	function () {
		global $menu;
		$st = (int) ( wp_count_posts( CAR_PN_CPT )->pending ?? 0 );
		if ( ! $st || ! is_array( $menu ) ) {
			return;
		}
		foreach ( $menu as $i => $m ) {
			if ( isset( $m[2] ) && 'edit.php?post_type=' . CAR_PN_CPT === $m[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $st . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
	},
	99
);

/* ==========================================================
   Zasebnost: izvoz in izbris osebnih podatkov (Orodja › Zasebnost)
   ========================================================== */
/**
 * Zgodbe z danim e-naslovom.
 *
 * @return int[]
 */
function car_pn_zgodbe_po_eposti( string $eposta ): array {
	return get_posts(
		array(
			'post_type'      => CAR_PN_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_key'       => '_car_zgodba_eposta', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $eposta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( array $e ): array {
		$e['car-zgodbe'] = array(
			'exporter_friendly_name' => __( 'Zgodbe (Povejte nam)', 'car-modrosti' ),
			'callback'               => function ( string $eposta ): array {
				$podatki = array();
				foreach ( car_pn_zgodbe_po_eposti( $eposta ) as $id ) {
					$podatki[] = array(
						'group_id'    => 'car-zgodbe',
						'group_label' => __( 'Zgodbe (Povejte nam)', 'car-modrosti' ),
						'item_id'     => 'car-zgodba-' . $id,
						'data'        => array(
							array( 'name' => __( 'Naslov', 'car-modrosti' ), 'value' => get_the_title( $id ) ),
							array( 'name' => __( 'Ime', 'car-modrosti' ), 'value' => (string) get_post_meta( $id, '_car_zgodba_ime', true ) ),
							array( 'name' => __( 'Vrsta', 'car-modrosti' ), 'value' => (string) get_post_meta( $id, '_car_zgodba_vrsta', true ) ),
							array( 'name' => __( 'Zapis', 'car-modrosti' ), 'value' => (string) get_post_field( 'post_content', $id ) ),
							array( 'name' => __( 'Prejeto', 'car-modrosti' ), 'value' => (string) get_the_date( 'c', $id ) ),
						),
					);
				}
				return array( 'data' => $podatki, 'done' => true );
			},
		);
		return $e;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( array $e ): array {
		$e['car-zgodbe'] = array(
			'eraser_friendly_name' => __( 'Zgodbe (Povejte nam)', 'car-modrosti' ),
			'callback'             => function ( string $eposta ): array {
				$ids = car_pn_zgodbe_po_eposti( $eposta );
				foreach ( $ids as $id ) {
					wp_delete_post( $id, true ); // posnetke izbriše before_delete_post.
				}
				return array(
					'items_removed'  => count( $ids ) > 0,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $e;
	}
);

<?php
/**
 * Vaše misli – »Vprašanje meseca«.
 *
 * Podatki:
 * - CPT car_vprasanje: naslov = vprašanje, meta car_mesec = mesec (YYYY-MM).
 * - Odgovori so komentarji tipa car_misel na objavi vprašanja; vedno se shranijo
 *   kot neodobreni (comment_approved = 0) in so vidni šele po odobritvi.
 *   Meta komentarja: car_vm_starost (neobvezno), car_srcki (»tudi meni«).
 * - Primeri: meta car_primer = 1 (vprašanja in odgovori).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

const CAR_VM_TIP        = 'car_misel';
const CAR_VM_DOLZINA    = 280;
const CAR_VM_IME_DOLZ   = 40;
const CAR_VM_LIMIT      = 3;   // največ oddaj …
const CAR_VM_LIMIT_CAS  = 900; // … v 15 minutah z istega naslova.
const CAR_VM_MIN_CAS    = 3;   // obrazec, oddan hitreje od 3 s, je robot.
const CAR_VM_PRIKAZ_MAX = 120; // največ prikazanih odgovorov trenutnega vprašanja.

/* ------------------------------------------------------------------
 * Registracija: CPT, meta, blok.
 * ------------------------------------------------------------------ */
add_action(
	'init',
	function () {
		register_post_type(
			'car_vprasanje',
			array(
				'labels'              => array(
					'name'               => __( 'Vprašanja meseca', 'car-modrosti' ),
					'singular_name'      => __( 'Vprašanje meseca', 'car-modrosti' ),
					'menu_name'          => __( 'Vaše misli', 'car-modrosti' ),
					'add_new'            => __( 'Dodaj vprašanje', 'car-modrosti' ),
					'add_new_item'       => __( 'Dodaj vprašanje meseca', 'car-modrosti' ),
					'edit_item'          => __( 'Uredi vprašanje meseca', 'car-modrosti' ),
					'new_item'           => __( 'Novo vprašanje', 'car-modrosti' ),
					'all_items'          => __( 'Vsa vprašanja', 'car-modrosti' ),
					'search_items'       => __( 'Išči vprašanja', 'car-modrosti' ),
					'not_found'          => __( 'Ni vprašanj.', 'car-modrosti' ),
					'not_found_in_trash' => __( 'V košu ni vprašanj.', 'car-modrosti' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-format-chat',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'comments' ),
				'rewrite'             => false,
				'query_var'           => false,
			)
		);

		register_post_meta(
			'car_vprasanje',
			'car_mesec',
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => 'car_vm_mesec_ocisti',
				'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
			)
		);

		register_block_type( dirname( __DIR__, 2 ) . '/blocks/vase-misli' );
	}
);

/**
 * Vrne veljaven mesec YYYY-MM ali prazen niz.
 */
function car_vm_mesec_ocisti( $v ): string {
	$v = is_string( $v ) ? trim( $v ) : '';
	return preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $v ) ? $v : '';
}

/* ------------------------------------------------------------------
 * Pomožne funkcije.
 * ------------------------------------------------------------------ */

/**
 * Trenutni mesec (časovni pas spletnega mesta).
 */
function car_vm_ta_mesec(): string {
	return current_time( 'Y-m' );
}

/**
 * Trenutno vprašanje: mesec = ta mesec, sicer zadnje do tega meseca, sicer zadnje sploh.
 */
function car_vm_trenutno(): ?WP_Post {
	static $vpr = false;
	if ( false !== $vpr ) {
		return $vpr;
	}
	$osnova = array(
		'post_type'        => 'car_vprasanje',
		'post_status'      => 'publish',
		'posts_per_page'   => 1,
		'meta_key'         => 'car_mesec', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'          => array(
			'meta_value' => 'DESC',
			'date'       => 'DESC',
		),
		'no_found_rows'    => true,
		'suppress_filters' => false,
	);
	$q      = get_posts(
		$osnova + array(
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => 'car_mesec',
					'value'   => car_vm_ta_mesec(),
					'compare' => '<=',
				),
			),
		)
	);
	if ( ! $q ) {
		$q = get_posts( $osnova );
	}
	$vpr = $q ? $q[0] : null;
	return $vpr;
}

/**
 * Pretekla vprašanja (starejša od trenutnega).
 *
 * @return WP_Post[]
 */
function car_vm_pretekla( int $koliko = 12 ): array {
	$tren = car_vm_trenutno();
	if ( ! $tren ) {
		return array();
	}
	$mesec = (string) get_post_meta( $tren->ID, 'car_mesec', true );
	return get_posts(
		array(
			'post_type'      => 'car_vprasanje',
			'post_status'    => 'publish',
			'posts_per_page' => $koliko,
			'post__not_in'   => array( $tren->ID ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
			'meta_key'       => 'car_mesec', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array(
				'meta_value' => 'DESC',
				'date'       => 'DESC',
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => 'car_mesec',
					'value'   => $mesec,
					'compare' => '<=',
				),
			),
			'no_found_rows'  => true,
		)
	);
}

/**
 * Odobreni odgovori na vprašanje.
 *
 * @param string $red 'srcki' (najljubši) ali 'novi' (najnovejši).
 * @return WP_Comment[]
 */
function car_vm_odgovori( int $post_id, string $red = 'srcki', int $koliko = CAR_VM_PRIKAZ_MAX ): array {
	$args = array(
		'post_id' => $post_id,
		'type'    => CAR_VM_TIP,
		'status'  => 'approve',
		'number'  => $koliko,
	);
	if ( 'srcki' === $red ) {
		$args['meta_key'] = 'car_srcki'; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['orderby']  = array(
			'meta_value_num' => 'DESC',
			'comment_date'   => 'DESC',
		);
	} else {
		$args['orderby'] = 'comment_date';
		$args['order']   = 'DESC';
	}
	return get_comments( $args );
}

/**
 * Slovenska množina: 1 leto, 2 leti, 3 leta, 5 let.
 */
function car_vm_let( int $n ): string {
	$m = $n % 100;
	if ( 1 === $m ) {
		/* translators: %d: starost */
		return sprintf( __( '%d leto', 'car-modrosti' ), $n );
	}
	if ( 2 === $m ) {
		/* translators: %d: starost */
		return sprintf( __( '%d leti', 'car-modrosti' ), $n );
	}
	if ( 3 === $m || 4 === $m ) {
		/* translators: %d: starost */
		return sprintf( __( '%d leta', 'car-modrosti' ), $n );
	}
	/* translators: %d: starost */
	return sprintf( __( '%d let', 'car-modrosti' ), $n );
}

/**
 * Podpis odgovora: »Ime, 7 let«.
 */
function car_vm_podpis( WP_Comment $c ): string {
	$ime     = $c->comment_author;
	$starost = (int) get_comment_meta( $c->comment_ID, 'car_vm_starost', true );
	return $starost > 0 ? $ime . ', ' . car_vm_let( $starost ) : $ime;
}

/**
 * Ime meseca: 'rod' = »decembra«, 'im' = »december«.
 */
function car_vm_ime_meseca( string $mesec, string $sklon = 'im' ): string {
	$im  = array( 'januar', 'februar', 'marec', 'april', 'maj', 'junij', 'julij', 'avgust', 'september', 'oktober', 'november', 'december' );
	$rod = array( 'januarja', 'februarja', 'marca', 'aprila', 'maja', 'junija', 'julija', 'avgusta', 'septembra', 'oktobra', 'novembra', 'decembra' );
	$m   = (int) substr( $mesec, 5, 2 );
	if ( $m < 1 || $m > 12 ) {
		return '';
	}
	return 'rod' === $sklon ? $rod[ $m - 1 ] : $im[ $m - 1 ];
}

/**
 * Zgoščen IP obiskovalca (za omejitve; samega IP-ja ne hranimo).
 */
function car_vm_ip_kljuc(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) : false; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	return substr( wp_hash( 'car_vm|' . ( $ip ? $ip : 'neznan' ) ), 0, 20 );
}

/**
 * Podpisan časovni žig obrazca (past za robote, ki oddajo takoj).
 */
function car_vm_cas_zig(): string {
	$t = (string) time();
	return $t . '.' . substr( wp_hash( 'car_vm_cas|' . $t ), 0, 12 );
}

/* ------------------------------------------------------------------
 * Oddaja odgovora (admin-post.php, deluje tudi brez JavaScripta).
 * ------------------------------------------------------------------ */
add_action( 'admin_post_nopriv_car_vm_oddaj', 'car_vm_oddaj' );
add_action( 'admin_post_car_vm_oddaj', 'car_vm_oddaj' );

/**
 * Obdela obrazec in preusmeri nazaj na stran s sporočilom.
 */
function car_vm_oddaj(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce se preveri spodaj.
	$stran_id = isset( $_POST['stran'] ) ? absint( $_POST['stran'] ) : 0;
	$nazaj    = ( $stran_id && 'page' === get_post_type( $stran_id ) ) ? get_permalink( $stran_id ) : home_url( '/' );

	$konec = static function ( string $stanje ) use ( $nazaj ): void {
		wp_safe_redirect( add_query_arg( 'misel', $stanje, $nazaj ) . '#vm-obrazec' );
		exit;
	};

	if ( ! isset( $_POST['car_vm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['car_vm_nonce'] ) ), 'car_vm_oddaj' ) ) {
		$konec( 'poteklo' );
	}

	// Past: skrito polje mora ostati prazno. Robotu pokažemo »uspeh«, ničesar ne shranimo.
	if ( ! empty( $_POST['spletna_stran'] ) ) {
		$konec( 'hvala' );
	}

	// Past: prehitra oddaja ali ponarejen žig.
	$zig = isset( $_POST['cas'] ) ? sanitize_text_field( wp_unslash( $_POST['cas'] ) ) : '';
	$del = explode( '.', $zig );
	if ( 2 !== count( $del ) || ! hash_equals( substr( wp_hash( 'car_vm_cas|' . $del[0] ), 0, 12 ), $del[1] ) ) {
		$konec( 'poteklo' );
	}
	if ( time() - (int) $del[0] < CAR_VM_MIN_CAS ) {
		$konec( 'hvala' );
	}

	$vpr  = car_vm_trenutno();
	$v_id = isset( $_POST['vprasanje'] ) ? absint( $_POST['vprasanje'] ) : 0;
	if ( ! $vpr || $vpr->ID !== $v_id || 'open' !== $vpr->comment_status ) {
		$konec( 'zaprto' );
	}

	$misel   = isset( $_POST['misel'] ) ? sanitize_textarea_field( wp_unslash( $_POST['misel'] ) ) : '';
	$misel   = trim( (string) preg_replace( '/\s+/u', ' ', $misel ) );
	$ime     = isset( $_POST['ime'] ) ? sanitize_text_field( wp_unslash( $_POST['ime'] ) ) : '';
	$starost = isset( $_POST['starost'] ) ? absint( $_POST['starost'] ) : 0;
	// phpcs:enable

	if ( '' === $misel || '' === $ime ) {
		$konec( 'prazno' );
	}
	if ( mb_strlen( $misel ) > CAR_VM_DOLZINA || mb_strlen( $ime ) > CAR_VM_IME_DOLZ ) {
		$konec( 'predolgo' );
	}
	if ( $starost > 120 ) {
		$starost = 0;
	}

	// Omejitev pogostosti.
	$rl_kljuc = 'car_vm_rl_' . car_vm_ip_kljuc();
	$stevilo  = (int) get_transient( $rl_kljuc );
	if ( $stevilo >= CAR_VM_LIMIT ) {
		$konec( 'omejitev' );
	}
	set_transient( $rl_kljuc, $stevilo + 1, CAR_VM_LIMIT_CAS );

	$spam = wp_check_comment_disallowed_list( $ime, '', '', $misel, '', '' );

	$id = wp_insert_comment(
		array(
			'comment_post_ID'      => $vpr->ID,
			'comment_author'       => $ime,
			'comment_author_email' => '',
			'comment_author_url'   => '',
			'comment_author_IP'    => '',
			'comment_agent'        => '',
			'comment_content'      => $misel,
			'comment_type'         => CAR_VM_TIP,
			'comment_approved'     => $spam ? 'spam' : 0,
			'user_id'              => 0,
			'comment_meta'         => array(
				'car_vm_starost' => $starost,
				'car_srcki'      => 0,
			),
		)
	);

	if ( ! $id ) {
		$konec( 'napaka' );
	}
	if ( ! $spam ) {
		wp_new_comment_notify_moderator( $id );
	}
	$konec( 'hvala' );
}

/**
 * Sporočila po oddaji.
 *
 * @return array{0:string,1:bool}|null [besedilo, uspeh]
 */
function car_vm_sporocilo( string $stanje ): ?array {
	$s = array(
		'hvala'    => array( __( 'Hvala! Vaša misel čaka na odobritev.', 'car-modrosti' ), true ),
		'prazno'   => array( __( 'Prosimo, napišite misel in ime ali vzdevek.', 'car-modrosti' ), false ),
		/* translators: %d: največje število znakov */
		'predolgo' => array( sprintf( __( 'Misel je predolga – največ %d znakov.', 'car-modrosti' ), CAR_VM_DOLZINA ), false ),
		'omejitev' => array( __( 'Poslali ste že več misli. Poskusite znova čez nekaj minut.', 'car-modrosti' ), false ),
		'poteklo'  => array( __( 'Obrazec je potekel. Osvežite stran in poskusite znova.', 'car-modrosti' ), false ),
		'zaprto'   => array( __( 'Odgovarjanje na to vprašanje je zaključeno.', 'car-modrosti' ), false ),
		'napaka'   => array( __( 'Misli ni bilo mogoče shraniti. Poskusite znova.', 'car-modrosti' ), false ),
	);
	return $s[ $stanje ] ?? null;
}

/* ------------------------------------------------------------------
 * »Tudi meni« (srčki) – admin-ajax.
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_car_vm_srcek', 'car_vm_srcek' );
add_action( 'wp_ajax_nopriv_car_vm_srcek', 'car_vm_srcek' );

/**
 * Doda srček odobrenemu odgovoru (en na obiskovalca na odgovor).
 */
function car_vm_srcek(): void {
	if ( ! check_ajax_referer( 'car_vm_srcek', 'nonce', false ) ) {
		wp_send_json_error( array( 'koda' => 'nonce' ), 403 );
	}
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$c  = $id ? get_comment( $id ) : null;
	if ( ! $c || CAR_VM_TIP !== $c->comment_type || '1' !== (string) $c->comment_approved || 'car_vprasanje' !== get_post_type( (int) $c->comment_post_ID ) ) {
		wp_send_json_error( array( 'koda' => 'ni' ), 404 );
	}

	$ip     = car_vm_ip_kljuc();
	$par    = 'car_vm_h_' . substr( md5( $ip . '|' . $id ), 0, 20 );
	$srcki  = (int) get_comment_meta( $id, 'car_srcki', true );
	if ( get_transient( $par ) ) {
		wp_send_json_success( array( 'srcki' => $srcki ) );
	}
	$skupaj = 'car_vm_hr_' . $ip;
	$n      = (int) get_transient( $skupaj );
	if ( $n >= 60 ) {
		wp_send_json_error( array( 'koda' => 'omejitev' ), 429 );
	}
	set_transient( $skupaj, $n + 1, HOUR_IN_SECONDS );
	set_transient( $par, 1, 30 * DAY_IN_SECONDS );

	++$srcki;
	update_comment_meta( $id, 'car_srcki', $srcki );
	wp_send_json_success( array( 'srcki' => $srcki ) );
}

/* ------------------------------------------------------------------
 * Zaščita: odgovori le prek našega obrazca (z moderacijo).
 * ------------------------------------------------------------------ */
add_action(
	'pre_comment_on_post',
	function ( $post_id ) {
		if ( 'car_vprasanje' === get_post_type( (int) $post_id ) ) {
			wp_die( esc_html__( 'Odgovore oddajte prek obrazca na strani.', 'car-modrosti' ), '', array( 'response' => 403 ) );
		}
	}
);
add_filter(
	'rest_pre_insert_comment',
	function ( $prepared ) {
		if ( is_array( $prepared ) && ! empty( $prepared['comment_post_ID'] ) && 'car_vprasanje' === get_post_type( (int) $prepared['comment_post_ID'] ) && ! current_user_can( 'moderate_comments' ) ) {
			return new WP_Error( 'car_vm_zaprto', __( 'Odgovore oddajte prek obrazca na strani.', 'car-modrosti' ), array( 'status' => 403 ) );
		}
		return $prepared;
	}
);

/* ------------------------------------------------------------------
 * Skrbništvo.
 * ------------------------------------------------------------------ */
add_action(
	'add_meta_boxes_car_vprasanje',
	function () {
		add_meta_box( 'car_vm_mesec', __( 'Mesec vprašanja', 'car-modrosti' ), 'car_vm_metabox', 'car_vprasanje', 'side', 'high' );
	}
);

/**
 * Polje za mesec.
 */
function car_vm_metabox( WP_Post $post ): void {
	$mesec = (string) get_post_meta( $post->ID, 'car_mesec', true );
	if ( '' === $mesec ) {
		$mesec = car_vm_ta_mesec();
	}
	wp_nonce_field( 'car_vm_mesec', 'car_vm_mesec_nonce' );
	echo '<p><label for="car-vm-mesec">' . esc_html__( 'Mesec (LLLL-MM)', 'car-modrosti' ) . '</label><br>';
	echo '<input type="month" id="car-vm-mesec" name="car_mesec" value="' . esc_attr( $mesec ) . '" pattern="\d{4}-\d{2}" required style="width:100%"></p>';
	echo '<p class="description">' . esc_html__( 'Na strani se pokaže vprašanje tekočega meseca (sicer zadnje). Odgovori obiskovalcev čakajo v Komentarjih, dokler jih ne odobrite. Odgovarjanje zaprete z »Dovoli komentarje« v polju Razprava.', 'car-modrosti' ) . '</p>';
	if ( $post->ID && 'auto-draft' !== $post->post_status ) {
		printf(
			'<p><a href="%s">%s</a></p>',
			esc_url( admin_url( 'edit-comments.php?p=' . $post->ID ) ),
			esc_html__( 'Pregled odgovorov na to vprašanje', 'car-modrosti' )
		);
	}
}

add_action(
	'save_post_car_vprasanje',
	function ( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['car_vm_mesec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['car_vm_mesec_nonce'] ) ), 'car_vm_mesec' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$mesec = car_vm_mesec_ocisti( isset( $_POST['car_mesec'] ) ? sanitize_text_field( wp_unslash( $_POST['car_mesec'] ) ) : '' );
		if ( '' === $mesec ) {
			$mesec = mysql2date( 'Y-m', $post->post_date );
		}
		update_post_meta( $post_id, 'car_mesec', $mesec );
	},
	10,
	2
);

add_filter(
	'manage_car_vprasanje_posts_columns',
	function ( $cols ) {
		$nove = array();
		foreach ( $cols as $k => $v ) {
			if ( 'comments' === $k ) {
				continue;
			}
			$nove[ $k ] = $v;
			if ( 'title' === $k ) {
				$nove['car_mesec']    = __( 'Mesec', 'car-modrosti' );
				$nove['car_odgovori'] = __( 'Odgovori', 'car-modrosti' );
			}
		}
		return $nove;
	}
);
add_action(
	'manage_car_vprasanje_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'car_mesec' === $col ) {
			$m = (string) get_post_meta( $post_id, 'car_mesec', true );
			echo esc_html( $m ? ucfirst( car_vm_ime_meseca( $m ) ) . ' ' . substr( $m, 0, 4 ) : '—' );
			if ( car_vm_trenutno() && car_vm_trenutno()->ID === (int) $post_id ) {
				echo ' <strong>' . esc_html__( '(na strani)', 'car-modrosti' ) . '</strong>';
			}
		} elseif ( 'car_odgovori' === $col ) {
			$odobreni = (int) get_comments( array( 'post_id' => $post_id, 'type' => CAR_VM_TIP, 'status' => 'approve', 'count' => true ) );
			$cakajo   = (int) get_comments( array( 'post_id' => $post_id, 'type' => CAR_VM_TIP, 'status' => 'hold', 'count' => true ) );
			printf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'edit-comments.php?p=' . (int) $post_id ) ),
				/* translators: 1: odobreni, 2: čakajo */
				esc_html( sprintf( __( '%1$d odobrenih, %2$d čaka', 'car-modrosti' ), $odobreni, $cakajo ) )
			);
		}
	},
	10,
	2
);
add_filter(
	'manage_edit-car_vprasanje_sortable_columns',
	function ( $cols ) {
		$cols['car_mesec'] = 'car_mesec';
		return $cols;
	}
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'car_vprasanje' === $q->get( 'post_type' ) && 'car_mesec' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', 'car_mesec' );
			$q->set( 'orderby', 'meta_value' );
		}
	}
);

// Oznaka »Primer« v seznamu vprašanj.
add_filter(
	'display_post_states',
	function ( $stanja, $post ) {
		if ( 'car_vprasanje' === $post->post_type && get_post_meta( $post->ID, 'car_primer', true ) ) {
			$stanja['car_primer'] = __( 'Primer', 'car-modrosti' );
		}
		return $stanja;
	},
	10,
	2
);

// Starost v seznamu komentarjev (lažja moderacija).
add_filter(
	'comment_text',
	function ( $besedilo, $c = null ) {
		if ( ! is_admin() || ! $c instanceof WP_Comment || CAR_VM_TIP !== $c->comment_type ) {
			return $besedilo;
		}
		$starost = (int) get_comment_meta( $c->comment_ID, 'car_vm_starost', true );
		$dodatek = esc_html__( 'Vprašanje meseca', 'car-modrosti' ) . ( $starost ? ' · ' . esc_html( car_vm_let( $starost ) ) : '' ) . ' · ♥ ' . (int) get_comment_meta( $c->comment_ID, 'car_srcki', true );
		return $besedilo . '<p class="description">' . $dodatek . '</p>';
	},
	10,
	2
);

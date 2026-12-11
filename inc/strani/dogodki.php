<?php
/**
 * Dogodki (»Mesec na jasi«): vrsta vsebine car_dogodek, meta polja, urejevalno
 * okno, bloka (koledar s seznamom in podrobnosti dogodka), JSON-LD in .ics.
 *
 * Podatki: vsak dogodek je objava car_dogodek (naslov, opis v vsebini, izbirna
 * izpostavljena slika) z meta polji _car_dogodek_*. Začetek in konec sta
 * shranjena kot lokalni čas »Y-m-d H:i:s« (časovni pas strani), zato ju lahko
 * razvrščamo in iščemo kot DATETIME.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vrste dogodkov in njihovi znaki v koledarju.
 *
 * @return array<string, array{oznaka:string, znak:string}>
 */
function car_dogodki_vrste(): array {
	return array(
		'delavnica' => array(
			'oznaka' => __( 'Delavnica', 'car-modrosti' ),
			'znak'   => __( 'metulj', 'car-modrosti' ),
		),
		'vecer'     => array(
			'oznaka' => __( 'Večerni dogodek', 'car-modrosti' ),
			'znak'   => __( 'kresnica', 'car-modrosti' ),
		),
		'narava'    => array(
			'oznaka' => __( 'V naravi', 'car-modrosti' ),
			'znak'   => __( 'list', 'car-modrosti' ),
		),
		'pravljica' => array(
			'oznaka' => __( 'Pravljica', 'car-modrosti' ),
			'znak'   => __( 'cvet', 'car-modrosti' ),
		),
	);
}

/**
 * Meta polja dogodka: ključ => tip.
 *
 * @return array<string, string>
 */
function car_dogodki_meta_polja(): array {
	return array(
		'zacetek'        => 'string',
		'konec'          => 'string',
		'kraj'           => 'string',
		'vrsta'          => 'string',
		'starost'        => 'string',
		'cena'           => 'number',
		'brezplacno'     => 'boolean',
		'cena_opomba'    => 'string',
		'prijava_url'    => 'string',
		'prijava_eposta' => 'string',
		'mesta'          => 'string',
		'primer'         => 'boolean',
	);
}

/**
 * Očisti datum in uro (»Y-m-d H:i[:s]« ali »Y-m-dTH:i«) v »Y-m-d H:i:s«; neveljavno → ''.
 *
 * @param mixed $v Vrednost.
 */
function car_dogodki_cisti_cas( $v ): string {
	$v = trim( str_replace( 'T', ' ', (string) $v ) );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(?::\d{2})?$/', $v, $m ) ) {
		return '';
	}
	if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 ) {
		return '';
	}
	return sprintf( '%s-%s-%s %s:%s:00', $m[1], $m[2], $m[3], $m[4], $m[5] );
}

/**
 * Očisti eno meta vrednost glede na ključ.
 *
 * @param string $kljuc Kratki ključ (brez predpone).
 * @param mixed  $v     Vrednost.
 * @return mixed
 */
function car_dogodki_cisti( string $kljuc, $v ) {
	switch ( $kljuc ) {
		case 'zacetek':
		case 'konec':
			return car_dogodki_cisti_cas( $v );
		case 'vrsta':
			$v = sanitize_key( (string) $v );
			return isset( car_dogodki_vrste()[ $v ] ) ? $v : 'delavnica';
		case 'cena':
			$v = str_replace( ',', '.', (string) $v );
			return is_numeric( $v ) ? max( 0, min( 100000, round( (float) $v, 2 ) ) ) : 0;
		case 'brezplacno':
		case 'primer':
			return (bool) $v;
		case 'prijava_url':
			return esc_url_raw( (string) $v, array( 'http', 'https' ) );
		case 'prijava_eposta':
			return (string) sanitize_email( (string) $v );
		default:
			return mb_substr( sanitize_text_field( (string) $v ), 0, 160 );
	}
}

/**
 * Vrsta vsebine, meta polja, bloka in slog.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'car_dogodek',
			array(
				'labels'          => array(
					'name'               => __( 'Dogodki', 'car-modrosti' ),
					'singular_name'      => __( 'Dogodek', 'car-modrosti' ),
					'add_new'            => __( 'Dodaj dogodek', 'car-modrosti' ),
					'add_new_item'       => __( 'Dodaj nov dogodek', 'car-modrosti' ),
					'edit_item'          => __( 'Uredi dogodek', 'car-modrosti' ),
					'new_item'           => __( 'Nov dogodek', 'car-modrosti' ),
					'view_item'          => __( 'Poglej dogodek', 'car-modrosti' ),
					'search_items'       => __( 'Išči dogodke', 'car-modrosti' ),
					'not_found'          => __( 'Ni dogodkov.', 'car-modrosti' ),
					'not_found_in_trash' => __( 'V košu ni dogodkov.', 'car-modrosti' ),
					'all_items'          => __( 'Vsi dogodki', 'car-modrosti' ),
					'menu_name'          => __( 'Dogodki', 'car-modrosti' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'has_archive'     => false,
				'rewrite'         => array(
					'slug'       => 'dogodek',
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 21,
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);

		foreach ( car_dogodki_meta_polja() as $kljuc => $tip ) {
			register_post_meta(
				'car_dogodek',
				'_car_dogodek_' . $kljuc,
				array(
					'type'              => $tip,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( $v ) => car_dogodki_cisti( $kljuc, $v ),
					'auth_callback'     => static fn( $dovoljeno, $meta, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}

		$v = wp_get_theme()->get( 'Version' ) . '.' . (int) @filemtime( get_theme_file_path( 'blocks/dogodki/style.css' ) );
		wp_register_style( 'car-modrosti-dogodki', get_theme_file_uri( 'blocks/dogodki/style.css' ), array(), $v );
		register_block_type( get_theme_file_path( 'blocks/dogodki' ) );
		register_block_type( get_theme_file_path( 'blocks/dogodek' ) );
	}
);

/* ==========================================================
   Branje podatkov
   ========================================================== */

/**
 * Normalizirani podatki dogodka.
 *
 * @return array<string, mixed>|null
 */
function car_dogodki_podatki( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post || 'car_dogodek' !== $post->post_type ) {
		return null;
	}
	$m   = static fn( string $k ) => get_post_meta( $post->ID, '_car_dogodek_' . $k, true );
	$tz  = wp_timezone();
	$zac = car_dogodki_cisti_cas( $m( 'zacetek' ) );
	$kon = car_dogodki_cisti_cas( $m( 'konec' ) );
	if ( '' === $zac ) {
		return null;
	}
	$zacetek = new DateTimeImmutable( $zac, $tz );
	$konec   = '' !== $kon ? new DateTimeImmutable( $kon, $tz ) : null;
	if ( $konec && $konec < $zacetek ) {
		$konec = null;
	}
	$vrsta = car_dogodki_cisti( 'vrsta', $m( 'vrsta' ) );
	$cena  = (float) $m( 'cena' );
	return array(
		'id'             => $post->ID,
		'naslov'         => get_the_title( $post ),
		'url'            => get_permalink( $post ),
		'zacetek'        => $zacetek,
		'konec'          => $konec,
		'kraj'           => (string) $m( 'kraj' ),
		'vrsta'          => $vrsta,
		'starost'        => (string) $m( 'starost' ),
		'cena'           => $cena,
		'brezplacno'     => (bool) $m( 'brezplacno' ) || $cena <= 0,
		'cena_opomba'    => (string) $m( 'cena_opomba' ),
		'prijava_url'    => (string) $m( 'prijava_url' ),
		'prijava_eposta' => (string) $m( 'prijava_eposta' ),
		'mesta'          => (string) $m( 'mesta' ),
		'primer'         => (bool) $m( 'primer' ),
		'mimo'           => ( $konec ?: $zacetek ) < new DateTimeImmutable( 'now', $tz ),
	);
}

/**
 * Poizvedba dogodkov po začetku.
 *
 * @param string $od      Najzgodnejši začetek (Y-m-d H:i:s) ali ''.
 * @param string $do      Najkasnejši začetek (izključno) ali ''.
 * @param string $vrstni  ASC ali DESC.
 * @param int    $najvec  Največ zadetkov.
 * @return array<int, array<string, mixed>>
 */
function car_dogodki_poisci( string $od, string $do, string $vrstni = 'ASC', int $najvec = 20 ): array {
	$pogoji = array( 'relation' => 'AND' );
	if ( '' !== $od ) {
		$pogoji[] = array(
			'key'     => '_car_dogodek_zacetek',
			'value'   => $od,
			'compare' => '>=',
			'type'    => 'DATETIME',
		);
	}
	if ( '' !== $do ) {
		$pogoji[] = array(
			'key'     => '_car_dogodek_zacetek',
			'value'   => $do,
			'compare' => '<',
			'type'    => 'DATETIME',
		);
	}
	if ( 1 === count( $pogoji ) ) {
		$pogoji[] = array(
			'key'     => '_car_dogodek_zacetek',
			'compare' => 'EXISTS',
		);
	}
	$q = new WP_Query(
		array(
			'post_type'              => 'car_dogodek',
			'post_status'            => 'publish',
			'posts_per_page'         => $najvec,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'meta_key'               => '_car_dogodek_zacetek', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'                => 'meta_value',
			'order'                  => 'DESC' === $vrstni ? 'DESC' : 'ASC',
			'meta_query'             => $pogoji, // phpcs:ignore WordPress.DB.SlowDBQuery
			'update_post_term_cache' => false,
		)
	);
	return array_values( array_filter( array_map( 'car_dogodki_podatki', $q->posts ) ) );
}

/* ==========================================================
   Oblikovanje (slovenski datumi)
   ========================================================== */

/**
 * Ime meseca (1–12). $kratko: »dec«.
 */
function car_dogodki_mesec_ime( int $n, bool $kratko = false ): string {
	$dolga  = array( '', 'januar', 'februar', 'marec', 'april', 'maj', 'junij', 'julij', 'avgust', 'september', 'oktober', 'november', 'december' );
	$kratka = array( '', 'jan', 'feb', 'mar', 'apr', 'maj', 'jun', 'jul', 'avg', 'sep', 'okt', 'nov', 'dec' );
	return $kratko ? $kratka[ $n ] : $dolga[ $n ];
}

/**
 * »nedelja, 13. decembra«.
 */
function car_dogodki_dan_naslov( DateTimeInterface $d ): string {
	$rodilnik = array( '', 'januarja', 'februarja', 'marca', 'aprila', 'maja', 'junija', 'julija', 'avgusta', 'septembra', 'oktobra', 'novembra', 'decembra' );
	return car_dogodki_dan_ime( (int) $d->format( 'N' ) ) . ', ' . $d->format( 'j' ) . '. ' . $rodilnik[ (int) $d->format( 'n' ) ];
}

/**
 * Ime dneva v tednu (ISO 1 = ponedeljek). $kratko: »sob«.
 */
function car_dogodki_dan_ime( int $n, bool $kratko = false ): string {
	$dolga  = array( '', 'ponedeljek', 'torek', 'sreda', 'četrtek', 'petek', 'sobota', 'nedelja' );
	$kratka = array( '', 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned' );
	return $kratko ? $kratka[ $n ] : $dolga[ $n ];
}

/**
 * »December 2026«.
 */
function car_dogodki_mesec_naslov( DateTimeInterface $d ): string {
	return ucfirst( car_dogodki_mesec_ime( (int) $d->format( 'n' ) ) ) . ' ' . $d->format( 'Y' );
}

/**
 * Ura »10.00«.
 */
function car_dogodki_ura( DateTimeInterface $d ): string {
	return $d->format( 'G.i' );
}

/**
 * »sob 19. dec«.
 */
function car_dogodki_kratki_datum( DateTimeInterface $d ): string {
	return car_dogodki_dan_ime( (int) $d->format( 'N' ), true ) . ' ' . $d->format( 'j' ) . '. ' . car_dogodki_mesec_ime( (int) $d->format( 'n' ), true );
}

/**
 * »sobota, 19. decembra 2026«.
 */
function car_dogodki_dolgi_datum( DateTimeInterface $d ): string {
	return car_dogodki_dan_naslov( $d ) . ' ' . $d->format( 'Y' );
}

/**
 * Cena: »12 €«, »7,50 €« ali »brezplačno«.
 *
 * @param array<string, mixed> $e Dogodek.
 */
function car_dogodki_cena( array $e ): string {
	if ( $e['brezplacno'] ) {
		return __( 'brezplačno', 'car-modrosti' );
	}
	$c = (float) $e['cena'];
	return number_format( $c, floor( $c ) === $c ? 0 : 2, ',', '.' ) . ' €';
}

/**
 * Kratka vrstica: »10.00 · 5–10 let · 12 €«.
 *
 * @param array<string, mixed> $e Dogodek.
 */
function car_dogodki_meta_vrstica( array $e ): string {
	$deli = array( car_dogodki_ura( $e['zacetek'] ) );
	if ( '' !== $e['starost'] ) {
		$deli[] = $e['starost'];
	}
	$deli[] = car_dogodki_cena( $e );
	return implode( ' · ', $deli );
}

/**
 * Okrasni znak vrste (dekorativen; pomen vedno nosi tudi besedilo).
 */
function car_dogodki_znak( string $vrsta, string $razred = '' ): string {
	return '<span class="dg-znak dg-znak--' . esc_attr( $vrsta ) . ( $razred ? ' ' . esc_attr( $razred ) : '' ) . '" aria-hidden="true"></span>';
}

/**
 * Puščica za okrogle lesene gumbe.
 */
function car_dogodki_puscica( string $smer ): string {
	$d = 'l' === $smer ? 'M14.5 5.5 8 12l6.5 6.5' : 'M9.5 5.5 16 12l-6.5 6.5';
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
}

/**
 * Ena vrstica / kartica dogodka v seznamu.
 *
 * @param array<string, mixed> $e Dogodek.
 */
function car_dogodki_kartica( array $e ): string {
	$vrste = car_dogodki_vrste();
	$z     = $e['zacetek'];
	return '<li><a class="dg-vrstica" href="' . esc_url( $e['url'] ) . '">'
		. car_dogodki_znak( $e['vrsta'] )
		. '<span class="dg-datum"><b>' . esc_html( $z->format( 'j' ) ) . '.</b><small>' . esc_html( car_dogodki_dan_ime( (int) $z->format( 'N' ), true ) ) . '</small>'
		. '<span class="dg-sr">' . esc_html( car_dogodki_dolgi_datum( $z ) ) . '</span></span>'
		. '<span class="dg-vsebina">'
		. '<span class="dg-oznaka">' . car_dogodki_znak( $e['vrsta'] ) . esc_html( $vrste[ $e['vrsta'] ]['oznaka'] ) . '</span>'
		. '<span class="dg-naslov">' . esc_html( $e['naslov'] ) . '</span>'
		. '<span class="dg-meta">' . esc_html( car_dogodki_meta_vrstica( $e ) ) . '</span>'
		. '</span>'
		. '<span class="dg-puscica" aria-hidden="true">›</span>'
		. '</a></li>';
}

/**
 * Seznam, razdeljen po mesecih (podnaslov »December 2026« nad vsako skupino).
 *
 * @param array<int, array<string, mixed>> $dogodki Dogodki.
 * @param string                           $razred  Dodaten razred seznama.
 */
function car_dogodki_seznam_po_mesecih( array $dogodki, string $razred = '' ): string {
	$skupine = array();
	foreach ( $dogodki as $e ) {
		$skupine[ $e['zacetek']->format( 'Y-m' ) ][] = $e;
	}
	$html = '';
	foreach ( $skupine as $skupina ) {
		$html .= '<h3 class="dg-skupina">' . esc_html( car_dogodki_mesec_naslov( $skupina[0]['zacetek'] ) ) . '</h3>'
			. '<ul class="dg-seznam' . ( $razred ? ' ' . esc_attr( $razred ) : '' ) . '" role="list">'
			. implode( '', array_map( 'car_dogodki_kartica', $skupina ) )
			. '</ul>';
	}
	return $html;
}

/* ==========================================================
   Urejanje v skrbništvu
   ========================================================== */

add_action(
	'add_meta_boxes_car_dogodek',
	function () {
		add_meta_box( 'car-dogodek-podatki', __( 'Podatki o dogodku', 'car-modrosti' ), 'car_dogodki_meta_okno', 'car_dogodek', 'normal', 'high' );
	}
);

/**
 * Urejevalno okno s polji dogodka.
 *
 * @param WP_Post $post Dogodek.
 */
function car_dogodki_meta_okno( WP_Post $post ): void {
	wp_nonce_field( 'car_dogodek_shrani', 'car_dogodek_nonce' );
	$m     = static fn( string $k ) => get_post_meta( $post->ID, '_car_dogodek_' . $k, true );
	$dt    = static fn( string $k ) => str_replace( ' ', 'T', substr( car_dogodki_cisti_cas( $m( $k ) ), 0, 16 ) );
	$cena  = $m( 'cena' );
	$vrsta = $m( 'vrsta' ) ? $m( 'vrsta' ) : 'delavnica';
	?>
	<style>
		.car-dg-polja { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px 22px; margin-top: 8px; }
		.car-dg-polja p { margin: 0; }
		.car-dg-polja label { display: block; margin-bottom: 4px; font-weight: 600; }
		.car-dg-polja input[type=text], .car-dg-polja input[type=url], .car-dg-polja input[type=email], .car-dg-polja input[type=number], .car-dg-polja input[type=datetime-local], .car-dg-polja select { width: 100%; min-height: 36px; }
		.car-dg-polja .description { margin-top: 4px; }
		.car-dg-polja .car-dg-cela { grid-column: 1 / -1; }
		.car-dg-polja .car-dg-kljukica label { display: inline; font-weight: 400; }
	</style>
	<div class="car-dg-polja">
		<p>
			<label for="car-dg-zacetek"><?php esc_html_e( 'Začetek (datum in ura)', 'car-modrosti' ); ?> *</label>
			<input type="datetime-local" id="car-dg-zacetek" name="car_dg[zacetek]" value="<?php echo esc_attr( $dt( 'zacetek' ) ); ?>" required>
		</p>
		<p>
			<label for="car-dg-konec"><?php esc_html_e( 'Konec (neobvezno)', 'car-modrosti' ); ?></label>
			<input type="datetime-local" id="car-dg-konec" name="car_dg[konec]" value="<?php echo esc_attr( $dt( 'konec' ) ); ?>">
		</p>
		<p>
			<label for="car-dg-vrsta"><?php esc_html_e( 'Vrsta (znak v koledarju)', 'car-modrosti' ); ?></label>
			<select id="car-dg-vrsta" name="car_dg[vrsta]">
				<?php foreach ( car_dogodki_vrste() as $kljuc => $v ) : ?>
					<option value="<?php echo esc_attr( $kljuc ); ?>" <?php selected( $vrsta, $kljuc ); ?>><?php echo esc_html( $v['oznaka'] . ' – ' . $v['znak'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="car-dg-kraj"><?php esc_html_e( 'Kraj', 'car-modrosti' ); ?></label>
			<input type="text" id="car-dg-kraj" name="car_dg[kraj]" value="<?php echo esc_attr( $m( 'kraj' ) ); ?>" maxlength="160">
		</p>
		<p>
			<label for="car-dg-starost"><?php esc_html_e( 'Starost', 'car-modrosti' ); ?></label>
			<input type="text" id="car-dg-starost" name="car_dg[starost]" value="<?php echo esc_attr( $m( 'starost' ) ); ?>" placeholder="<?php esc_attr_e( 'npr. 5–10 let ali za vse', 'car-modrosti' ); ?>" maxlength="60">
		</p>
		<p>
			<label for="car-dg-mesta"><?php esc_html_e( 'Prosta mesta (neobvezno)', 'car-modrosti' ); ?></label>
			<input type="text" id="car-dg-mesta" name="car_dg[mesta]" value="<?php echo esc_attr( $m( 'mesta' ) ); ?>" placeholder="<?php esc_attr_e( 'npr. 4 od 12', 'car-modrosti' ); ?>" maxlength="60">
		</p>
		<p>
			<label for="car-dg-cena"><?php esc_html_e( 'Cena v evrih', 'car-modrosti' ); ?></label>
			<input type="number" id="car-dg-cena" name="car_dg[cena]" value="<?php echo esc_attr( '' === $cena ? '' : (string) (float) $cena ); ?>" min="0" step="0.01" inputmode="decimal">
		</p>
		<p class="car-dg-kljukica">
			<span style="display:block;margin-bottom:4px;font-weight:600"><?php esc_html_e( 'Brezplačno', 'car-modrosti' ); ?></span>
			<input type="checkbox" id="car-dg-brezplacno" name="car_dg[brezplacno]" value="1" <?php checked( (bool) $m( 'brezplacno' ) ); ?>>
			<label for="car-dg-brezplacno"><?php esc_html_e( 'Dogodek je brezplačen', 'car-modrosti' ); ?></label>
		</p>
		<p>
			<label for="car-dg-cena-opomba"><?php esc_html_e( 'Opomba k ceni (neobvezno)', 'car-modrosti' ); ?></label>
			<input type="text" id="car-dg-cena-opomba" name="car_dg[cena_opomba]" value="<?php echo esc_attr( $m( 'cena_opomba' ) ); ?>" placeholder="<?php esc_attr_e( 'npr. material vključen', 'car-modrosti' ); ?>" maxlength="120">
		</p>
		<p>
			<label for="car-dg-prijava-url"><?php esc_html_e( 'Prijava – povezava (neobvezno)', 'car-modrosti' ); ?></label>
			<input type="url" id="car-dg-prijava-url" name="car_dg[prijava_url]" value="<?php echo esc_attr( $m( 'prijava_url' ) ); ?>" placeholder="https://">
		</p>
		<p>
			<label for="car-dg-prijava-eposta"><?php esc_html_e( 'Prijava – e-pošta (neobvezno)', 'car-modrosti' ); ?></label>
			<input type="email" id="car-dg-prijava-eposta" name="car_dg[prijava_eposta]" value="<?php echo esc_attr( $m( 'prijava_eposta' ) ); ?>">
			<span class="description"><?php esc_html_e( 'Če je vpisana povezava, ima prednost. Brez obeh prijava ni potrebna.', 'car-modrosti' ); ?></span>
		</p>
		<p class="car-dg-kljukica car-dg-cela">
			<input type="checkbox" id="car-dg-primer" name="car_dg[primer]" value="1" <?php checked( (bool) $m( 'primer' ) ); ?>>
			<label for="car-dg-primer"><?php esc_html_e( 'Primer (vzorčni dogodek – pred objavo pravih dogodkov ga izbrišite)', 'car-modrosti' ); ?></label>
		</p>
	</div>
	<p class="description"><?php esc_html_e( 'Opis dogodka napišite v urejevalnik zgoraj. Izpostavljena slika je neobvezna; brez nje se pokaže znak vrste.', 'car-modrosti' ); ?></p>
	<?php
}

add_action(
	'save_post_car_dogodek',
	function ( int $post_id ) {
		if ( ! isset( $_POST['car_dogodek_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['car_dogodek_nonce'] ) ), 'car_dogodek_shrani' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$vnos = isset( $_POST['car_dg'] ) && is_array( $_POST['car_dg'] ) ? wp_unslash( $_POST['car_dg'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- čiščeno spodaj po polju.
		foreach ( car_dogodki_meta_polja() as $kljuc => $tip ) {
			$v = $vnos[ $kljuc ] ?? ( 'boolean' === $tip ? false : '' );
			$v = car_dogodki_cisti( $kljuc, is_scalar( $v ) ? $v : '' );
			if ( '' === $v || false === $v || ( 'cena' === $kljuc && '' === ( $vnos['cena'] ?? '' ) ) ) {
				delete_post_meta( $post_id, '_car_dogodek_' . $kljuc );
			} else {
				update_post_meta( $post_id, '_car_dogodek_' . $kljuc, $v );
			}
		}
	}
);

/* Stolpci v seznamu dogodkov. */
add_filter(
	'manage_car_dogodek_posts_columns',
	function ( array $stolpci ): array {
		$novi = array();
		foreach ( $stolpci as $k => $v ) {
			$novi[ $k ] = $v;
			if ( 'title' === $k ) {
				$novi['dg_zacetek'] = __( 'Začetek', 'car-modrosti' );
				$novi['dg_vrsta']   = __( 'Vrsta', 'car-modrosti' );
				$novi['dg_kraj']    = __( 'Kraj', 'car-modrosti' );
			}
		}
		unset( $novi['date'] );
		return $novi;
	}
);
add_action(
	'manage_car_dogodek_posts_custom_column',
	function ( string $stolpec, int $post_id ) {
		$e = car_dogodki_podatki( $post_id );
		if ( ! $e ) {
			echo 'dg_zacetek' === $stolpec ? '<em>' . esc_html__( 'manjka začetek', 'car-modrosti' ) . '</em>' : '–';
			return;
		}
		if ( 'dg_zacetek' === $stolpec ) {
			echo esc_html( car_dogodki_kratki_datum( $e['zacetek'] ) . ' ' . $e['zacetek']->format( 'Y' ) . ', ' . car_dogodki_ura( $e['zacetek'] ) );
			echo $e['mimo'] ? ' <span style="color:#8a8a8a">(' . esc_html__( 'mimo', 'car-modrosti' ) . ')</span>' : '';
		} elseif ( 'dg_vrsta' === $stolpec ) {
			echo esc_html( car_dogodki_vrste()[ $e['vrsta'] ]['oznaka'] );
			echo $e['primer'] ? ' <span style="color:#b26200">· ' . esc_html__( 'primer', 'car-modrosti' ) . '</span>' : '';
		} elseif ( 'dg_kraj' === $stolpec ) {
			echo esc_html( $e['kraj'] ?: '–' );
		}
	},
	10,
	2
);
add_filter(
	'manage_edit-car_dogodek_sortable_columns',
	function ( array $s ): array {
		$s['dg_zacetek'] = 'dg_zacetek';
		return $s;
	}
);
add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'car_dogodek' !== $q->get( 'post_type' ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( 'dg_zacetek' === $orderby || '' === $orderby ) {
			// Tudi osnutki brez začetka ostanejo na seznamu (NOT EXISTS).
			$q->set(
				'meta_query', // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'relation' => 'OR',
					'dg_z'     => array(
						'key'     => '_car_dogodek_zacetek',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => '_car_dogodek_zacetek',
						'compare' => 'NOT EXISTS',
					),
				)
			);
			$q->set( 'orderby', 'dg_z' );
			if ( '' === $orderby ) {
				$q->set( 'order', 'DESC' );
			}
		}
	}
);

/* ==========================================================
   Posamezen dogodek: JSON-LD in .ics
   ========================================================== */

add_action(
	'wp_head',
	function () {
		if ( ! is_singular( 'car_dogodek' ) ) {
			return;
		}
		$e = car_dogodki_podatki( get_queried_object_id() );
		if ( ! $e ) {
			return;
		}
		$opis = has_excerpt( $e['id'] ) ? get_the_excerpt( $e['id'] ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $e['id'] ) ) ), 40, '…' );
		$s    = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'name'                => wp_strip_all_tags( $e['naslov'] ),
			'startDate'           => $e['zacetek']->format( 'c' ),
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'url'                 => $e['url'],
			'description'         => $opis,
			'isAccessibleForFree' => $e['brezplacno'],
			'organizer'           => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
		);
		if ( $e['konec'] ) {
			$s['endDate'] = $e['konec']->format( 'c' );
		}
		if ( '' !== $e['kraj'] ) {
			$s['location'] = array(
				'@type'   => 'Place',
				'name'    => $e['kraj'],
				'address' => $e['kraj'],
			);
		}
		if ( '' !== $e['starost'] ) {
			$s['typicalAgeRange'] = $e['starost'];
		}
		$slika = get_the_post_thumbnail_url( $e['id'], 'large' );
		if ( $slika ) {
			$s['image'] = array( $slika );
		}
		$s['offers'] = array(
			'@type'         => 'Offer',
			'price'         => $e['brezplacno'] ? '0' : (string) $e['cena'],
			'priceCurrency' => 'EUR',
			'url'           => $e['prijava_url'] ? $e['prijava_url'] : $e['url'],
			'availability'  => 'https://schema.org/InStock',
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
	}
);

/**
 * Besedilo za .ics (RFC 5545).
 */
function car_dogodki_ics_besedilo( string $s ): string {
	$s = wp_strip_all_tags( html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ) );
	return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $s );
}

/* »Dodaj v moj koledar«: /dogodek/<slug>/?ical=1 vrne datoteko .ics. */
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['ical'] ) || ! is_singular( 'car_dogodek' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- samo branje.
			return;
		}
		$e = car_dogodki_podatki( get_queried_object_id() );
		if ( ! $e ) {
			return;
		}
		$utc   = new DateTimeZone( 'UTC' );
		$konec = $e['konec'] ?: $e['zacetek']->modify( '+2 hours' );
		$opis  = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $e['id'] ) ) ), 60, '…' );
		$host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$vrst  = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//' . car_dogodki_ics_besedilo( get_bloginfo( 'name' ) ) . '//Dogodki//SL',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:dogodek-' . $e['id'] . '@' . $host,
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . $e['zacetek']->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'DTEND:' . $konec->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'SUMMARY:' . car_dogodki_ics_besedilo( $e['naslov'] ),
			'DESCRIPTION:' . car_dogodki_ics_besedilo( $opis . "\n\n" . $e['url'] ),
			'URL:' . esc_url_raw( $e['url'] ),
		);
		if ( '' !== $e['kraj'] ) {
			$vrst[] = 'LOCATION:' . car_dogodki_ics_besedilo( $e['kraj'] );
		}
		$vrst[] = 'END:VEVENT';
		$vrst[] = 'END:VCALENDAR';
		// Prelom predolgih vrstic (75 zlogov).
		$vrst = array_map(
			static function ( string $v ): string {
				$izhod = '';
				while ( strlen( $v ) > 74 ) {
					$kos    = mb_strcut( $v, 0, 74, 'UTF-8' );
					$izhod .= $kos . "\r\n ";
					$v      = substr( $v, strlen( $kos ) );
				}
				return $izhod . $v;
			},
			$vrst
		);
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $e['id'] ) ?: 'dogodek' ) . '.ics"' );
		header( 'X-Robots-Tag: noindex' );
		echo implode( "\r\n", $vrst ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- besedilo očiščeno za format .ics.
		exit;
	}
);

<?php
/**
 * Zgodbe – podatki za knjigo in kažipot.
 *
 * Vse se bere iz WordPressa:
 * - nadrejena kategorija »Zgodbe« (slug `zgodbe`),
 * - njene podkategorije = tablice na kažipotu in vrstice v kazalu,
 * - prispevki v podkategorijah = strani knjige.
 *
 * Posebni podkategoriji (po slugu): `carobne-misli` (misel dneva) in `vase-zgodbe` (zadnja stran s povabilom).
 * Vrstni red podkategorij: polje »Vrstni red« pri kategoriji (term meta `vrstni_red`), sicer vrstni red nastanka.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

const CAR_ZGODBE_SLUG        = 'zgodbe';
const CAR_ZGODBE_MISLI_SLUG  = 'carobne-misli';
const CAR_ZGODBE_VASE_SLUG   = 'vase-zgodbe';
const CAR_ZGODBE_NA_KATEGORIJO = 24; // največ zgodb v knjigi kategorije

/**
 * Nadrejena kategorija Zgodbe ali null.
 */
function car_zgodbe_nadrejena(): ?WP_Term {
	$t = get_term_by( 'slug', apply_filters( 'car_zgodbe_slug', CAR_ZGODBE_SLUG ), 'category' );
	return $t instanceof WP_Term ? $t : null;
}

/**
 * Podkategorije Zgodb v vrstnem redu.
 *
 * @return WP_Term[]
 */
function car_zgodbe_kategorije(): array {
	$starsh = car_zgodbe_nadrejena();
	if ( ! $starsh ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'parent'     => $starsh->term_id,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort(
		$terms,
		static function ( WP_Term $a, WP_Term $b ): int {
			$ka = get_term_meta( $a->term_id, 'vrstni_red', true );
			$kb = get_term_meta( $b->term_id, 'vrstni_red', true );
			$ka = '' === $ka ? 1000 + $a->term_id : (int) $ka;
			$kb = '' === $kb ? 1000 + $b->term_id : (int) $kb;
			return $ka <=> $kb;
		}
	);
	return $terms;
}

/**
 * Kratko besedilo zgodbe za stran knjige: do dva odstavka, skupaj največ $besed besed.
 *
 * @return string[] odstavki (navadno besedilo)
 */
function car_zgodbe_odlomek( WP_Post $post, int $besed = 58 ): array {
	if ( has_excerpt( $post ) ) {
		return array( wp_trim_words( $post->post_excerpt, $besed, '…' ) );
	}
	$html      = apply_filters( 'the_content', strip_shortcodes( $post->post_content ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	$odstavki  = array_values( array_filter( array_map( 'trim', array_map( 'wp_strip_all_tags', preg_split( '#</p>#i', $html ) ) ) ) );
	$izhod     = array();
	$ostanek   = $besed;
	foreach ( array_slice( $odstavki, 0, 2 ) as $o ) {
		$st = str_word_count( $o, 0, 'čšžćđČŠŽĆĐ»«' );
		if ( $st > $ostanek ) {
			$izhod[] = wp_trim_words( $o, max( 8, $ostanek ), '…' );
			break;
		}
		$izhod[]  = $o;
		$ostanek -= $st;
	}
	return $izhod ?: array( '' );
}

/**
 * Misel dneva: vsak dan druga objava iz Čarobnih misli.
 */
function car_zgodbe_misel_dneva( WP_Term $kat ): ?WP_Post {
	$ids = get_posts(
		array(
			'cat'            => $kat->term_id,
			'posts_per_page' => 365,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);
	if ( ! $ids ) {
		return null;
	}
	$i = (int) wp_date( 'z' ) % count( $ids );
	return get_post( $ids[ $i ] );
}

/**
 * Zgodbe v kategoriji (najnovejše najprej).
 *
 * @return WP_Post[]
 */
function car_zgodbe_v_kategoriji( WP_Term $k ): array {
	return get_posts(
		array(
			'cat'              => $k->term_id,
			'posts_per_page'   => CAR_ZGODBE_NA_KATEGORIJO,
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
}

/**
 * Sestavi knjige: glavno (misel dneva + kazalo) in po eno za vsako podkategorijo.
 *
 * Vsaka knjiga: id (slug, za #povezavo), naslov, kat, strani (vsebinske strani brez platnic).
 * Kategorijska knjiga: naslovna stran s seznamom zgodb, nato zgodbe (Čarobne misli: misli).
 *
 * @return array{knjige: array<string, array<string, mixed>>, kategorije: array<int, array<string, mixed>>, nadrejena: ?WP_Term}
 */
function car_zgodbe_knjige(): array {
	$kategorije = car_zgodbe_kategorije();
	$misli_slug = apply_filters( 'car_zgodbe_misli_slug', CAR_ZGODBE_MISLI_SLUG );
	$vase_slug  = apply_filters( 'car_zgodbe_vase_slug', CAR_ZGODBE_VASE_SLUG );
	$nadrejena  = car_zgodbe_nadrejena();

	$kazalo = array();
	foreach ( $kategorije as $k ) {
		$kazalo[] = array(
			'term'   => $k,
			'ime'    => $k->name,
			'url'    => get_term_link( $k ),
			'knjiga' => $k->slug,
		);
	}

	// Glavna knjiga.
	$glavna = array();
	foreach ( $kategorije as $k ) {
		if ( $k->slug === $misli_slug ) {
			$post = car_zgodbe_misel_dneva( $k );
			if ( $post ) {
				$glavna[] = array( 'tip' => 'misel', 'kat' => $k, 'post' => $post, 'dnevna' => true );
			}
		}
	}
	$glavna[] = array( 'tip' => 'kazalo', 'vrstice' => $kazalo );

	$knjige = array(
		'vse' => array(
			'id'     => 'vse',
			'naslov' => $nadrejena ? $nadrejena->name : __( 'Zgodbe', 'car-modrosti' ),
			'kat'    => null,
			'strani' => $glavna,
		),
	);

	// Knjiga vsake podkategorije.
	foreach ( $kategorije as $i => $k ) {
		$posts  = car_zgodbe_v_kategoriji( $k );
		$tip    = $k->slug === $misli_slug ? 'misel' : 'zgodba';
		$strani = array();
		if ( $k->slug === $vase_slug ) {
			$strani[] = array( 'tip' => 'vase', 'kat' => $k );
		} else {
			$strani[] = array( 'tip' => 'naslovna', 'kat' => $k, 'vrstice' => array() );
		}
		foreach ( $posts as $post ) {
			$strani[] = array( 'tip' => $tip, 'kat' => $k, 'post' => $post );
		}
		if ( 'naslovna' === $strani[0]['tip'] ) {
			foreach ( $posts as $j => $post ) {
				$strani[0]['vrstice'][] = array(
					'ime'   => get_the_title( $post ),
					'url'   => get_permalink( $post ),
					'stran' => $j + 2,
				);
			}
		}
		$knjige[ $k->slug ] = array(
			'id'     => $k->slug,
			'naslov' => $k->name,
			'kat'    => $k,
			'barva'  => $i,
			'strani' => $strani,
		);
	}

	return array(
		'knjige'     => $knjige,
		'kategorije' => $kazalo,
		'nadrejena'  => $nadrejena,
	);
}

/**
 * Rimska številka (za kazalo).
 */
function car_zgodbe_rimska( int $n ): string {
	$map = array( 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1 );
	$r   = '';
	foreach ( $map as $z => $v ) {
		while ( $n >= $v ) {
			$r .= $z;
			$n -= $v;
		}
	}
	return $r . '.';
}

/**
 * Okrasna črta.
 */
function car_zgodbe_okras(): string {
	return '<svg class="orn" viewBox="0 0 200 20" aria-hidden="true" focusable="false"><path d="M2 10h70M128 10h70" stroke="currentColor" stroke-width="1"/><path d="M100 3c-7 0-10 7-16 7 6 0 9 7 16 7s10-7 16-7c-6 0-9-7-16-7Z" fill="none" stroke="currentColor" stroke-width="1.2"/><circle cx="78" cy="10" r="1.8" fill="currentColor"/><circle cx="122" cy="10" r="1.8" fill="currentColor"/></svg>';
}

/**
 * Vinjeta (ikona) za podkategorijo. Znane po slugu, ostale izmenično.
 */
function car_zgodbe_vinjeta( ?WP_Term $kat, int $i = 0, int $vel = 70 ): string {
	$ikone = array(
		'zvezda'  => '<path d="M40 8l8.5 19.5L70 29l-16 14 5 21-19-11-19 11 5-21L10 29l21.5-1.5Z"/><path d="M14 64c8-4 16-4 26 0M44 70c6-3 12-3 20 0"/>',
		'drevo'   => '<path d="M36 72V50c0-5-5-8-9-11M44 72V50c0-5 5-8 9-11"/><path d="M40 46c-14 0-26-6-26-18 0-9 8-14 14-13 2-8 9-11 13-11s11 3 13 11c6-1 14 4 14 13 0 12-12 18-28 18Z"/><path d="M24 72h32"/>',
		'lovilec' => '<circle cx="40" cy="30" r="20"/><path d="M40 10v40M20 30h40M26 16l28 28M54 16 26 44"/><path d="M30 50l-4 20M40 50v22M50 50l4 20"/><path d="M26 70c-3-4-2-8 0-10M54 70c3-4 2-8 0-10"/>',
		'luna'    => '<path d="M50 12a26 26 0 1 0 16 38 21 21 0 1 1-16-38Z"/><path d="M56 22h8l-8 8h8M62 36h6l-6 6h6"/>',
		'kresnica' => '<ellipse cx="40" cy="44" rx="7" ry="13"/><path d="M34 38c-10-12-22-8-20 2 2 8 14 8 20 2M46 38c10-12 22-8 20 2-2 8-14 8-20 2"/><path d="M37 30c-2-6-6-10-10-12M43 30c2-6 6-10 10-12"/><circle cx="40" cy="58" r="8" stroke-dasharray="2 4"/>',
		'pero'    => '<path d="M14 66C14 34 34 14 66 14c0 32-20 52-52 52Z"/><path d="M14 66 52 28M30 50h-8M38 42V34M46 34h8"/>',
	);
	$po_slugu = array(
		'pravljice'     => 'zvezda',
		'gozdne-zgodbe' => 'drevo',
		'uspavanke'     => 'luna',
		'basni'         => 'kresnica',
		'vase-zgodbe'   => 'pero',
	);
	$kljuc = $kat && isset( $po_slugu[ $kat->slug ] ) ? $po_slugu[ $kat->slug ] : array_keys( $ikone )[ $i % count( $ikone ) ];
	if ( $kat && 'pravljice' === $kat->slug && 0 === $i % 2 ) {
		$kljuc = 'lovilec';
	}
	return sprintf(
		'<svg class="ic" width="%1$d" height="%1$d" viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		$vel,
		$ikone[ $kljuc ]
	);
}

/**
 * Notranjost ene strani knjige (brez ovoja .pg).
 *
 * @param array<string, mixed> $s   Stran iz car_zgodbe_knjiga().
 * @param int                  $n   Številka strani.
 * @param string               $nac 'n' = namizje, 'm' = mobilno (za data-page skoke).
 */
function car_zgodbe_stran_html( array $s, int $n ): string {
	$okras = car_zgodbe_okras();
	ob_start();
	switch ( $s['tip'] ) {
		case 'misel':
			$besedilo = wp_trim_words( wp_strip_all_tags( $s['post']->post_content ), 30, '…' );
			$dnevna   = ! empty( $s['dnevna'] );
			$datum    = wp_date( 'l, j. F Y' );
			?>
			<div class="pin<?php echo $dnevna ? '' : ' misel'; ?>">
				<?php if ( $dnevna ) : ?>
					<p class="kick"><?php esc_html_e( 'Čarobna misel dneva', 'car-modrosti' ); ?></p>
					<p class="date"><?php echo esc_html( mb_strtoupper( mb_substr( $datum, 0, 1 ) ) . mb_substr( $datum, 1 ) ); ?></p>
				<?php else : ?>
					<p class="kick"><?php echo esc_html( $s['kat']->name ); ?></p>
				<?php endif; ?>
				<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="quote"><?php echo esc_html( $besedilo ); ?></p>
				<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $dnevna ) : ?>
					<p class="small"><?php printf( esc_html__( 'Vsak dan nova misel iz kategorije %s.', 'car-modrosti' ), '<i>' . esc_html( $s['kat']->name ) . '</i>' ); ?></p>
					<a class="lnk" href="<?php echo esc_url( get_term_link( $s['kat'] ) ); ?>" data-knjiga="<?php echo esc_attr( $s['kat']->slug ); ?>"><?php esc_html_e( 'Knjiga čarobnih misli →', 'car-modrosti' ); ?></a>
				<?php else : ?>
					<div class="vig"><?php echo car_zgodbe_vinjeta( $s['kat'], $n ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
			</div>
			<?php
			break;

		case 'naslovna':
			$opis = wp_strip_all_tags( term_description( $s['kat'] ) );
			?>
			<div class="pin naslovna">
				<p class="kick"><?php echo esc_html( car_zgodbe_nadrejena() ? car_zgodbe_nadrejena()->name : __( 'Zgodbe', 'car-modrosti' ) ); ?></p>
				<h3 class="stt"><?php echo esc_html( $s['kat']->name ); ?></h3>
				<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $opis ) : ?>
					<p class="small"><?php echo esc_html( $opis ); ?></p>
				<?php endif; ?>
				<?php if ( $s['vrstice'] ) : ?>
					<ul class="tocl" role="list">
						<?php foreach ( array_slice( $s['vrstice'], 0, 7 ) as $v ) : ?>
						<li><a class="toc" href="<?php echo esc_url( $v['url'] ); ?>" data-page="<?php echo (int) $v['stran']; ?>">
							<span class="tn"><?php echo esc_html( $v['ime'] ); ?></span><span class="dots" aria-hidden="true"></span><span class="tp"><?php echo (int) $v['stran']; ?></span>
						</a></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="quote sm"><?php esc_html_e( 'Tu bodo kmalu nove zgodbe.', 'car-modrosti' ); ?></p>
				<?php endif; ?>
				<div class="vig"><?php echo car_zgodbe_vinjeta( $s['kat'], 0, 60 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<a class="lnk" href="#" data-knjiga="vse"><?php esc_html_e( '← Kazalo vseh zgodb', 'car-modrosti' ); ?></a>
			</div>
			<?php
			break;

		case 'kazalo':
			?>
			<div class="pin">
				<p class="kick"><?php esc_html_e( 'Kazalo', 'car-modrosti' ); ?></p>
				<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<ul class="tocl" role="list">
					<?php foreach ( $s['vrstice'] as $i => $v ) : ?>
					<li><a class="toc" href="<?php echo esc_url( $v['url'] ); ?>" data-knjiga="<?php echo esc_attr( $v['knjiga'] ); ?>">
						<span class="rn"><?php echo esc_html( car_zgodbe_rimska( $i + 1 ) ); ?></span><span class="tn"><?php echo esc_html( $v['ime'] ); ?></span><span class="dots" aria-hidden="true"></span><span class="tp" aria-hidden="true">❧</span>
					</a></li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php
			break;

		case 'zgodba':
			$slika    = has_post_thumbnail( $s['post'] );
			$odstavki = car_zgodbe_odlomek( $s['post'], $slika ? 30 : 58 );
			$prvi     = array_shift( $odstavki );
			$crka     = mb_substr( $prvi, 0, 1 );
			?>
			<div class="pin st">
				<p class="kick"><?php echo esc_html( $s['kat']->name ); ?></p>
				<h3 class="stt"><?php echo esc_html( get_the_title( $s['post'] ) ); ?></h3>
				<?php if ( $slika ) : ?>
					<span class="pslika"><?php echo get_the_post_thumbnail( $s['post'], 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></span>
				<?php else : ?>
					<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
				<p class="tx"><span class="dc" aria-hidden="true"><?php echo esc_html( $crka ); ?></span><span class="screen-reader-text"><?php echo esc_html( $crka ); ?></span><?php echo esc_html( mb_substr( $prvi, 1 ) ); ?></p>
				<?php foreach ( $odstavki as $o ) : ?>
					<p class="tx"><?php echo esc_html( $o ); ?></p>
				<?php endforeach; ?>
				<div class="vig"><?php echo car_zgodbe_vinjeta( $s['kat'], $n ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<a class="lnk" href="<?php echo esc_url( get_permalink( $s['post'] ) ); ?>"><?php esc_html_e( 'Preberi celo zgodbo →', 'car-modrosti' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $s['post'] ) ); ?></span></a>
			</div>
			<?php
			break;

		case 'vase':
			$ime     = $s['kat'] ? $s['kat']->name : __( 'Vaše zgodbe', 'car-modrosti' );
			$vseh    = car_zgodbe_nadrejena();
			$poslji  = car_modrosti_url( 'knjiga-vtisov' );
			?>
			<div class="pin">
				<p class="kick"><?php echo esc_html( $ime ); ?></p>
				<?php echo $okras; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="quote sm"><?php esc_html_e( 'Tu bodo kmalu zgodbe, ki jih napišete vi.', 'car-modrosti' ); ?></p>
				<a class="lnk" href="<?php echo esc_url( $poslji ); ?>"><?php esc_html_e( 'Pošlji svojo zgodbo →', 'car-modrosti' ); ?></a>
				<a class="lnk" href="<?php echo esc_url( $vseh ? get_term_link( $vseh ) : '#' ); ?>" data-knjiga="vse"><?php esc_html_e( '← Kazalo vseh zgodb', 'car-modrosti' ); ?></a>
				<div class="vig"><?php echo car_zgodbe_vinjeta( $s['kat'], 5, 60 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			</div>
			<?php
			break;

		case 'konec':
			?>
			<div class="pin konec">
				<div class="vig"><?php echo car_zgodbe_vinjeta( null, 0, 70 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<p class="quote"><?php esc_html_e( 'Konec … ali šele začetek?', 'car-modrosti' ); ?></p>
			</div>
			<?php
			break;
	}
	return (string) ob_get_clean();
}

/**
 * Lesene tablice podkategorij (kažipot Zgodb). Tablica sede na drog z žebljem (sredina vsebnika).
 */
function car_zgodbe_tablice( array $kategorije, string $pfx ): string {
	$zasuki = array( -3, 2.5, -2, 3, -2.5, 2 );
	$html   = '';
	foreach ( $kategorije as $i => $v ) {
		$smer   = 0 === $i % 2 ? 'r' : 'l';
		$dolzina = mb_strlen( $v['ime'] );
		$w      = (int) max( 190, min( 330, 110 + 15 * $dolzina ) );
		$zebelj = car_modrosti_tablica_zebelj( $w, $smer );
		$html  .= sprintf(
			'<li><a class="kp-a %1$s" href="%2$s" data-knjiga="%3$s" data-kat="%4$d" style="width:%5$dpx;max-width:calc(100%% - 12px);margin-left:max(6px, calc(50%% - %6$dpx));--kp-r:%7$sdeg">%8$s<span class="kp-t">%9$s%10$s</span></a></li>',
			$smer,
			esc_url( $v['url'] ),
			esc_attr( $v['knjiga'] ),
			(int) $v['term']->term_id,
			$w,
			$zebelj,
			esc_attr( (string) $zasuki[ $i % count( $zasuki ) ] ),
			car_modrosti_tablica_svg( $w, $smer, crc32( $v['term']->slug ), $i, $pfx, 'sij' ),
			esc_html( $v['ime'] ),
			car_modrosti_srcek()
		);
	}
	return $html;
}

/**
 * Preklop med pogledoma »Knjiga« (privzeto) in »Seznam« (klasičen blog).
 */
function car_zgodbe_preklop( bool $seznam ): string {
	$osnova = remove_query_arg( array( 'pogled', 'kat', 'str' ) );
	$moznosti = array(
		'knjiga' => array( __( 'Knjiga', 'car-modrosti' ), $osnova, '<path d="M3 5c3-1 6-1 9 1 3-2 6-2 9-1v14c-3-1-6-1-9 1-3-2-6-2-9-1Z"/><path d="M12 6v14"/>' ),
		'seznam' => array( __( 'Seznam', 'car-modrosti' ), add_query_arg( 'pogled', 'seznam', $osnova ), '<rect x="3" y="4" width="7" height="7" rx="1"/><rect x="14" y="4" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>' ),
	);
	$html = '<nav class="zg-preklop" aria-label="' . esc_attr__( 'Način prikaza', 'car-modrosti' ) . '">';
	foreach ( $moznosti as $kljuc => $m ) {
		$na    = ( 'seznam' === $kljuc ) === $seznam;
		$html .= '<a href="' . esc_url( $m[1] ) . '"' . ( $na ? ' aria-current="page" class="on"' : '' ) . '><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $m[2] . '</svg><span class="zg-pt">' . esc_html( $m[0] ) . '</span></a>';
	}
	return $html . '</nav>';
}

/**
 * Klasičen blog pogled: kartice zgodb s sliko, filter po kategorijah, listanje po straneh.
 */
function car_zgodbe_seznam_html(): string {
	$kategorije = car_zgodbe_kategorije();
	$izbrana    = isset( $_GET['kat'] ) ? sanitize_title( wp_unslash( $_GET['kat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$stran      = isset( $_GET['str'] ) ? max( 1, (int) $_GET['str'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$osnova     = add_query_arg( 'pogled', 'seznam', remove_query_arg( array( 'pogled', 'kat', 'str' ) ) );
	$naslov_vseh = car_zgodbe_nadrejena() ? car_zgodbe_nadrejena()->name : __( 'Zgodbe', 'car-modrosti' );
	$ids        = wp_list_pluck( $kategorije, 'term_id' );
	$kat        = null;
	foreach ( $kategorije as $k ) {
		if ( $k->slug === $izbrana ) {
			$kat = $k;
		}
	}
	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'category__in'   => $kat ? array( $kat->term_id ) : ( $ids ?: array( 0 ) ),
			'posts_per_page' => 9,
			'paged'          => $stran,
		)
	);

	ob_start();
	?>
	<ul class="zgs-kat" role="list">
		<li><a href="<?php echo esc_url( $osnova ); ?>"<?php echo $kat ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Vse zgodbe', 'car-modrosti' ); ?></a></li>
		<?php foreach ( $kategorije as $k ) : ?>
			<li><a href="<?php echo esc_url( add_query_arg( 'kat', $k->slug, $osnova ) ); ?>"<?php echo $kat && $kat->term_id === $k->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $k->name ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $q->have_posts() ) : ?>
		<ul class="zgs-mreza" role="list">
			<?php
			foreach ( $q->posts as $post ) :
				$kat_p = null;
				foreach ( get_the_category( $post->ID ) as $c ) {
					if ( in_array( $c->term_id, $ids, true ) ) {
						$kat_p = $c;
						break;
					}
				}
				$odlomek = car_zgodbe_odlomek( $post, 26 );
				?>
				<li class="zgs-k">
					<a href="<?php echo esc_url( get_permalink( $post ) ); ?>">
						<span class="zgs-slika<?php echo has_post_thumbnail( $post ) ? '' : ' brez'; ?>" aria-hidden="true">
							<?php if ( has_post_thumbnail( $post ) ) : ?>
								<?php echo get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
							<?php else : ?>
								<span class="zgs-ime"><?php echo esc_html( $kat_p ? $kat_p->name : $naslov_vseh ); ?></span>
							<?php endif; ?>
						</span>
						<span class="zgs-telo">
							<span class="zgs-meta"><?php echo esc_html( $kat_p ? $kat_p->name : '' ); ?><?php echo $kat_p ? ' · ' : ''; ?><?php echo esc_html( get_the_date( 'j. n. Y', $post ) ); ?></span>
							<span class="zgs-naslov"><?php echo esc_html( get_the_title( $post ) ); ?></span>
							<span class="zgs-odlomek"><?php echo esc_html( implode( ' ', $odlomek ) ); ?></span>
							<span class="zgs-vec"><?php esc_html_e( 'Preberi zgodbo', 'car-modrosti' ); ?> →</span>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $q->max_num_pages > 1 ) : ?>
			<nav class="zgs-strani" aria-label="<?php esc_attr_e( 'Strani', 'car-modrosti' ); ?>">
				<?php
				echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput
					array(
						'base'      => add_query_arg( 'str', '%#%', $kat ? add_query_arg( 'kat', $kat->slug, $osnova ) : $osnova ),
						'format'    => '',
						'current'   => $stran,
						'total'     => (int) $q->max_num_pages,
						'prev_text' => '‹',
						'next_text' => '›',
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<p class="zgs-prazno"><?php esc_html_e( 'Tu bodo kmalu nove zgodbe.', 'car-modrosti' ); ?></p>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

<?php
/**
 * Ideje – izpis bloka.
 *
 * Pogledi:
 * - kazalo: »Lanterna nad člankom« (kategorije na deskah, izpostavljeni članek v sijaju lanterne,
 *   mreža člankov) in »Naključna lanterna«;
 * - glava:  drobtine, naslov na deski, števec idej, starost, avtor in datum (predloga članka);
 * - seznam: oštevilčene ideje z oznakami, kraji z zemljevidi, povezave naprej in sorodni članki.
 *
 * @package car-modrosti
 *
 * @var array    $attributes Atributi bloka.
 * @var WP_Block $block      Blok.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'car_ideje_seznam' ) ) {
	return;
}

$pogled   = in_array( $attributes['pogled'] ?? '', array( 'kazalo', 'glava', 'seznam' ), true ) ? $attributes['pogled'] : 'kazalo';
$lanterna = get_theme_file_uri( 'assets/images/portal/predmet-ideje.webp' );

/* ==========================================================
   Članek: glava in seznam
   ========================================================== */
if ( 'kazalo' !== $pogled ) {
	$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
	$post    = get_post( $post_id );
	if ( ! $post instanceof WP_Post || CAR_IDEJE_CPT !== $post->post_type ) {
		return;
	}
	$kat = car_ideje_kategorija_clanka( $post->ID );
	$p   = car_ideje_povzetek( $post );

	if ( 'glava' === $pogled ) {
		$avtor = get_the_author_meta( 'display_name', (int) $post->post_author );
		$login = get_the_author_meta( 'user_login', (int) $post->post_author );
		// Brez pravega imena (prikazno ime = uporabniško ime) podpišemo ekipo.
		$podpis = ( '' === $avtor || $avtor === $login ) ? __( 'ekipa Čar modrosti', 'car-modrosti' ) : $avtor;
		$meta   = array();
		if ( $p['st'] ) {
			$meta[] = esc_html( car_ideje_st_idej( $p['st'] ) );
		}
		if ( $p['starost'] ) {
			/* translators: %s: razpon starosti, npr. 1–5 let */
			$meta[] = esc_html( sprintf( __( 'za otroke %s', 'car-modrosti' ), $p['starost'] ) );
		}
		if ( $p['kje'] ) {
			$meta[] = esc_html( $p['kje'] );
		}
		$datum = sprintf(
			'<time datetime="%1$s">%2$s</time>',
			esc_attr( get_the_date( 'c', $post ) ),
			esc_html( get_the_date( 'j. F Y', $post ) )
		);
		$wrapper = get_block_wrapper_attributes( array( 'class' => 'idj idj-glava' ) );
		?>
		<header <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<nav class="idj-drobtine" aria-label="<?php esc_attr_e( 'Drobtine', 'car-modrosti' ); ?>">
				<a href="<?php echo esc_url( car_ideje_url() ); ?>"><?php esc_html_e( 'Ideje', 'car-modrosti' ); ?></a>
				<?php if ( $kat ) : ?>
					<span aria-hidden="true">›</span>
					<a href="<?php echo esc_url( car_ideje_url( array( 'kategorija' => $kat->slug ) ) ); ?>"><?php echo esc_html( $kat->name ); ?></a>
				<?php endif; ?>
			</nav>
			<h1 class="car-naslov-tablica idj-naslov-clanka"><?php echo esc_html( get_the_title( $post ) ); ?></h1>
			<?php if ( $meta ) : ?>
				<p class="idj-clanek-povzetek"><?php echo implode( ' · ', $meta ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- deli so že ubežani. ?></p>
			<?php endif; ?>
			<p class="idj-clanek-avtor">
				<?php
				/* translators: 1: avtor, 2: datum */
				printf( esc_html__( 'Pripravila %1$s · %2$s', 'car-modrosti' ), esc_html( $podpis ), $datum ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $datum je ubežan.
				if ( get_the_modified_date( 'Ymd', $post ) > get_the_date( 'Ymd', $post ) ) {
					echo ' · ' . esc_html(
						sprintf(
							/* translators: %s: datum posodobitve */
							__( 'posodobljeno %s', 'car-modrosti' ),
							get_the_modified_date( 'j. F Y', $post )
						)
					);
				}
				?>
			</p>
		</header>
		<?php
		return;
	}

	// ---------- Seznam idej ----------
	$ideje   = car_ideje_seznam( $post->ID );
	$kraji   = array_filter( $ideje, static fn( $i ) => '' !== $i['kraj'] );
	$wrapper = get_block_wrapper_attributes( array( 'class' => 'idj idj-clanek' ) );

	// Sorodni članki: ista kategorija, nato najnovejši.
	$sorodni = get_posts(
		array(
			'post_type'      => CAR_IDEJE_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'post__not_in'   => array( $post->ID ),
			'no_found_rows'  => true,
			'tax_query'      => $kat ? array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => CAR_IDEJE_TAX,
					'terms'    => $kat->term_id,
				),
			) : array(),
		)
	);
	if ( count( $sorodni ) < 3 ) {
		$sorodni = array_merge(
			$sorodni,
			get_posts(
				array(
					'post_type'      => CAR_IDEJE_CPT,
					'post_status'    => 'publish',
					'posts_per_page' => 3 - count( $sorodni ),
					'post__not_in'   => array_merge( array( $post->ID ), wp_list_pluck( $sorodni, 'ID' ) ),
					'no_found_rows'  => true,
				)
			)
		);
	}
	$ikona_tisk = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z" fill="none" stroke="#3B2410" stroke-width="2" stroke-linejoin="round"/></svg>';
	$ikona_luc  = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 4h6M10 2h4M8 6h8l1 3v9l-1 3H8l-1-3V9z" fill="none" stroke="#3B2410" stroke-width="1.9" stroke-linejoin="round"/><path d="M12 10c1.6 1.6 1.8 3 0 5-1.8-2-1.6-3.4 0-5z" fill="none" stroke="#3B2410" stroke-width="1.7" stroke-linejoin="round"/></svg>';
	$ikona_nazaj = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h10" fill="none" stroke="#3B2410" stroke-width="2" stroke-linecap="round"/></svg>';
	?>
	<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<hr class="wp-block-separator car-locilo idj-locilo" aria-hidden="true">
		<div class="idj-clanek-mreza">
			<div class="idj-ideje-stolpec">
				<h2 class="idj-razdelek-naslov idj-ideje-naslov">
					<?php echo esc_html( $ideje ? sprintf( /* translators: %s: število idej */ __( '%s za vas', 'car-modrosti' ), car_ideje_st_idej( count( $ideje ) ) ) : __( 'Ideje', 'car-modrosti' ) ); ?>
				</h2>
				<?php if ( $ideje ) : ?>
					<ol class="idj-ideje" role="list">
						<?php foreach ( $ideje as $n => $i ) : ?>
							<li class="idj-ideja" id="<?php echo esc_attr( 'ideja-' . ( $n + 1 ) ); ?>">
								<span class="idj-st" aria-hidden="true"><?php echo (int) ( $n + 1 ); ?></span>
								<div class="idj-ideja-telo">
									<h3 class="idj-ideja-naslov"><span class="screen-reader-text"><?php echo esc_html( ( $n + 1 ) . '. ' ); ?></span><?php echo esc_html( $i['naslov'] ); ?></h3>
									<?php if ( '' !== $i['opis'] ) : ?>
										<p class="idj-ideja-opis"><?php echo esc_html( $i['opis'] ); ?></p>
									<?php endif; ?>
									<?php echo car_ideje_oznake_html( $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ubežano v funkciji. ?>
									<?php if ( '' !== $i['zemljevid'] ) : ?>
										<p class="idj-ideja-zemljevid">
											<a href="<?php echo esc_url( $i['zemljevid'] ); ?>" target="_blank" rel="noopener noreferrer">
												<?php echo car_ideje_ikona_kraj(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<?php esc_html_e( 'Odpri na zemljevidu', 'car-modrosti' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(odpre se v novem oknu)', 'car-modrosti' ); ?></span>
											</a>
										</p>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<p class="idj-prazno"><?php esc_html_e( 'Ideje za ta članek še pripravljamo.', 'car-modrosti' ); ?></p>
				<?php endif; ?>
			</div>

			<aside class="idj-stranski" aria-label="<?php esc_attr_e( 'Kraji in orodja', 'car-modrosti' ); ?>">
				<?php if ( $kraji ) : ?>
					<section class="idj-kraji" aria-labelledby="idj-kraji-naslov">
						<h2 id="idj-kraji-naslov" class="idj-kraji-naslov"><?php esc_html_e( 'Kraji iz članka', 'car-modrosti' ); ?></h2>
						<ul class="idj-kraji-seznam" role="list">
							<?php foreach ( $kraji as $n => $i ) : ?>
								<li>
									<span class="idj-st idj-st-mali" aria-hidden="true"><?php echo (int) ( $n + 1 ); ?></span>
									<span class="idj-kraj-besedilo">
										<a href="<?php echo esc_url( '#ideja-' . ( $n + 1 ) ); ?>" class="idj-kraj-ime"><span class="screen-reader-text"><?php echo esc_html( ( $n + 1 ) . '. ' ); ?></span><?php echo esc_html( $i['kraj'] ); ?></a>
										<?php if ( '' !== $i['zemljevid'] ) : ?>
											<a href="<?php echo esc_url( $i['zemljevid'] ); ?>" class="idj-kraj-pot" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Zemljevid', 'car-modrosti' ); ?> <span aria-hidden="true">↗</span><span class="screen-reader-text"> <?php esc_html_e( '(odpre se v novem oknu)', 'car-modrosti' ); ?></span></a>
										<?php endif; ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
				<ul class="idj-orodja" role="list">
					<li class="idj-samo-js" hidden>
						<button type="button" class="idj-orodje" data-idj-natisni>
							<span class="idj-disk" aria-hidden="true"><?php echo $ikona_tisk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span><?php esc_html_e( 'Natisni seznam', 'car-modrosti' ); ?></span>
						</button>
					</li>
					<li>
						<a class="idj-orodje" href="<?php echo esc_url( car_ideje_url() . '#lanterna' ); ?>">
							<span class="idj-disk" aria-hidden="true"><?php echo $ikona_luc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span><?php esc_html_e( 'Naključna ideja', 'car-modrosti' ); ?></span>
						</a>
					</li>
					<li>
						<a class="idj-orodje" href="<?php echo esc_url( car_ideje_url() ); ?>">
							<span class="idj-disk" aria-hidden="true"><?php echo $ikona_nazaj; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span><?php esc_html_e( 'Vsi članki z idejami', 'car-modrosti' ); ?></span>
						</a>
					</li>
				</ul>
			</aside>
		</div>

		<section class="idj-naprej car-lesena" aria-labelledby="idj-naprej-naslov">
			<h2 id="idj-naprej-naslov" class="idj-naprej-naslov"><?php esc_html_e( 'Še več za vašo družino', 'car-modrosti' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: povezava Dogodki, 2: povezava Ustvarjanje */
					esc_html__( 'Kaj se dogaja v bližini, preverite med %1$s. Za mirne urice doma pa poiščite navdih v %2$s.', 'car-modrosti' ),
					'<a href="' . esc_url( home_url( '/dogodki/' ) ) . '">' . esc_html__( 'Dogodki', 'car-modrosti' ) . '</a>',
					'<a href="' . esc_url( home_url( '/ustvarjanje/' ) ) . '">' . esc_html__( 'Ustvarjanju', 'car-modrosti' ) . '</a>'
				);
				?>
			</p>
		</section>

		<?php if ( $sorodni ) : ?>
			<section class="idj-sorodni" aria-labelledby="idj-sorodni-naslov">
				<h2 id="idj-sorodni-naslov" class="idj-razdelek-naslov"><?php esc_html_e( 'Še več idej', 'car-modrosti' ); ?></h2>
				<div class="idj-mreza">
					<?php
					foreach ( $sorodni as $s ) {
						echo car_ideje_kartica_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ubežano v funkciji.
					}
					?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return;
}

/* ==========================================================
   Kazalo: Lanterna nad člankom + Naključna lanterna
   ========================================================== */

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- javni filtri v URL (samo branje).
$kat_slug = isset( $_GET['kategorija'] ) ? sanitize_title( wp_unslash( $_GET['kategorija'] ) ) : '';
$stran    = isset( $_GET['stran'] ) ? max( 1, absint( $_GET['stran'] ) ) : 1;
// phpcs:enable

$kategorije = car_ideje_kategorije();
$aktivna    = null;
foreach ( $kategorije as $t ) {
	if ( $t->slug === $kat_slug ) {
		$aktivna = $t;
	}
}
$tax_query = $aktivna ? array(
	array(
		'taxonomy' => CAR_IDEJE_TAX,
		'terms'    => $aktivna->term_id,
	),
) : array();

// Izpostavljeni članek: označen »Izpostavi v lanterni«, sicer najnovejši.
$osnova = array(
	'post_type'      => CAR_IDEJE_CPT,
	'post_status'    => 'publish',
	'posts_per_page' => 1,
	'no_found_rows'  => true,
	'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
);
$izp = get_posts(
	$osnova + array(
		'meta_key'   => CAR_IDEJE_META_IZP, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	)
);
if ( ! $izp ) {
	$izp = get_posts( $osnova );
}
$izp = $izp ? $izp[0] : null;

$seznam = new WP_Query(
	array(
		'post_type'      => CAR_IDEJE_CPT,
		'post_status'    => 'publish',
		'posts_per_page' => CAR_IDEJE_NA_STRAN,
		'paged'          => $stran,
		'post__not_in'   => $izp ? array( $izp->ID ) : array(),
		'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	)
);

$vse_ideje = car_ideje_vse_ideje();
$naslov    = get_queried_object() instanceof WP_Post ? get_the_title( get_queried_object() ) : __( 'Ideje', 'car-modrosti' );
$wrapper   = get_block_wrapper_attributes( array( 'class' => 'idj idj-kazalo' ) );
$sij_slika = sprintf(
	'<img src="%s" alt="" width="377" height="404" class="idj-lanterna-slika" decoding="async" fetchpriority="high">',
	esc_url( $lanterna )
);
// Lanterni nižje na strani se naložita leno.
$sij_slika_leno = str_replace( 'fetchpriority="high"', 'loading="lazy" fetchpriority="low"', $sij_slika );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

	<section class="idj-noc" aria-labelledby="idj-naslov">
		<div class="idj-noc-in">
			<h1 id="idj-naslov" class="car-naslov-tablica idj-naslov"><?php echo esc_html( $naslov ); ?></h1>
			<p class="idj-uvod"><?php esc_html_e( 'Praktični seznami idej za starše in otroke – za deževne dni, izlete, praznovanja in mirne urice doma.', 'car-modrosti' ); ?></p>

			<?php if ( $kategorije ) : ?>
				<nav class="idj-kategorije" aria-label="<?php esc_attr_e( 'Kategorije idej', 'car-modrosti' ); ?>">
					<ul role="list">
						<li><a class="idj-deska" href="<?php echo esc_url( car_ideje_url() ); ?>"<?php echo $aktivna ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Vse', 'car-modrosti' ); ?></a></li>
						<?php foreach ( $kategorije as $t ) : ?>
							<li><a class="idj-deska" href="<?php echo esc_url( car_ideje_url( array( 'kategorija' => $t->slug ) ) ); ?>"<?php echo $aktivna && $aktivna->term_id === $t->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $t->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php
			if ( $izp ) :
				$p     = car_ideje_povzetek( $izp );
				$k     = car_ideje_kategorija_clanka( $izp->ID );
				$opis  = has_excerpt( $izp ) ? get_the_excerpt( $izp ) : wp_trim_words( wp_strip_all_tags( $izp->post_content ), 28, '…' );
				$oznake = array();
				if ( $p['st'] ) {
					$oznake[] = array( '', car_ideje_st_idej( $p['st'] ) );
				}
				if ( $p['starost'] ) {
					$oznake[] = array( '', $p['starost'] );
				}
				if ( $p['kje'] ) {
					$oznake[] = array( 'Zunaj' === $p['kje'] ? ' r' : ' z', $p['kje'] );
				}
				?>
				<article class="idj-izpostavljeno" aria-labelledby="idj-izp-naslov">
					<div class="idj-sij" aria-hidden="true"><?php echo $sij_slika; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="idj-izp-besedilo">
						<p class="idj-nadnaslov">
							<?php
							echo esc_html(
								$k ? sprintf( /* translators: %s: kategorija */ __( 'Izpostavljeno · %s', 'car-modrosti' ), $k->name ) : __( 'Izpostavljeno', 'car-modrosti' )
							);
							?>
						</p>
						<h2 id="idj-izp-naslov" class="idj-izp-naslov"><a href="<?php echo esc_url( get_permalink( $izp ) ); ?>"><?php echo esc_html( get_the_title( $izp ) ); ?></a></h2>
						<?php if ( $opis ) : ?>
							<p class="idj-izp-opis"><?php echo esc_html( wp_strip_all_tags( $opis ) ); ?></p>
						<?php endif; ?>
						<?php if ( $oznake ) : ?>
							<ul class="idj-oznake" role="list">
								<?php foreach ( $oznake as $o ) : ?>
									<li class="idj-tg<?php echo esc_attr( $o[0] ); ?>"><?php echo esc_html( $o[1] ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<a class="idj-gumb" href="<?php echo esc_url( get_permalink( $izp ) ); ?>" aria-describedby="idj-izp-naslov"><?php esc_html_e( 'Preberi ideje', 'car-modrosti' ); ?></a>
					</div>
				</article>
			<?php else : ?>
				<p class="idj-prazno idj-prazno-noc"><?php esc_html_e( 'V tej kategoriji še ni člankov. Kmalu jih prižgemo.', 'car-modrosti' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $seznam->have_posts() ) : ?>
		<section class="idj-clanki" aria-labelledby="idj-clanki-naslov">
			<h2 id="idj-clanki-naslov" class="idj-razdelek-naslov">
				<?php echo esc_html( $aktivna ? $aktivna->name : __( 'Vsi članki', 'car-modrosti' ) ); ?>
			</h2>
			<div class="idj-mreza">
				<?php
				foreach ( $seznam->posts as $c ) {
					echo car_ideje_kartica_html( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ubežano v funkciji.
				}
				?>
			</div>
			<?php
			if ( $seznam->max_num_pages > 1 ) {
				$base   = car_ideje_url( array_filter( array( 'kategorija' => $aktivna ? $aktivna->slug : '' ) ) );
				$strani = paginate_links(
					array(
						'base'      => add_query_arg( 'stran', '%#%', $base ),
						'format'    => '',
						'current'   => $stran,
						'total'     => (int) $seznam->max_num_pages,
						'prev_text' => __( '‹ Novejši', 'car-modrosti' ),
						'next_text' => __( 'Starejši ›', 'car-modrosti' ),
						'type'      => 'list',
					)
				);
				if ( $strani ) {
					echo '<nav class="idj-strani" aria-label="' . esc_attr__( 'Strani člankov', 'car-modrosti' ) . '">' . wp_kses_post( $strani ) . '</nav>';
				}
			}
			?>
		</section>
	<?php endif; ?>

	<?php if ( $vse_ideje ) : ?>
		<section class="idj-lanterna" id="lanterna" aria-labelledby="idj-lanterna-naslov">
			<div class="idj-lanterna-okvir" data-idj-lanterna>
				<div class="idj-lanterna-levo">
					<h2 id="idj-lanterna-naslov" class="idj-lanterna-naslov"><?php esc_html_e( 'Naključna lanterna', 'car-modrosti' ); ?></h2>
					<p class="idj-lanterna-uvod"><?php esc_html_e( 'Ne veste, kaj bi danes počeli? Prižgite lanterno in pokazala vam bo eno samo idejo.', 'car-modrosti' ); ?></p>

					<button type="button" class="idj-prizgi idj-samo-js" data-idj-prizgi hidden>
						<span class="idj-sij" aria-hidden="true"><?php echo $sij_slika_leno; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="idj-gumb" data-idj-prizgi-napis><?php esc_html_e( 'Prižgi lanterno', 'car-modrosti' ); ?></span>
					</button>
					<a class="idj-prizgi idj-brez-js" href="<?php echo esc_url( car_ideje_url( array( 'nakljucna' => '1' ) ) ); ?>">
						<span class="idj-sij" aria-hidden="true"><?php echo $sij_slika_leno; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="idj-gumb"><?php esc_html_e( 'Odpri naključni članek', 'car-modrosti' ); ?></span>
					</a>

					<fieldset class="idj-kje idj-samo-js" hidden>
						<legend><?php esc_html_e( 'Kje bi bili danes?', 'car-modrosti' ); ?></legend>
						<?php
						$izbire = array(
							''      => __( 'Kjerkoli', 'car-modrosti' ),
							'notri' => __( 'Notri', 'car-modrosti' ),
							'zunaj' => __( 'Zunaj', 'car-modrosti' ),
						);
						foreach ( $izbire as $vrednost => $oznaka ) :
							?>
							<label class="idj-kje-izbira">
								<input type="radio" name="idj-kje" value="<?php echo esc_attr( $vrednost ); ?>"<?php checked( '', $vrednost ); ?>>
								<span><?php echo esc_html( $oznaka ); ?></span>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</div>

				<div class="idj-lanterna-desno">
					<span class="idj-vrvica l" aria-hidden="true"></span><span class="idj-vrvica d" aria-hidden="true"></span>
					<div class="idj-listek" data-idj-listek aria-live="polite">
						<p class="idj-nadnaslov idj-listek-nad" data-idj-nad hidden><?php esc_html_e( 'Lanterna pravi: danes poskusite', 'car-modrosti' ); ?></p>
						<h3 class="idj-listek-naslov" data-idj-naslov><?php esc_html_e( 'Lanterna še spi', 'car-modrosti' ); ?></h3>
						<p class="idj-listek-opis" data-idj-opis><?php esc_html_e( 'Ko jo prižgete, bo izbrala eno idejo iz naših člankov – prav za danes.', 'car-modrosti' ); ?></p>
						<ul class="idj-oznake" role="list" data-idj-oznake hidden></ul>
						<p class="idj-listek-vir" data-idj-vir hidden><?php esc_html_e( 'Iz članka:', 'car-modrosti' ); ?> <a href="#" data-idj-vir-povezava></a></p>
						<button type="button" class="idj-gumb idj-gumb-svetel" data-idj-se hidden><span aria-hidden="true">↻</span> <?php esc_html_e( 'Še ena ideja', 'car-modrosti' ); ?></button>
					</div>
				</div>
			</div>
			<script type="application/json" class="idj-podatki">
				<?php
				echo wp_json_encode(
					array(
						'ideje'  => $vse_ideje,
						'besede' => array(
							'notri'   => __( 'Notri', 'car-modrosti' ),
							'zunaj'   => __( 'Zunaj', 'car-modrosti' ),
							'oboje'   => __( 'Notri in zunaj', 'car-modrosti' ),
							'prizgi'  => __( 'Prižgi lanterno', 'car-modrosti' ),
							'se'      => __( 'Še ena ideja', 'car-modrosti' ),
							'prazno'  => __( 'Za to izbiro lanterna nima ideje. Poskusite »Kjerkoli«.', 'car-modrosti' ),
							'nicnega' => __( 'Ni idej', 'car-modrosti' ),
							'starost' => __( 'Starost:', 'car-modrosti' ),
							'cena'    => __( 'Cena:', 'car-modrosti' ),
						),
					),
					JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
				);
				?>
			</script>
		</section>
	<?php endif; ?>
</div>
<?php
wp_reset_postdata();

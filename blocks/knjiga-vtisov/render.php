<?php
/**
 * Skrinja vtisov (prej Knjiga vtisov) – »Pisma v skrinjici«.
 *
 * Levo: pismo »Draga Čar modrosti,« (obrazec) ali zahvala po oddaji.
 * Desno: skrinjica – pisčeva še neodobrena pisma, odobrena pisma (najnovejša najprej) in listanje.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'car_vtisi_stran_id' ) || ! car_vtisi_stran_id() ) {
	return;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- samo branje stanja za prikaz.
$stanje     = isset( $_GET['vtis'] ) ? sanitize_key( wp_unslash( $_GET['vtis'] ) ) : '';
$koda       = isset( $_GET['koda'] ) ? sanitize_key( wp_unslash( $_GET['koda'] ) ) : '';
$pri_pismu  = isset( $_GET['v'] ) && 'pismo' === $_GET['v'];
$osnutek_k  = isset( $_GET['osnutek'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['osnutek'] ) ) : '';
$zahtevana  = isset( $_GET['pisma'] ) ? absint( $_GET['pisma'] ) : 1;
// phpcs:enable

$povezava = get_permalink( car_vtisi_stran_id() );
$mod_hash = car_vtisi_mod_hash_iz( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
$skrinja_src = get_theme_file_uri( 'assets/images/portal/predmet-vtisi.webp' );
// Skrinja z leseno tablico »Skrinja vtisov« (enako kot na naslovnici); tablica prekrije spodnji rob slike.
$skrinja = static function ( bool $lena = false ) use ( $skrinja_src ): string {
	$ime = __( 'Skrinja vtisov', 'car-modrosti' );
	return '<div class="vt-skrinja" aria-hidden="true"><img src="' . esc_url( $skrinja_src ) . '" width="686" height="184" alt=""' . ( $lena ? ' loading="lazy"' : '' ) . ' decoding="async">'
		. '<span class="vt-tabla">' . car_modrosti_deska_svg( 60 + 11 * mb_strlen( $ime ), 52, 'n', crc32( 'vt-skrinja' ), array( 'pfx' => 'vt', 'les' => 1 ) )
		. '<span class="vt-tabla-t">' . esc_html( $ime ) . car_modrosti_srcek() . '</span></span></div>';
};
$akcija   = admin_url( 'admin-post.php' );

$osnutek = array(
	'ime'      => '',
	'kraj'     => '',
	'besedilo' => '',
);
if ( 'napaka' === $stanje && 16 === strlen( $osnutek_k ) ) {
	$shranjen = get_transient( 'car_vtis_osnutek_' . $osnutek_k );
	if ( is_array( $shranjen ) ) {
		foreach ( $osnutek as $polje => $privzeto ) {
			$osnutek[ $polje ] = isset( $shranjen[ $polje ] ) && is_string( $shranjen[ $polje ] ) ? $shranjen[ $polje ] : $privzeto;
		}
	}
}

$napake = array(
	'seja'         => __( 'Stran je bila odprta predolgo. Osvežite jo in poskusite znova.', 'car-modrosti' ),
	'ime'          => __( 'Prosimo, podpišite pismo z imenom (do 60 znakov).', 'car-modrosti' ),
	'kraj'         => __( 'Kraj ali vloga je lahko dolga največ 60 znakov.', 'car-modrosti' ),
	'besedilo'     => __( 'Pismo je še prazno – napišite vsaj nekaj besed.', 'car-modrosti' ),
	'dolzina'      => __( 'Pismo je predolgo – zapišete lahko največ 600 znakov.', 'car-modrosti' ),
	'prehitro'     => __( 'Pisma prihajajo prehitro. Počakajte nekaj minut in poskusite znova.', 'car-modrosti' ),
	'podvojeno'    => __( 'To pismo je že v skrinjici.', 'car-modrosti' ),
	'dostop'       => __( 'Tega pisma ne morete več urejati – morda je že odobreno ali umaknjeno.', 'car-modrosti' ),
	'shranjevanje' => __( 'Pisma ni bilo mogoče shraniti. Poskusite znova.', 'car-modrosti' ),
);
$napaka = 'napaka' === $stanje ? ( $napake[ $koda ] ?? $napake['shranjevanje'] ) : '';

// Pisma.
$skupaj = car_vtisi_stevilo();
$strani = max( 1, (int) ceil( $skupaj / CAR_VTISI_NA_STRAN ) );
$stran  = min( max( 1, $zahtevana ), $strani );
$pisma  = $skupaj ? car_vtisi_pisma( $stran ) : array();
$odg    = car_vtisi_odgovori( wp_list_pluck( $pisma, 'comment_ID' ) );
$moja   = car_vtisi_moja_cakajoca();
$od     = ( $stran - 1 ) * CAR_VTISI_NA_STRAN + 1;
$do     = $od + count( $pisma ) - 1;
$obseg  = $od === $do
	/* translators: 1: zaporedna številka, 2: skupaj */
	? sprintf( __( 'Pismo %1$d od %2$d', 'car-modrosti' ), $od, $skupaj )
	/* translators: 1: od, 2: do, 3: skupaj */
	: sprintf( __( 'Pisma %1$d–%2$d od %3$d', 'car-modrosti' ), $od, $do, $skupaj );

$url_strani = static function ( int $n ) use ( $povezava ): string {
	return ( $n > 1 ? add_query_arg( 'pisma', $n, $povezava ) : $povezava ) . '#pisma';
};

$pecat  = '<span class="vt-pecat" aria-hidden="true"><svg viewBox="0 0 24 22" focusable="false"><path d="M12 20C5 14 2 10.5 2 7a4.8 4.8 0 0 1 10-2.4A4.8 4.8 0 0 1 22 7c0 3.5-3 7-10 13Z"/></svg></span>';
$puscica = static fn( string $smer ): string => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . ( 'l' === $smer ? 'M14.5 5.5 8 12l6.5 6.5' : 'M9.5 5.5 16 12l-6.5 6.5' ) . '"/></svg>';
$koti   = array( -5, 2, 6, -3, 4, -1 );

$podpis = static function ( WP_Comment $k ): string {
	$kraj = (string) get_comment_meta( $k->comment_ID, 'car_vtis_kraj', true );
	return esc_html( $k->comment_author ) . ( '' !== $kraj ? ', ' . esc_html( $kraj ) : '' );
};
$besedilo = static fn( string $t ): string => nl2br( esc_html( $t ), false );

/**
 * Polja pisma (besedilo + podpis). $p je predpona za id-je.
 */
$polja = static function ( string $p, array $v, bool $pismo_obrazec ): string {
	$html  = '<div class="vt-polje vt-polje--besedilo">';
	$html .= $pismo_obrazec
		? '<label class="vt-ogovor" for="' . esc_attr( $p ) . '-besedilo">' . esc_html__( 'Draga Čar modrosti,', 'car-modrosti' ) . '<span class="screen-reader-text"> ' . esc_html__( '(besedilo vašega vtisa)', 'car-modrosti' ) . '</span></label>'
		: '<label class="vt-oznaka" for="' . esc_attr( $p ) . '-besedilo">' . esc_html__( 'Besedilo pisma', 'car-modrosti' ) . '</label>';
	$html .= sprintf(
		'<textarea class="vt-crte" id="%1$s-besedilo" name="vtis_besedilo" rows="5" minlength="3" maxlength="%2$d" required aria-describedby="%1$s-stevec" placeholder="%3$s">%4$s</textarea>',
		esc_attr( $p ),
		(int) CAR_VTISI_MAX_BESEDILO,
		esc_attr__( 'Kaj vam je ostalo v srcu?', 'car-modrosti' ),
		esc_textarea( $v['besedilo'] )
	);
	$html .= '<p class="vt-stevec-znakov" id="' . esc_attr( $p ) . '-stevec" data-max="' . (int) CAR_VTISI_MAX_BESEDILO . '">' . esc_html( sprintf( /* translators: %d: največje število znakov */ __( 'Največ %d znakov.', 'car-modrosti' ), CAR_VTISI_MAX_BESEDILO ) ) . '</p>';
	$html .= '</div>';
	$html .= '<fieldset class="vt-podpis-polja"><legend class="vt-oznaka">' . esc_html__( 'Podpis', 'car-modrosti' ) . '</legend>';
	$html .= sprintf(
		'<label class="screen-reader-text" for="%1$s-ime">%2$s</label><input class="vt-vnos" type="text" id="%1$s-ime" name="vtis_ime" maxlength="%3$d" required autocomplete="given-name" placeholder="%4$s" value="%5$s">',
		esc_attr( $p ),
		esc_html__( 'Ime', 'car-modrosti' ),
		(int) CAR_VTISI_MAX_IME,
		esc_attr__( 'Ime', 'car-modrosti' ),
		esc_attr( $v['ime'] )
	);
	$html .= sprintf(
		'<label class="screen-reader-text" for="%1$s-kraj">%2$s</label><input class="vt-vnos" type="text" id="%1$s-kraj" name="vtis_kraj" maxlength="%3$d" autocomplete="off" placeholder="%4$s" value="%5$s">',
		esc_attr( $p ),
		esc_html__( 'Kraj ali vloga (neobvezno)', 'car-modrosti' ),
		(int) CAR_VTISI_MAX_KRAJ,
		esc_attr__( 'Kraj ali vloga (neobvezno)', 'car-modrosti' ),
		esc_attr( $v['kraj'] )
	);
	return $html . '</fieldset>';
};

$wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'vt',
		'id'    => 'skrinjica',
	)
);
?>
<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-label="<?php esc_attr_e( 'Skrinja vtisov', 'car-modrosti' ); ?>">
	<div class="vt-levo">
		<?php if ( 'poslan' === $stanje ) : ?>
			<div class="vt-karta vt-hvala" id="pisi" role="status">
				<div class="vt-hvala-pismo" aria-hidden="true"><?php echo $pecat; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Vaše pismo …', 'car-modrosti' ); ?></span></div>
				<h2 class="vt-naslov"><?php esc_html_e( 'Hvala! Vaš vtis čaka na odobritev.', 'car-modrosti' ); ?></h2>
				<p class="vt-opis"><?php esc_html_e( 'Ko ga preberemo, ga položimo med pisma v skrinjici – navadno v enem do dveh dneh.', 'car-modrosti' ); ?></p>
				<p class="vt-gumbi">
					<a class="vt-gumb vt-gumb--svetel" href="#pisma"><?php esc_html_e( 'Nazaj na pisma', 'car-modrosti' ); ?></a>
					<a class="vt-povezava" href="<?php echo esc_url( $povezava . '#pisi' ); ?>"><?php esc_html_e( 'Napišite še eno pismo', 'car-modrosti' ); ?></a>
				</p>
			</div>
		<?php else : ?>
			<form class="vt-karta vt-obrazec" id="pisi" method="post" action="<?php echo esc_url( $akcija ); ?>">
				<h2 class="screen-reader-text"><?php esc_html_e( 'Pustite svoj vtis', 'car-modrosti' ); ?></h2>
				<?php if ( $napaka && ! $pri_pismu ) : ?>
					<p class="vt-obvestilo vt-obvestilo--napaka" role="alert"><?php echo esc_html( $napaka ); ?></p>
				<?php endif; ?>
				<input type="hidden" name="action" value="car_vtis_oddaj">
				<input type="hidden" name="_car_vtis_nonce" value="<?php echo esc_attr( wp_create_nonce( 'car_vtis_oddaj' ) ); ?>">
				<p class="vt-past" aria-hidden="true"><label><?php esc_html_e( 'Spletna stran (pustite prazno)', 'car-modrosti' ); ?><input type="text" name="spletna_stran" value="" tabindex="-1" autocomplete="off"></label></p>
				<?php echo $polja( 'vtis', $osnutek, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<button class="vt-gumb" type="submit"><?php echo $pecat; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Pusti vtis', 'car-modrosti' ); ?></button>
				<p class="vt-opomba"><?php esc_html_e( 'Vsako pismo preberemo, preden ga položimo v skrinjico. Objavimo le besedilo, ime in kraj ali vlogo.', 'car-modrosti' ); ?></p>
			</form>
		<?php endif; ?>
	</div>

	<div class="vt-skrinjica" id="pisma">
		<h2 class="screen-reader-text"><?php esc_html_e( 'Pisma v skrinjici', 'car-modrosti' ); ?></h2>

		<?php if ( 'urejen' === $stanje ) : ?>
			<p class="vt-obvestilo" role="status"><?php esc_html_e( 'Spremembe so shranjene. Pismo še vedno čaka na odobritev.', 'car-modrosti' ); ?></p>
		<?php elseif ( 'umaknjen' === $stanje ) : ?>
			<p class="vt-obvestilo" role="status"><?php esc_html_e( 'Vaše pismo smo umaknili iz skrinjice.', 'car-modrosti' ); ?></p>
		<?php elseif ( $napaka && $pri_pismu ) : ?>
			<p class="vt-obvestilo vt-obvestilo--napaka" role="alert"><?php echo esc_html( $napaka ); ?></p>
		<?php endif; ?>

		<?php foreach ( $moja as $k ) : ?>
			<?php
			$kid   = (int) $k->comment_ID;
			$danes = wp_date( 'Y-m-d' ) === get_comment_date( 'Y-m-d', $k );
			$v     = array(
				'ime'      => $k->comment_author,
				'kraj'     => (string) get_comment_meta( $kid, 'car_vtis_kraj', true ),
				'besedilo' => $k->comment_content,
			);
			$skrito = '<input type="hidden" name="_car_vtis_nonce" value="' . esc_attr( wp_create_nonce( 'car_vtis_lastnik_' . $kid ) ) . '">'
				. '<input type="hidden" name="vtis_id" value="' . $kid . '">'
				. ( $mod_hash ? '<input type="hidden" name="moderation-hash" value="' . esc_attr( $mod_hash ) . '">' : '' );
			?>
			<div class="vt-moje">
				<article class="vt-pismo vt-pismo--caka" id="vtis-<?php echo (int) $kid; ?>">
					<?php echo $pecat; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="vt-znacka"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><?php esc_html_e( 'čaka na odobritev', 'car-modrosti' ); ?></p>
					<p class="vt-besedilo"><?php echo $besedilo( $k->comment_content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<p class="vt-podpis"><?php echo $podpis( $k ); // phpcs:ignore WordPress.Security.EscapeOutput ?> · <?php echo $danes ? esc_html__( 'danes', 'car-modrosti' ) : esc_html( get_comment_date( 'j. n. Y', $k ) ); ?></p>
				</article>
				<p class="vt-opis"><?php esc_html_e( 'To pismo vidite samo vi. Drugi ga bodo videli, ko ga odobrimo.', 'car-modrosti' ); ?></p>
				<div class="vt-ukrepi">
					<details class="vt-uredi">
						<summary><?php esc_html_e( 'Uredi', 'car-modrosti' ); ?></summary>
						<form class="vt-karta vt-obrazec vt-obrazec--uredi" method="post" action="<?php echo esc_url( $akcija ); ?>">
							<input type="hidden" name="action" value="car_vtis_uredi">
							<input type="hidden" name="v" value="pismo">
							<?php echo $skrito; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php echo $polja( 'vtis-' . $kid, $v, false ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<button class="vt-gumb" type="submit"><?php esc_html_e( 'Shrani spremembe', 'car-modrosti' ); ?></button>
						</form>
					</details>
					<form class="vt-umakni" method="post" action="<?php echo esc_url( $akcija ); ?>" data-vprasanje="<?php esc_attr_e( 'Res želite umakniti to pismo?', 'car-modrosti' ); ?>">
						<input type="hidden" name="action" value="car_vtis_umakni">
						<?php echo $skrito; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<button type="submit"><?php esc_html_e( 'Umakni', 'car-modrosti' ); ?></button>
					</form>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( $skupaj ) : ?>
			<p class="vt-stevec">
				<?php echo esc_html( car_vtisi_pisem( $skupaj ) . ' ' . __( 'v skrinjici', 'car-modrosti' ) ); ?>
				<?php if ( $stran < $strani ) : ?>
					· <a href="<?php echo esc_url( $url_strani( $stran + 1 ) ); ?>" data-vt-listaj><?php esc_html_e( 'odpri naslednja', 'car-modrosti' ); ?> <span aria-hidden="true">›</span></a>
				<?php elseif ( $strani > 1 ) : ?>
					· <a href="<?php echo esc_url( $url_strani( 1 ) ); ?>" data-vt-listaj><span aria-hidden="true">‹</span> <?php esc_html_e( 'nazaj na najnovejša', 'car-modrosti' ); ?></a>
				<?php endif; ?>
			</p>
			<ol class="vt-pisma" tabindex="-1" aria-label="<?php echo esc_attr( $obseg ); ?>">
				<?php foreach ( $pisma as $i => $k ) : ?>
					<li class="vt-pismo" style="--r:<?php echo (int) $koti[ $i % count( $koti ) ]; ?>">
						<?php echo $pecat; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<p class="vt-besedilo"><?php echo $besedilo( $k->comment_content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<p class="vt-podpis"><?php echo $podpis( $k ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php if ( isset( $odg[ (int) $k->comment_ID ] ) ) : ?>
							<p class="vt-odgovor"><span><?php esc_html_e( 'Odgovor Čar modrosti', 'car-modrosti' ); ?></span><?php echo $besedilo( $odg[ (int) $k->comment_ID ]->comment_content ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php echo $skrinja( true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php if ( $strani > 1 ) : ?>
				<nav class="vt-listaj" aria-label="<?php esc_attr_e( 'Listanje po pismih', 'car-modrosti' ); ?>">
					<?php if ( $stran > 1 ) : ?>
						<a class="vt-disk" href="<?php echo esc_url( $url_strani( $stran - 1 ) ); ?>" data-vt-listaj aria-label="<?php esc_attr_e( 'Novejša pisma', 'car-modrosti' ); ?>"><?php echo $puscica( 'l' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php else : ?>
						<span class="vt-disk is-off" aria-hidden="true"><?php echo $puscica( 'l' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="vt-listaj-stran"><?php echo esc_html( lcfirst( $obseg ) ); ?></span>
					<?php if ( $stran < $strani ) : ?>
						<a class="vt-disk" href="<?php echo esc_url( $url_strani( $stran + 1 ) ); ?>" data-vt-listaj aria-label="<?php esc_attr_e( 'Odpri več pisem', 'car-modrosti' ); ?>"><?php echo $puscica( 'd' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php else : ?>
						<span class="vt-disk is-off" aria-hidden="true"><?php echo $puscica( 'd' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
			<p class="vt-najava screen-reader-text" aria-live="polite"></p>
		<?php elseif ( $moja ) : ?>
			<?php echo $skrinja(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="vt-opis vt-sredina"><?php esc_html_e( 'Drugih pisem še ni – vaše bo prvo v skrinjici.', 'car-modrosti' ); ?></p>
		<?php else : ?>
			<div class="vt-prazna">
				<?php echo $skrinja(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h3 class="vt-naslov"><?php esc_html_e( 'Skrinjica je še prazna.', 'car-modrosti' ); ?></h3>
				<p class="vt-opis"><?php esc_html_e( 'Bodite prvi, ki vanjo položi pismo.', 'car-modrosti' ); ?></p>
				<?php if ( 'poslan' !== $stanje ) : ?>
					<a class="vt-gumb" href="#vtis-besedilo"><?php esc_html_e( 'Pusti prvi vtis', 'car-modrosti' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

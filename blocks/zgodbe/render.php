<?php
/**
 * Zgodbe – knjiga in kažipot kategorij (dizajn »Ozadje 1 · Zlati sij«).
 *
 * Namizje: kažipot levo, odprta knjiga (dve strani) desno.
 * Tablica / telefon: kažipot je predal »Kazalo«; na telefonu knjiga kaže po eno stran.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$podatki    = car_zgodbe_knjige();
$knjige     = $podatki['knjige'];
$kategorije = $podatki['kategorije'];
$nadrejena  = $podatki['nadrejena'];
$naslov     = $nadrejena ? $nadrejena->name : __( 'Zgodbe', 'car-modrosti' );
$ime_strani = get_bloginfo( 'name' ) ?: 'Čar modrosti';

// Usnjene platnice knjig kategorij (po vrstnem redu kategorij).
$usnja = array(
	array( '#5B5A8C', '#3E3D6B', '#262547' ), // vijolično modra
	array( '#8E3B3B', '#6B2626', '#461616' ), // bordo
	array( '#5E7A44', '#44602F', '#2C421D' ), // gozdno zelena
	array( '#3D5277', '#283B5C', '#18253D' ), // polnočno modra
	array( '#93673D', '#6E4A28', '#4A2F18' ), // rjavo usnje
	array( '#7A6A3A', '#5B4E28', '#3B321A' ), // olivno
);

$zrno = '<svg class="grain" aria-hidden="true" focusable="false"><rect width="100%" height="100%" filter="url(#zgrain)"/></svg>';

/**
 * Ena stran (ploskev) knjige.
 */
$stran = static function ( array $s, int $n, string $stran_lr ) use ( $zrno ): string {
	$oznake = array(
		'misel'  => ! empty( $s['dnevna'] ) ? __( 'Misel dneva', 'car-modrosti' ) : '',
		'kazalo' => __( 'Kazalo', 'car-modrosti' ),
	);
	return sprintf(
		'<div class="pg %1$s" data-stran="%2$d"%3$s%4$s>%5$s%6$s<span class="folio" aria-hidden="true">%2$d</span></div>',
		$stran_lr,
		$n,
		empty( $s['kat'] ) ? '' : ' data-kat="' . (int) $s['kat']->term_id . '"',
		empty( $oznake[ $s['tip'] ] ) ? '' : ' data-oznaka="' . esc_attr( $oznake[ $s['tip'] ] ) . '"',
		$zrno,
		car_zgodbe_stran_html( $s, $n )
	);
};

$kot = '<svg class="cn %s" viewBox="0 0 60 60" aria-hidden="true" focusable="false"><path d="M4 56V22C4 11 11 4 22 4h34" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12 48V26c0-8 6-14 14-14h22" fill="none" stroke="currentColor" stroke-width="1"/><path d="M20 20c6 2 8 6 6 12-6-2-8-6-6-12Z" fill="currentColor"/><circle cx="9" cy="9" r="2.4" fill="currentColor"/></svg>';
$koti = sprintf( $kot, 'tl' ) . sprintf( $kot, 'tr' ) . sprintf( $kot, 'bl' ) . sprintf( $kot, 'br' );

/**
 * Sprednja platnica: glavna knjiga ima ilustracijo, knjige kategorij usnje z vtisnjenim naslovom.
 */
$platnica = static function ( array $knjiga, string $razred = '' ) use ( $koti, $ime_strani ): string {
	$gumb = '<button type="button" class="obtn" data-stanje="1">' . esc_html__( 'Odpri knjigo', 'car-modrosti' ) . '</button>';
	if ( empty( $knjiga['kat'] ) ) {
		return '<div class="cv front ' . esc_attr( $razred ) . '" role="img" aria-label="' . esc_attr__( 'Platnica: Čar modrosti – Prostor, kjer domišljija dobi krila.', 'car-modrosti' ) . '">'
			. '<div class="cvg" aria-hidden="true"></div>' . $gumb . '</div>';
	}
	/* translators: %s: ime kategorije */
	$opis = sprintf( __( 'Platnica knjige %s', 'car-modrosti' ), $knjiga['naslov'] );
	return '<div class="cv usnje ' . esc_attr( $razred ) . '" role="img" aria-label="' . esc_attr( $opis ) . '"><div class="frame"></div>' . $koti
		. '<div class="cvin"><p class="cvs">' . esc_html( $ime_strani ) . '</p>'
		. '<div class="emb">' . car_zgodbe_vinjeta( $knjiga['kat'], 0, 84 ) . '</div>'
		. '<p class="cvt">' . esc_html( $knjiga['naslov'] ) . '</p>'
		. '<svg class="orn" viewBox="0 0 200 20" aria-hidden="true" focusable="false"><path d="M2 10h70M128 10h70" stroke="currentColor" stroke-width="1"/><path d="M100 3c-7 0-10 7-16 7 6 0 9 7 16 7s10-7 16-7c-6 0-9-7-16-7Z" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>'
		. '</div>' . $gumb . '</div>';
};

$zadnja = '<div class="cv back" role="img" aria-label="' . esc_attr__( 'Zadnja platnica', 'car-modrosti' ) . '"><div class="frame"></div>' . $koti
	. '<div class="cvin"><div class="emb"><svg class="ic" width="70" height="70" viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="40" cy="40" r="34"/><path d="M40 70V44M40 52l-10-8M40 48l11-9M40 44c-12 0-20-6-20-14 0-7 6-11 11-10 2-6 6-9 9-9s7 3 9 9c5-1 11 3 11 10 0 8-8 14-20 14Z"/></svg></div>'
	. '<p class="cvs">' . esc_html( $ime_strani ) . '</p></div></div>';

$puscice = static function (): string {
	return '<div class="zg-nav"><button type="button" class="nb pv" aria-label="' . esc_attr__( 'Prejšnja stran', 'car-modrosti' ) . '">‹</button>'
		. '<span class="pgi" aria-live="polite"></span>'
		. '<button type="button" class="nb nx" aria-label="' . esc_attr__( 'Naslednja stran', 'car-modrosti' ) . '">›</button></div>';
};

$wrapper = get_block_wrapper_attributes( array( 'class' => 'zg' ) );
?>
<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-label="<?php echo esc_attr( $naslov ); ?>">
	<svg width="0" height="0" class="zg-defs" aria-hidden="true" focusable="false"><filter id="zgrain"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 .38  0 0 0 0 .26  0 0 0 0 .12  0 0 0 .7 0"/></filter></svg>
	<div class="zg-bg" aria-hidden="true"></div>
	<div class="zg-shade" aria-hidden="true"></div>

	<div class="zg-vrsta">
		<h1 class="zg-h1"><?php echo esc_html( $naslov ); ?></h1>
		<div class="zg-orodja">
			<button type="button" class="zg-kazalo-gumb" aria-controls="zg-kazipot" aria-expanded="false"><?php esc_html_e( 'Kazalo', 'car-modrosti' ); ?></button>
		</div>
	</div>

	<nav class="zg-kp" id="zg-kazipot" aria-label="<?php esc_attr_e( 'Kategorije zgodb', 'car-modrosti' ); ?>">
		<button type="button" class="zg-zapri" aria-label="<?php esc_attr_e( 'Zapri kazalo', 'car-modrosti' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#3B3A1E" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5 5 19"/></svg></button>
		<?php echo car_modrosti_kazipot_defs( 'zg', 'sij' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="zg-kp-in">
			<div class="kp-log" aria-hidden="true"></div>
			<div class="zg-vrh-n"><?php echo car_modrosti_kazipot_vrh( $naslov, '', 'zg', 'sij', 'h1' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="zg-vrh-m"><?php echo car_modrosti_kazipot_vrh( __( 'Kazalo', 'car-modrosti' ), '', 'zg', 'sij' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php if ( $kategorije ) : ?>
				<ul class="kp-list" role="list"><?php echo car_zgodbe_tablice( $kategorije, 'zg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
			<?php elseif ( current_user_can( 'manage_categories' ) ) : ?>
				<p class="zg-prazno"><?php esc_html_e( 'Ustvari kategorijo »Zgodbe« (slug zgodbe) in ji dodaj podkategorije.', 'car-modrosti' ); ?></p>
			<?php endif; ?>
		</div>
	</nav>
	<div class="zg-zavesa" hidden></div>

	<div class="zg-oder">
		<?php foreach ( $knjige as $id => $knjiga ) : ?>
			<?php
			$strani    = $knjiga['strani'];
			$st_strani = count( $strani );
			$slog      = '';
			if ( ! empty( $knjiga['kat'] ) ) {
				$u    = $usnja[ (int) $knjiga['barva'] % count( $usnja ) ];
				$slog = sprintf( ' style="--cover: radial-gradient(ellipse at 45%% 35%%, %1$s 0%%, %2$s 60%%, %3$s 100%%)"', $u[0], $u[1], $u[2] );
			}

			// Namizje: ploskve v parih (sprednja, zadnja stran lista).
			$ploskve = array( $platnica( $knjiga ) );
			foreach ( $strani as $i => $s ) {
				$ploskve[] = $stran( $s, $i + 1, 0 === $i % 2 ? 'L' : 'R' );
			}
			if ( 0 !== $st_strani % 2 ) {
				$ploskve[] = '<div class="pg R prazna">' . $zrno . car_zgodbe_stran_html( array( 'tip' => 'konec' ), 0 ) . '</div>';
			}
			$ploskve[] = $zadnja;
			$listi     = array_chunk( $ploskve, 2 );
			?>
		<div class="zg-set" data-knjiga="<?php echo esc_attr( $id ); ?>" data-naslov="<?php echo esc_attr( $knjiga['naslov'] ); ?>"<?php echo $slog; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo 'vse' === $id ? '' : ' hidden'; ?>>
			<div class="zg-knjiga zg-dve" data-nacin="dve" data-w="960" data-h="620">
				<div class="zg-okvir">
					<div class="bkw">
						<div class="bk">
							<div class="stage">
								<div class="blk bl"></div><div class="blk br"></div>
								<?php foreach ( $listi as $i => $list ) : ?>
									<div class="sh" data-list="<?php echo (int) $i; ?>">
										<div class="fc"><?php echo $list[0]; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
										<div class="bc"><?php echo $list[1] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</div>
				<?php echo $puscice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>

			<div class="zg-knjiga zg-ena" data-nacin="ena" data-w="340" data-h="540">
				<div class="zg-okvir">
					<div class="mbk">
						<div class="mblk"></div>
						<div class="ms"><?php echo $platnica( $knjiga, 'm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						<?php foreach ( $strani as $i => $s ) : ?>
							<div class="ms"><?php echo $stran( $s, $i + 1, 'R' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php echo $puscice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</section>

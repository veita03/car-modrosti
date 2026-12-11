<?php
/**
 * Stran projekta (dizajn »7 · Stran projekta« z videom s poglavji in koraki s fotografijami).
 *
 * @package car-modrosti
 *
 * @var array    $attributes Atributi bloka.
 * @var WP_Block $block      Blok.
 */

defined( 'ABSPATH' ) || exit;

$id = (int) ( $block->context['postId'] ?? 0 );
if ( ! $id || 'car_projekt' !== get_post_type( $id ) ) {
	$id = (int) get_the_ID();
}
if ( ! $id || 'car_projekt' !== get_post_type( $id ) ) {
	return;
}

$p      = car_ustvarjanje_projekt( $id );
$naslov = get_the_title( $id );
$oznaka = car_ustvarjanje_oznaka( $p );
$slika  = car_ustvarjanje_slika( (int) get_post_thumbnail_id( $id ), 'large', $naslov, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 900px) 460px, 92vw' ) );
$video  = $p['video'];
$lead   = has_excerpt( $id ) ? get_the_excerpt( $id ) : '';

$vsebina = car_ustvarjanje_vsebina( $id );

// Povezave: komplet v Trgovinici, delavnica v Dogodkih, predloga za tisk.
$povezave = array();
if ( $p['izdelek'] && function_exists( 'wc_get_product' ) ) {
	$izdelek = wc_get_product( $p['izdelek'] );
	if ( $izdelek && 'publish' === $izdelek->get_status() && $izdelek->is_visible() ) {
		$cena       = wp_strip_all_tags( html_entity_decode( wc_price( (float) wc_get_price_to_display( $izdelek ) ), ENT_QUOTES, 'UTF-8' ) );
		$povezave[] = array(
			'url'    => get_permalink( $izdelek->get_id() ),
			'ikona'  => 'trgovina',
			'naslov' => __( 'Ustvarjalni komplet', 'car-modrosti' ),
			'opis'   => $izdelek->get_name() . ' · ' . $cena,
			'atr'    => '',
		);
	}
}
if ( $p['dogodek'] && post_type_exists( 'car_dogodek' ) && 'car_dogodek' === get_post_type( $p['dogodek'] ) && 'publish' === get_post_status( $p['dogodek'] ) ) {
	$opis = get_the_title( $p['dogodek'] );
	if ( function_exists( 'car_dogodki_podatki' ) && function_exists( 'car_dogodki_kratki_datum' ) ) {
		$e = car_dogodki_podatki( $p['dogodek'] );
		if ( $e && empty( $e['mimo'] ) ) {
			$opis .= ' · ' . car_dogodki_kratki_datum( $e['zacetek'] );
		}
	}
	$povezave[] = array(
		'url'    => get_permalink( $p['dogodek'] ),
		'ikona'  => 'koledar',
		'naslov' => __( 'Delavnica v živo', 'car-modrosti' ),
		'opis'   => $opis,
		'atr'    => '',
	);
}
if ( $p['predloga'] && 'attachment' === get_post_type( $p['predloga'] ) ) {
	$datoteka = get_attached_file( $p['predloga'] );
	$velikost = $datoteka && file_exists( $datoteka ) ? size_format( (int) filesize( $datoteka ), 0 ) : '';
	$vrsta    = strtoupper( (string) wp_check_filetype( (string) $datoteka )['ext'] );
	$povezave[] = array(
		'url'    => wp_get_attachment_url( $p['predloga'] ),
		'ikona'  => 'prenos',
		'naslov' => __( 'Predloga za tisk', 'car-modrosti' ),
		'opis'   => trim( ( $vrsta ?: 'PDF' ) . ( $velikost ? ' · ' . $velikost : '' ) ),
		'atr'    => ' download',
	);
}

$wrapper = get_block_wrapper_attributes( array( 'class' => 'us-projekt' ) );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput -- WP ubeži. ?>>

	<section class="us-uvod" aria-label="<?php esc_attr_e( 'O projektu', 'car-modrosti' ); ?>">
		<div class="us-foto us-uvod-foto<?php echo $slika['izrez'] ? ' is-izrez' : ''; ?>"><?php echo $slika['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image ubeži atribute. ?></div>
		<div class="us-uvod-besedilo">
			<?php if ( $oznaka ) : ?>
				<p class="us-mk"><?php echo esc_html( $oznaka ); ?></p>
			<?php endif; ?>
			<?php if ( $lead ) : ?>
				<p class="us-lead"><?php echo esc_html( $lead ); ?></p>
			<?php endif; ?>
			<dl class="us-podatki">
				<?php if ( $p['zahtevnost'] ) : ?>
					<div class="us-podatek"><dt><?php esc_html_e( 'Zahtevnost', 'car-modrosti' ); ?></dt><dd><?php echo car_ustvarjanje_listki( $p['zahtevnost'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( car_ustvarjanje_zahtevnosti()[ $p['zahtevnost'] ] ); ?></span></dd></div>
				<?php endif; ?>
				<?php if ( $p['cas'] ) : ?>
					<div class="us-podatek"><dt><?php esc_html_e( 'Čas', 'car-modrosti' ); ?></dt><dd><?php echo car_ustvarjanje_ikona( 'cas', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( car_ustvarjanje_minute( $p['cas'] ) ); ?></span></dd></div>
				<?php endif; ?>
				<?php if ( $p['starost_t'] ) : ?>
					<div class="us-podatek"><dt><?php esc_html_e( 'Starost', 'car-modrosti' ); ?></dt><dd><?php echo car_ustvarjanje_ikona( 'starost', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $p['starost_t'] ); ?></span></dd></div>
				<?php endif; ?>
				<?php if ( $p['koraki'] ) : ?>
					<div class="us-podatek"><dt><?php esc_html_e( 'Koraki', 'car-modrosti' ); ?></dt><dd><?php echo car_ustvarjanje_ikona( 'koraki', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( (string) count( $p['koraki'] ) ); ?></span></dd></div>
				<?php endif; ?>
			</dl>
			<p class="us-gumbi">
				<?php if ( $video || $p['poglavja'] ) : ?>
					<a class="us-gumb" href="#us-video"><?php echo car_ustvarjanje_ikona( 'video', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Video vodnik', 'car-modrosti' ); ?></a>
				<?php endif; ?>
				<?php if ( $p['koraki'] ) : ?>
					<a class="us-gumb us-gumb-pol" href="#us-koraki"><?php esc_html_e( 'Začni s koraki', 'car-modrosti' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	</section>

	<?php if ( '' !== trim( wp_strip_all_tags( $vsebina ) ) ) : ?>
		<div class="us-vsebina"><?php echo $vsebina; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content. ?></div>
	<?php endif; ?>

	<?php if ( $video || $p['poglavja'] ) : ?>
		<section class="us-video" id="us-video" aria-labelledby="us-video-naslov"<?php echo $video && in_array( $video['vrsta'], array( 'youtube', 'vimeo', 'datoteka' ), true ) ? ' data-us-video="' . esc_attr( $video['vrsta'] ) . '"' : ''; ?>>
			<h2 class="us-h2" id="us-video-naslov"><?php esc_html_e( 'Video vodnik', 'car-modrosti' ); ?></h2>
			<div class="us-video-mreza<?php echo $p['poglavja'] ? '' : ' is-brez-poglavij'; ?>">
				<?php if ( $video && in_array( $video['vrsta'], array( 'youtube', 'vimeo' ), true ) ) : ?>
					<div class="us-predvajalnik">
						<iframe src="<?php echo esc_url( $video['src'] ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: naslov projekta */ __( 'Video: %s', 'car-modrosti' ), $naslov ) ); ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
					</div>
				<?php elseif ( $video && 'datoteka' === $video['vrsta'] ) : ?>
					<div class="us-predvajalnik">
						<video controls playsinline preload="metadata" src="<?php echo esc_url( $video['src'] ); ?>"<?php echo has_post_thumbnail( $id ) ? ' poster="' . esc_url( (string) get_the_post_thumbnail_url( $id, 'large' ) ) . '"' : ''; ?>>
							<a href="<?php echo esc_url( $video['src'] ); ?>"><?php esc_html_e( 'Prenesi video', 'car-modrosti' ); ?></a>
						</video>
					</div>
				<?php else : ?>
					<div class="us-predvajalnik is-prazen">
						<span class="us-predvajalnik-slika" aria-hidden="true"><?php echo car_ustvarjanje_slika( (int) get_post_thumbnail_id( $id ), 'medium_large' )['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="us-disk us-disk-velik" aria-hidden="true"><?php echo car_ustvarjanje_ikona( 'predvajaj', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<p class="us-predvajalnik-opomba">
							<?php if ( $video ) : ?>
								<a href="<?php echo esc_url( $video['url'] ); ?>" rel="noopener" target="_blank"><?php esc_html_e( 'Odpri video v novem oknu', 'car-modrosti' ); ?></a>
							<?php else : ?>
								<?php esc_html_e( 'Video vodnik pripravljamo. Do takrat vas skozi projekt vodijo koraki spodaj.', 'car-modrosti' ); ?>
							<?php endif; ?>
						</p>
					</div>
				<?php endif; ?>

				<?php if ( $p['poglavja'] ) : ?>
					<div class="us-poglavja-okvir">
						<p class="us-mk" id="us-poglavja-naslov"><?php esc_html_e( 'Poglavja', 'car-modrosti' ); ?></p>
						<ol class="us-poglavja" role="list" aria-labelledby="us-poglavja-naslov">
							<?php
							$aktiven = $video && 'povezava' !== $video['vrsta'];
							foreach ( $p['poglavja'] as $i => $pog ) :
								$besedilo = ( $i + 1 ) . ' · ' . $pog['naslov'];
								?>
								<li>
									<?php if ( $aktiven ) : ?>
										<a class="us-deska us-poglavje" href="<?php echo esc_url( car_ustvarjanje_video_na_cas( $video, $pog['s'] ) ); ?>" data-cas="<?php echo esc_attr( (string) $pog['s'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: naslov poglavja, 2: čas */ __( 'Poglavje %1$s, %2$s', 'car-modrosti' ), $besedilo, car_ustvarjanje_cas_zapis( $pog['s'] ) ) ); ?>"><span><?php echo esc_html( $besedilo ); ?></span></a>
									<?php else : ?>
										<span class="us-deska us-poglavje is-mirno"><span><?php echo esc_html( $besedilo ); ?></span></span>
									<?php endif; ?>
									<?php if ( $aktiven ) : ?>
										<span class="us-poglavje-cas" aria-hidden="true"><?php echo esc_html( car_ustvarjanje_cas_zapis( $pog['s'] ) ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $p['potrebujes'] || $povezave ) : ?>
		<div class="us-sredina<?php echo $p['potrebujes'] && $povezave ? '' : ' is-en'; ?>">
			<?php if ( $p['potrebujes'] ) : ?>
				<section class="us-potrebujes" aria-labelledby="us-potrebujes-naslov" data-us-seznam="<?php echo esc_attr( (string) $id ); ?>">
					<h2 class="us-h2" id="us-potrebujes-naslov"><?php esc_html_e( 'Potrebuješ', 'car-modrosti' ); ?></h2>
					<p class="us-namig-mali"><?php esc_html_e( 'Odkljukaj, kar že imaš pripravljeno.', 'car-modrosti' ); ?></p>
					<ul class="us-pripomocki" role="list">
						<?php foreach ( $p['potrebujes'] as $i => $stvar ) : ?>
							<li><label><input type="checkbox" value="<?php echo esc_attr( (string) $i ); ?>"><span><?php echo esc_html( $stvar ); ?></span></label></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
			<?php if ( $povezave ) : ?>
				<aside class="us-povezave" aria-label="<?php esc_attr_e( 'Komplet, delavnica in predloga', 'car-modrosti' ); ?>">
					<?php foreach ( $povezave as $pv ) : ?>
						<a class="us-povez" href="<?php echo esc_url( $pv['url'] ); ?>"<?php echo $pv['atr']; // phpcs:ignore WordPress.Security.EscapeOutput -- statičen atribut. ?>>
							<span class="us-disk"><?php echo car_ustvarjanje_ikona( $pv['ikona'], 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<span class="us-povez-besedilo"><strong><?php echo esc_html( $pv['naslov'] ); ?></strong><span><?php echo esc_html( $pv['opis'] ); ?></span></span>
						</a>
					<?php endforeach; ?>
				</aside>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $p['koraki'] ) : ?>
		<section class="us-koraki" id="us-koraki" aria-labelledby="us-koraki-naslov">
			<h2 class="us-h2" id="us-koraki-naslov"><?php esc_html_e( 'Korak za korakom', 'car-modrosti' ); ?></h2>
			<ol class="us-koraki-seznam" role="list">
				<?php
				$skupaj = count( $p['koraki'] );
				foreach ( $p['koraki'] as $i => $k ) :
					$st = $i + 1;
					?>
					<li class="us-korak<?php echo $k['slika'] ? ' ima-sliko' : ''; ?>">
						<?php if ( $k['slika'] ) : ?>
							<?php $ks = car_ustvarjanje_slika( $k['slika'], 'medium_large', $k['naslov'], array( 'sizes' => '(min-width: 760px) 300px, 90vw' ) ); ?>
							<div class="us-korak-foto">
								<div class="us-foto<?php echo $ks['izrez'] ? ' is-izrez' : ''; ?>"><?php echo $ks['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
								<span class="us-st us-disk is-on" aria-hidden="true"><?php echo esc_html( (string) $st ); ?></span>
							</div>
						<?php else : ?>
							<span class="us-st us-disk" aria-hidden="true"><?php echo esc_html( (string) $st ); ?></span>
						<?php endif; ?>
						<div class="us-korak-besedilo">
							<p class="us-korak-st"><?php echo esc_html( sprintf( /* translators: 1: korak, 2: vseh */ __( 'Korak %1$d od %2$d', 'car-modrosti' ), $st, $skupaj ) ); ?></p>
							<?php if ( $k['naslov'] ) : ?>
								<h3 class="us-korak-naslov"><?php echo esc_html( $k['naslov'] ); ?></h3>
							<?php endif; ?>
							<?php if ( $k['besedilo'] ) : ?>
								<?php echo wp_kses_post( wpautop( esc_html( $k['besedilo'] ) ) ); ?>
							<?php endif; ?>
							<?php if ( $k['namig'] ) : ?>
								<p class="us-namig"><?php echo car_ustvarjanje_ikona( 'namig', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><strong><?php esc_html_e( 'Namig:', 'car-modrosti' ); ?></strong> <?php echo esc_html( $k['namig'] ); ?></span></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<p class="us-nazaj">
		<a class="us-deska us-deska-velika" href="<?php echo esc_url( car_ustvarjanje_url() ); ?>"><?php echo car_ustvarjanje_ikona( 'nazaj', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Vsi projekti', 'car-modrosti' ); ?></a>
	</p>
</div>

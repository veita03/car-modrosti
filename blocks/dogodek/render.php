<?php
/**
 * Podrobnosti dogodka (»Mesec na jasi« – zaslon »Podrobnosti«).
 *
 * Ilustracija na jasi, vrsta in datum, naslov, opis, podatki (ura, kraj,
 * starost, cena, prosta mesta), »Dodaj v moj koledar« (.ics) ter vrstica
 * s ceno in gumbom »Prijava«, ki na telefonu ostane pritrjena na dnu.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$post_id = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_queried_object_id();
$e       = car_dogodki_podatki( $post_id );
if ( ! $e ) {
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<p class="dg-prazno">' . esc_html__( 'Dogodek nima vpisanega začetka (polje »Začetek« v podatkih o dogodku).', 'car-modrosti' ) . '</p>';
	}
	return;
}

$vrste    = car_dogodki_vrste();
$z        = $e['zacetek'];
$k        = $e['konec'];
$nazaj    = get_page_by_path( 'dogodki' ) ? get_permalink( get_page_by_path( 'dogodki' ) ) : home_url( '/dogodki/' );
$istidan  = $k && $k->format( 'Y-m-d' ) === $z->format( 'Y-m-d' );
$ura      = car_dogodki_ura( $z ) . ( $istidan ? ' – ' . car_dogodki_ura( $k ) : '' );
$cena     = car_dogodki_cena( $e );
$cena_vse = $cena . ( '' !== $e['cena_opomba'] ? ' · ' . $e['cena_opomba'] : '' );

$vsebina = apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- jedrni filter.

if ( has_post_thumbnail( $post_id ) ) {
	$slika = get_the_post_thumbnail(
		$post_id,
		'medium_large',
		array(
			'class'         => 'dg-hero-slika',
			'alt'           => '',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'sizes'         => '(min-width: 880px) 420px, 80vw',
		)
	);
} else {
	$slika = car_dogodki_znak( $e['vrsta'], 'dg-hero-znak' );
}

/* Prijava: povezava ima prednost pred e-pošto. */
$prijava = '';
if ( ! $e['mimo'] ) {
	if ( '' !== $e['prijava_url'] ) {
		$prijava = '<a class="dg-gumb" href="' . esc_url( $e['prijava_url'] ) . '" rel="noopener">' . esc_html__( 'Prijava', 'car-modrosti' ) . '</a>';
	} elseif ( '' !== $e['prijava_eposta'] && is_email( $e['prijava_eposta'] ) ) {
		/* translators: %s: naslov dogodka */
		$zadeva  = sprintf( __( 'Prijava: %s', 'car-modrosti' ), wp_strip_all_tags( $e['naslov'] ) . ' (' . car_dogodki_kratki_datum( $z ) . ')' );
		$prijava = '<a class="dg-gumb" href="' . esc_url( 'mailto:' . $e['prijava_eposta'] . '?subject=' . rawurlencode( $zadeva ) ) . '">' . esc_html__( 'Prijava', 'car-modrosti' ) . '</a>';
	}
}
if ( $e['mimo'] ) {
	$stanje = __( 'Dogodek je že minil.', 'car-modrosti' );
} elseif ( '' !== $e['mesta'] && $prijava ) {
	/* translators: %s: prosta mesta, npr. »4 od 12« */
	$stanje = sprintf( __( 'Prosta mesta: %s', 'car-modrosti' ), $e['mesta'] );
} elseif ( ! $prijava ) {
	$stanje = __( 'Prijava ni potrebna – pridite!', 'car-modrosti' );
} elseif ( '' === $e['prijava_url'] ) {
	$stanje = __( 'Prijava po e-pošti', 'car-modrosti' );
} else {
	$stanje = '';
}

$wrapper = get_block_wrapper_attributes( array( 'class' => 'dg-podrobno' . ( $e['mimo'] ? ' je-mimo' : '' ) ) );
?>
<article <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-labelledby="dg-podrobno-naslov">
	<div class="dg-hero">
		<a class="dg-disk dg-nazaj" href="<?php echo esc_url( $nazaj ); ?>" aria-label="<?php esc_attr_e( 'Nazaj na dogodke', 'car-modrosti' ); ?>"><?php echo car_dogodki_puscica( 'l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php echo $slika; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<div class="dg-podrobno-telo">
		<div class="dg-podrobno-glavno">
			<p class="dg-podrobno-vrsta">
				<?php echo car_dogodki_znak( $e['vrsta'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span><?php echo esc_html( $vrste[ $e['vrsta'] ]['oznaka'] . ' · ' . car_dogodki_kratki_datum( $z ) ); ?></span>
				<?php if ( $e['mimo'] ) : ?>
					<span class="dg-znacka"><?php esc_html_e( 'pretekli', 'car-modrosti' ); ?></span>
				<?php endif; ?>
			</p>
			<h1 class="dg-podrobno-naslov" id="dg-podrobno-naslov"><?php echo esc_html( $e['naslov'] ); ?></h1>
			<div class="dg-opis"><?php echo $vsebina; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vsebina objave (the_content). ?></div>
		</div>

		<div class="dg-podrobno-stran">
			<dl class="dg-podatki">
				<dt><?php esc_html_e( 'Datum', 'car-modrosti' ); ?></dt>
				<dd>
					<?php
					echo esc_html( car_dogodki_dolgi_datum( $z ) );
					if ( $k && ! $istidan ) {
						echo ' – ' . esc_html( car_dogodki_dolgi_datum( $k ) );
					}
					?>
				</dd>
				<dt><?php esc_html_e( 'Ura', 'car-modrosti' ); ?></dt>
				<dd><?php echo esc_html( $ura ); ?></dd>
				<?php if ( '' !== $e['kraj'] ) : ?>
					<dt><?php esc_html_e( 'Kraj', 'car-modrosti' ); ?></dt>
					<dd><?php echo esc_html( $e['kraj'] ); ?></dd>
				<?php endif; ?>
				<?php if ( '' !== $e['starost'] ) : ?>
					<dt><?php esc_html_e( 'Starost', 'car-modrosti' ); ?></dt>
					<dd><?php echo esc_html( $e['starost'] ); ?></dd>
				<?php endif; ?>
				<dt><?php esc_html_e( 'Cena', 'car-modrosti' ); ?></dt>
				<dd><?php echo esc_html( $cena_vse ); ?></dd>
				<?php if ( '' !== $e['mesta'] && ! $e['mimo'] ) : ?>
					<dt><?php esc_html_e( 'Prosta mesta', 'car-modrosti' ); ?></dt>
					<dd><?php echo esc_html( $e['mesta'] ); ?></dd>
				<?php endif; ?>
			</dl>
			<?php if ( ! $e['mimo'] ) : ?>
				<a class="dg-ical" href="<?php echo esc_url( add_query_arg( 'ical', '1', $e['url'] ) ); ?>" rel="nofollow" download>
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/></svg>
					<?php esc_html_e( 'Dodaj v moj koledar', 'car-modrosti' ); ?>
				</a>
			<?php endif; ?>
		</div>

		<div class="dg-prijava">
			<div class="dg-prijava-besedilo">
				<p class="dg-prijava-cena"><?php echo esc_html( ucfirst( $cena ) ); ?></p>
				<?php if ( '' !== $stanje ) : ?>
					<p class="dg-prijava-stanje"><?php echo esc_html( $stanje ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $prijava ) : ?>
				<?php echo $prijava; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php elseif ( $e['mimo'] ) : ?>
				<a class="dg-gumb dg-gumb--svetel" href="<?php echo esc_url( $nazaj ); ?>"><?php esc_html_e( 'Prihajajoči dogodki', 'car-modrosti' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</article>

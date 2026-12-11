<?php
/**
 * Dogodki – »Mesec na jasi«.
 *
 * Levo mesečni koledar z znaki (metulj = delavnica, kresnica = večer,
 * list = narava, cvet = pravljica) in legendo, desno izbrani dan ter seznam
 * prihajajočih / preteklih dogodkov (preklop na deskah).
 * Vse deluje brez JS (?mesec=2027-01, ?dan=2027-01-16, ?prikaz=pretekli);
 * view.js isto naredi brez ponovnega nalaganja strani.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- samo branje parametrov prikaza.
$tz       = wp_timezone();
$zdaj     = new DateTimeImmutable( 'now', $tz );
$danes    = $zdaj->format( 'Y-m-d' );
$ta_mesec = $zdaj->setDate( (int) $zdaj->format( 'Y' ), (int) $zdaj->format( 'n' ), 1 )->setTime( 0, 0 );
$min      = $ta_mesec->modify( '-24 months' );
$max      = $ta_mesec->modify( '+24 months' );
$mesec    = $ta_mesec;

$zahteva_mesec = isset( $_GET['mesec'] ) ? sanitize_text_field( wp_unslash( $_GET['mesec'] ) ) : '';
if ( preg_match( '/^(\d{4})-(\d{2})$/', $zahteva_mesec, $ujem ) && (int) $ujem[2] >= 1 && (int) $ujem[2] <= 12 ) {
	$kandidat = $ta_mesec->setDate( (int) $ujem[1], (int) $ujem[2], 1 );
	if ( $kandidat >= $min && $kandidat <= $max ) {
		$mesec = $kandidat;
	}
}
$prej     = $mesec->modify( '-1 month' );
$naslednj = $mesec->modify( '+1 month' );
$prikaz   = isset( $_GET['prikaz'] ) && 'pretekli' === sanitize_key( wp_unslash( $_GET['prikaz'] ) ) ? 'pretekli' : 'prihajajoci';
$izbr_dan = isset( $_GET['dan'] ) ? sanitize_text_field( wp_unslash( $_GET['dan'] ) ) : '';
// phpcs:enable

$osnova = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/dogodki/' );
$vrste  = car_dogodki_vrste();

/* Dogodki prikazanega meseca, po dnevih. */
$po_dnevih = array();
foreach ( car_dogodki_poisci( $mesec->format( 'Y-m-d 00:00:00' ), $naslednj->format( 'Y-m-d 00:00:00' ), 'ASC', 100 ) as $e ) {
	$po_dnevih[ $e['zacetek']->format( 'Y-m-d' ) ][] = $e;
}
if ( ! isset( $po_dnevih[ $izbr_dan ] ) ) {
	$izbr_dan = '';
}

$prihajajoci = car_dogodki_poisci( $danes . ' 00:00:00', '', 'ASC', 12 );
$pretekli    = car_dogodki_poisci( '', $danes . ' 00:00:00', 'DESC', 12 );

$url_mesec = static fn( DateTimeInterface $m ): string => add_query_arg( 'mesec', $m->format( 'Y-m' ), $osnova );
$url_dan   = static fn( string $d ): string => add_query_arg(
	array(
		'mesec' => substr( $d, 0, 7 ),
		'dan'   => $d,
	),
	$osnova
);
$ohrani    = $mesec != $ta_mesec ? array( 'mesec' => $mesec->format( 'Y-m' ) ) : array(); // phpcs:ignore Universal.Operators.StrictComparisons -- primerjava datumov.
$url_zav   = static fn( string $z ): string => add_query_arg( 'pretekli' === $z ? array_merge( $ohrani, array( 'prikaz' => 'pretekli' ) ) : $ohrani, $osnova );

/**
 * Okrogel lesen gumb za premik meseca (ali onemogočen, ko smo na meji).
 */
$gumb_mesec = static function ( string $smer, DateTimeImmutable $cilj, bool $na_voljo ) use ( $url_mesec ): string {
	/* translators: %s: mesec in leto */
	$oznaka = sprintf( 'l' === $smer ? __( 'Prejšnji mesec: %s', 'car-modrosti' ) : __( 'Naslednji mesec: %s', 'car-modrosti' ), car_dogodki_mesec_naslov( $cilj ) );
	if ( ! $na_voljo ) {
		return '<span class="dg-disk" aria-disabled="true">' . car_dogodki_puscica( $smer ) . '</span>';
	}
	return '<a class="dg-disk" href="' . esc_url( $url_mesec( $cilj ) . '#dg-koledar' ) . '" rel="nofollow" data-dg-mesec data-dg-smer="' . esc_attr( $smer ) . '" aria-label="' . esc_attr( $oznaka ) . '">' . car_dogodki_puscica( $smer ) . '</a>';
};

/* ---------- Mreža meseca ---------- */
$prvi_dan  = (int) $mesec->format( 'N' );
$st_dni    = (int) $mesec->format( 't' );
$celice    = array_merge( array_fill( 0, $prvi_dan - 1, null ), range( 1, $st_dni ) );
$celice    = array_merge( $celice, array_fill( 0, ( 7 - count( $celice ) % 7 ) % 7, null ) );
$dni_glava = '';
for ( $i = 1; $i <= 7; $i++ ) {
	$ime        = car_dogodki_dan_ime( $i );
	$dni_glava .= '<th scope="col"><span aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $ime, 0, 1 ) ) ) . '</span><span class="dg-sr">' . esc_html( $ime ) . '</span></th>';
}

$vrstice = '';
foreach ( array_chunk( $celice, 7 ) as $teden ) {
	$vrstice .= '<tr>';
	foreach ( $teden as $st ) {
		if ( null === $st ) {
			$vrstice .= '<td></td>';
			continue;
		}
		$datum   = $mesec->setDate( (int) $mesec->format( 'Y' ), (int) $mesec->format( 'n' ), $st );
		$kljuc   = $datum->format( 'Y-m-d' );
		$razredi = array( 'dg-celica' );
		if ( $kljuc < $danes ) {
			$razredi[] = 'mimo';
		}
		if ( $kljuc === $danes ) {
			$razredi[] = 'danes';
		}
		$td_attr = $kljuc === $danes ? ' aria-current="date"' : '';

		if ( empty( $po_dnevih[ $kljuc ] ) ) {
			$vrstice .= '<td' . $td_attr . '><span class="' . esc_attr( implode( ' ', $razredi ) ) . '"><span class="dg-st">' . (int) $st . '</span></span></td>';
			continue;
		}

		$znaki  = '';
		$imena  = array();
		$videne = array();
		foreach ( $po_dnevih[ $kljuc ] as $e ) {
			$imena[] = $e['naslov'] . ' (' . $vrste[ $e['vrsta'] ]['oznaka'] . ')';
			if ( ! isset( $videne[ $e['vrsta'] ] ) ) {
				$videne[ $e['vrsta'] ] = true;
				$razredi[]             = 'ima-' . $e['vrsta'];
				$znaki                .= car_dogodki_znak( $e['vrsta'] );
			}
		}
		$izbran = $kljuc === $izbr_dan;
		if ( $izbran ) {
			$razredi[] = 'izbran';
		}
		$vrstice .= '<td' . $td_attr . '><a class="' . esc_attr( implode( ' ', $razredi ) ) . '" href="' . esc_url( $url_dan( $kljuc ) . '#dg-dan-' . $kljuc ) . '" rel="nofollow"'
			. ' data-dg-dan="' . esc_attr( $kljuc ) . '" aria-controls="dg-dan-' . esc_attr( $kljuc ) . '" aria-expanded="' . ( $izbran ? 'true' : 'false' ) . '">'
			. $znaki
			. '<span class="dg-st" aria-hidden="true">' . (int) $st . '</span>'
			. '<span class="dg-sr">' . esc_html( car_dogodki_dan_naslov( $datum ) . ': ' . implode( '; ', $imena ) ) . '</span>'
			. '</a></td>';
	}
	$vrstice .= '</tr>';
}

/* ---------- Plošče izbranih dni ---------- */
$dnevi = '';
foreach ( $po_dnevih as $kljuc => $dogodki_dne ) {
	$id     = 'dg-dan-' . $kljuc;
	$dnevi .= '<section class="dg-dan" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-n"' . ( $kljuc === $izbr_dan ? '' : ' hidden' ) . '>'
		. '<div class="dg-dan-glava">'
		. '<h3 class="dg-dan-naslov" id="' . esc_attr( $id ) . '-n" tabindex="-1">' . esc_html( car_dogodki_dan_naslov( $dogodki_dne[0]['zacetek'] ) ) . '</h3>'
		. '<a class="dg-disk dg-disk--zapri" href="' . esc_url( $url_mesec( $mesec ) . '#dg-koledar' ) . '" rel="nofollow" data-dg-zapri aria-label="' . esc_attr__( 'Zapri izbrani dan', 'car-modrosti' ) . '">'
		. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 7l10 10M17 7 7 17"/></svg></a>'
		. '</div>'
		. '<ul class="dg-seznam" role="list">' . implode( '', array_map( 'car_dogodki_kartica', $dogodki_dne ) ) . '</ul>'
		. '</section>';
}

/* ---------- Zavihka (deski) ---------- */
$zavihki = array(
	'prihajajoci' => __( 'Prihajajoči', 'car-modrosti' ),
	'pretekli'    => __( 'Pretekli', 'car-modrosti' ),
);
$deske   = '';
foreach ( $zavihki as $kljuc => $ime ) {
	$izbr    = $kljuc === $prikaz;
	$deske  .= '<a class="dg-deska' . ( $izbr ? ' izbr' : '' ) . '" role="tab" id="dg-zavihek-' . esc_attr( $kljuc ) . '" href="' . esc_url( $url_zav( $kljuc ) . '#dg-seznami' ) . '" rel="nofollow"'
		. ' aria-selected="' . ( $izbr ? 'true' : 'false' ) . '" aria-controls="dg-plosca-' . esc_attr( $kljuc ) . '" data-dg-zavihek="' . esc_attr( $kljuc ) . '">'
		. esc_html( $ime ) . '</a>';
}

/* ---------- Naslednji dogodek (telefon) ---------- */
$naslednji = '';
foreach ( $prihajajoci as $e ) {
	if ( ! $e['mimo'] ) {
		$naslednji = '<a class="dg-naslednji" href="' . esc_url( $e['url'] ) . '">'
			. car_dogodki_znak( $e['vrsta'] )
			. '<span class="dg-vsebina"><span class="dg-nadnaslov">' . esc_html__( 'Naslednji', 'car-modrosti' ) . '</span>'
			. '<span class="dg-naslov">' . esc_html( $e['naslov'] ) . '</span>'
			. '<span class="dg-meta">' . esc_html( car_dogodki_kratki_datum( $e['zacetek'] ) . ' · ' . car_dogodki_ura( $e['zacetek'] ) ) . '</span></span>'
			. '<span class="dg-puscica" aria-hidden="true">›</span></a>';
		break;
	}
}

/* ---------- Kratek seznam preteklih pod prihajajočimi ---------- */
$kratki = '';
if ( $pretekli ) {
	$kratki = '<div class="dg-pretekli-kratko"><h3 class="dg-skupina dg-skupina--siva">' . esc_html__( 'Pretekli dogodki', 'car-modrosti' ) . '</h3><ul role="list">';
	foreach ( array_slice( $pretekli, 0, 2 ) as $e ) {
		$kratki .= '<li><a href="' . esc_url( $e['url'] ) . '"><b>' . esc_html( $e['naslov'] ) . '</b>&nbsp;· ' . esc_html( car_dogodki_kratki_datum( $e['zacetek'] ) ) . '</a></li>';
	}
	$kratki .= '</ul><a class="dg-vsi" href="' . esc_url( $url_zav( 'pretekli' ) . '#dg-seznami' ) . '" rel="nofollow" data-dg-pokazi="pretekli">' . esc_html__( 'Vsi pretekli dogodki', 'car-modrosti' ) . ' <span aria-hidden="true">›</span></a></div>';
}

$st_mesec = array_sum( array_map( 'count', $po_dnevih ) );
$wrapper  = get_block_wrapper_attributes( array( 'class' => 'dg' ) );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="dg-jasa">
		<div class="dg-karta">

			<div class="dg-kol dg-kol--koledar">
				<div class="dg-koledar" id="dg-koledar" data-dg-st="<?php echo (int) $st_mesec; ?>">
					<div class="dg-mesec-nav">
						<?php echo $gumb_mesec( 'l', $prej, $prej >= $min ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<h2 class="dg-mesec" id="dg-mesec-naslov" tabindex="-1"><?php echo esc_html( car_dogodki_mesec_naslov( $mesec ) ); ?></h2>
						<?php echo $gumb_mesec( 'd', $naslednj, $naslednj <= $max ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<table class="dg-mreza">
						<caption class="dg-sr">
							<?php
							/* translators: %s: mesec in leto */
							echo esc_html( sprintf( __( 'Koledar dogodkov, %s. Dnevi z dogodki so povezave.', 'car-modrosti' ), car_dogodki_mesec_naslov( $mesec ) ) );
							?>
						</caption>
						<thead><tr><?php echo $dni_glava; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></tr></thead>
						<tbody><?php echo $vrstice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></tbody>
					</table>
					<?php if ( ! $st_mesec ) : ?>
						<p class="dg-prazno"><?php esc_html_e( 'V tem mesecu ni napovedanih dogodkov.', 'car-modrosti' ); ?></p>
					<?php endif; ?>
				</div>

				<ul class="dg-legenda" role="list" aria-label="<?php esc_attr_e( 'Pomen znakov v koledarju', 'car-modrosti' ); ?>">
					<?php foreach ( $vrste as $kljuc => $v ) : ?>
						<li><?php echo car_dogodki_znak( $kljuc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $v['oznaka'] ); ?><span class="dg-sr"> – <?php echo esc_html( $v['znak'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
				<p class="dg-namig"><?php esc_html_e( 'Izberite dan z znakom in pokažejo se dogodki tistega dne.', 'car-modrosti' ); ?></p>

				<?php echo $naslednji; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<p class="dg-sr" aria-live="polite" id="dg-obvestilo"></p>
			</div>

			<div class="dg-kol dg-kol--seznam" id="dg-seznami">
				<div class="dg-dnevi" id="dg-dnevi"><?php echo $dnevi; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>

				<div class="dg-zavihki" role="tablist" aria-label="<?php esc_attr_e( 'Prikaz dogodkov', 'car-modrosti' ); ?>">
					<?php echo $deske; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<div class="dg-plosca" id="dg-plosca-prihajajoci" role="tabpanel" aria-labelledby="dg-zavihek-prihajajoci"<?php echo 'prihajajoci' === $prikaz ? '' : ' hidden'; ?>>
					<h2 class="dg-sr"><?php esc_html_e( 'Prihajajoči dogodki', 'car-modrosti' ); ?></h2>
					<?php if ( $prihajajoci ) : ?>
						<?php echo car_dogodki_seznam_po_mesecih( $prihajajoci ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<p class="dg-prazno"><?php esc_html_e( 'Trenutno ni napovedanih dogodkov. Kmalu jih dodamo – pokukajte znova.', 'car-modrosti' ); ?></p>
					<?php endif; ?>
					<?php echo $kratki; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<div class="dg-plosca" id="dg-plosca-pretekli" role="tabpanel" aria-labelledby="dg-zavihek-pretekli"<?php echo 'pretekli' === $prikaz ? '' : ' hidden'; ?>>
					<h2 class="dg-sr"><?php esc_html_e( 'Pretekli dogodki', 'car-modrosti' ); ?></h2>
					<?php if ( $pretekli ) : ?>
						<?php echo car_dogodki_seznam_po_mesecih( $pretekli, 'dg-seznam--pretekli' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<p class="dg-prazno"><?php esc_html_e( 'Preteklih dogodkov še ni.', 'car-modrosti' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

		</div>
	</div>
</div>

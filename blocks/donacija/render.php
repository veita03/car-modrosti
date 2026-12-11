<?php
/**
 * Donacija – znesek + koda UPN QR + podatki za nakazilo.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$iban      = car_modrosti_upn( 'iban' );
$urednik   = current_user_can( 'edit_theme_options' );
$primer    = '' === $iban;
$prejemnik = car_modrosti_upn( 'prejemnik' );
$ulica     = car_modrosti_upn( 'ulica' );
$kraj      = car_modrosti_upn( 'kraj' );

if ( $primer && ! $urednik ) {
	echo '<div ' . get_block_wrapper_attributes( array( 'class' => 'car-donacija car-donacija--kmalu' ) ) . '><p>' . esc_html__( 'Podatki za nakazilo bodo objavljeni kmalu.', 'car-modrosti' ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

$zneski = array_values( array_filter( array_map( static fn( $z ) => (float) str_replace( ',', '.', trim( $z ) ), explode( ',', car_modrosti_upn( 'zneski' ) ) ) ) );
if ( ! $zneski ) {
	$zneski = array( 5, 10, 20, 50 );
}
$privzeto = $zneski[ min( 1, count( $zneski ) - 1 ) ];
$evro     = static fn( float $z ): string => rtrim( rtrim( number_format( $z, 2, ',', '.' ), '0' ), ',' ) . ' €';

$podatki = array(
	'iban'      => $primer ? 'SI56 0000 0000 0000 000' : $iban,
	'prejemnik' => $primer ? 'Društvo Čar modrosti' : $prejemnik,
	'ulica'     => $primer ? 'Ulica 1' : $ulica,
	'kraj'      => $primer ? '1000 Kraj' : $kraj,
	'namen'     => car_modrosti_upn( 'namen' ),
	'koda'      => strtoupper( car_modrosti_upn( 'koda' ) ?: 'CHAR' ),
	'referenca' => car_modrosti_upn( 'referenca' ) ?: 'SI99',
);
$iban_lep = trim( chunk_split( strtoupper( preg_replace( '/\s+/', '', $podatki['iban'] ) ), 4, ' ' ) );

$vrstice = array(
	array( __( 'Prejemnik', 'car-modrosti' ), $podatki['prejemnik'] . ( $podatki['ulica'] ? ', ' . $podatki['ulica'] : '' ) . ( $podatki['kraj'] ? ', ' . $podatki['kraj'] : '' ), false ),
	array( __( 'TRR (IBAN)', 'car-modrosti' ), $iban_lep, true ),
	array( __( 'Referenca', 'car-modrosti' ), $podatki['referenca'], true ),
	array( __( 'Namen', 'car-modrosti' ), $podatki['namen'], true ),
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'car-donacija' . ( $primer ? ' car-donacija--primer' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> data-upn="<?php echo esc_attr( wp_json_encode( $podatki ) ); ?>">
	<?php if ( $primer ) : ?>
		<p class="car-donacija-opozorilo"><?php esc_html_e( 'Primer za urednike: koda še ne vsebuje pravega računa. Podatke društva vnesite v Prilagodi › Donacije (UPN QR). Obiskovalci do takrat vidijo samo obvestilo.', 'car-modrosti' ); ?></p>
	<?php endif; ?>
	<div class="car-donacija-levo">
		<h3 class="car-donacija-naslov"><?php esc_html_e( 'Donirajte s kodo QR', 'car-modrosti' ); ?></h3>
		<p class="car-donacija-uvod"><?php esc_html_e( 'Izberite ali vpišite znesek, odprite mobilno banko in skenirajte kodo. Vsi podatki za nakazilo se izpolnijo sami.', 'car-modrosti' ); ?></p>

		<fieldset class="car-donacija-zneski">
			<legend class="screen-reader-text"><?php esc_html_e( 'Znesek donacije', 'car-modrosti' ); ?></legend>
			<?php foreach ( $zneski as $z ) : ?>
				<button type="button" class="car-znesek" data-znesek="<?php echo esc_attr( (string) $z ); ?>" aria-pressed="<?php echo $z === $privzeto ? 'true' : 'false'; ?>"><?php echo esc_html( $evro( $z ) ); ?></button>
			<?php endforeach; ?>
			<label class="car-znesek-drug">
				<span class="screen-reader-text"><?php esc_html_e( 'Drug znesek v evrih', 'car-modrosti' ); ?></span>
				<input type="text" inputmode="decimal" autocomplete="off" placeholder="<?php esc_attr_e( 'Drug znesek', 'car-modrosti' ); ?>" value="">
				<span aria-hidden="true">€</span>
			</label>
		</fieldset>
		<p class="car-donacija-napaka" role="alert" hidden><?php esc_html_e( 'Vpišite znesek med 1 € in 10.000 €.', 'car-modrosti' ); ?></p>

		<dl class="car-donacija-podatki">
			<?php foreach ( $vrstice as $v ) : ?>
				<div>
					<dt><?php echo esc_html( $v[0] ); ?></dt>
					<dd><span><?php echo esc_html( $v[1] ); ?></span><?php if ( $v[2] ) : ?><button type="button" class="car-kopiraj" data-kopiraj="<?php echo esc_attr( $v[1] ); ?>"><?php esc_html_e( 'Kopiraj', 'car-modrosti' ); ?><span class="screen-reader-text">: <?php echo esc_html( $v[0] ); ?></span></button><?php endif; ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>

	<figure class="car-donacija-qr">
		<div class="car-qr-papir">
			<canvas width="77" height="77" role="img" aria-label="<?php esc_attr_e( 'Koda UPN QR za donacijo', 'car-modrosti' ); ?>"></canvas>
			<?php if ( $primer ) : ?><span class="car-qr-primer" aria-hidden="true"><?php esc_html_e( 'Primer', 'car-modrosti' ); ?></span><?php endif; ?>
		</div>
		<figcaption><span class="car-qr-znesek" aria-live="polite"><?php echo esc_html( $evro( $privzeto ) ); ?></span><span class="car-qr-oznaka">UPN QR</span></figcaption>
		<a class="car-qr-shrani" href="#" download="donacija-car-modrosti.png"><?php esc_html_e( 'Shrani kodo QR', 'car-modrosti' ); ?></a>
		<p class="car-qr-namig"><?php esc_html_e( 'Na telefonu? Shranite kodo in jo v mobilni banki odprite iz galerije, ali kopirajte podatke.', 'car-modrosti' ); ?></p>
	</figure>
</div>

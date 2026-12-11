<?php
/**
 * Donacije: podatki za nakazilo (UPN QR) v Prilagodi › Donacije (UPN QR).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nastavitve in privzete vrednosti.
 *
 * @return array<string, array{0: string, 1: string, 2: string}> ključ => [oznaka, privzeto, opis]
 */
function car_modrosti_upn_polja(): array {
	return array(
		'iban'      => array( 'TRR (IBAN) društva', '', 'Npr. SI56 0201 0001 2345 678. Dokler je prazno, obiskovalci kode QR ne vidijo.' ),
		'prejemnik' => array( 'Ime prejemnika', '', 'Polno ime društva (največ 33 znakov).' ),
		'ulica'     => array( 'Ulica in hišna številka', '', 'Največ 33 znakov.' ),
		'kraj'      => array( 'Poštna številka in kraj', '', 'Npr. 1000 Ljubljana.' ),
		'namen'     => array( 'Namen plačila', 'Donacija drustvu Car modrosti', 'Največ 42 znakov.' ),
		'koda'      => array( 'Koda namena', 'CHAR', 'Štiri velike črke. CHAR = dobrodelno plačilo.' ),
		'referenca' => array( 'Referenca', 'SI99', 'SI99 (brez reference) ali npr. SI00 123.' ),
		'zneski'    => array( 'Predlagani zneski (€)', '5, 10, 20, 50', 'Ločeni z vejico. Prvi drugi je izbran privzeto.' ),
	);
}

/**
 * Vrednost nastavitve.
 */
function car_modrosti_upn( string $kljuc ): string {
	$polja = car_modrosti_upn_polja();
	return trim( (string) get_theme_mod( 'car_upn_' . $kljuc, $polja[ $kljuc ][1] ?? '' ) );
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wpc ): void {
		$wpc->add_section(
			'car_upn',
			array(
				'title'       => __( 'Donacije (UPN QR)', 'car-modrosti' ),
				'description' => __( 'Podatki za kodo UPN QR na strani Podprite nas. Obiskovalec vnese znesek, koda pa se sproti posodobi.', 'car-modrosti' ),
				'priority'    => 160,
			)
		);
		foreach ( car_modrosti_upn_polja() as $kljuc => $p ) {
			$wpc->add_setting(
				'car_upn_' . $kljuc,
				array(
					'default'           => $p[1],
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wpc->add_control(
				'car_upn_' . $kljuc,
				array(
					'label'       => $p[0],
					'description' => $p[2],
					'section'     => 'car_upn',
					'type'        => 'text',
				)
			);
		}
	}
);

/**
 * Po naročilu z nakazilom na TRR: koda UPN QR z zneskom in sklicem naročila.
 */
add_action(
	'woocommerce_thankyou_bacs',
	static function ( $order_id ) {
		$order = wc_get_order( $order_id );
		$iban  = car_modrosti_upn( 'iban' );
		if ( ! $order || '' === $iban || $order->is_paid() ) {
			return;
		}
		$st      = $order->get_order_number();
		$centi   = (int) round( (float) $order->get_total() * 100 );
		$podatki = array(
			'iban'      => $iban,
			'prejemnik' => car_modrosti_upn( 'prejemnik' ),
			'ulica'     => car_modrosti_upn( 'ulica' ),
			'kraj'      => car_modrosti_upn( 'kraj' ),
			'koda'      => 'GDSV',
			'namen'     => 'Narocilo ' . $st . ' Car modrosti',
			'referenca' => 'SI00 ' . preg_replace( '/\D/', '', (string) $st ),
		);
		wp_enqueue_script( 'car-modrosti-donacija' );
		wp_enqueue_style( 'car-modrosti-donacija-style' );
		?>
		<section class="car-donacija car-upn-narocilo" data-centi="<?php echo esc_attr( (string) $centi ); ?>" data-upn="<?php echo esc_attr( wp_json_encode( $podatki ) ); ?>">
			<div class="car-donacija-levo">
				<h3><?php esc_html_e( 'Plačajte s kodo QR', 'car-modrosti' ); ?></h3>
				<p><?php esc_html_e( 'Odprite mobilno banko, izberite plačilo s kodo QR (UPN QR) in skenirajte kodo. Znesek, prejemnik in sklic so že izpolnjeni.', 'car-modrosti' ); ?></p>
				<dl class="car-donacija-podatki">
					<div><dt><?php esc_html_e( 'Znesek', 'car-modrosti' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Prejemnik', 'car-modrosti' ); ?></dt><dd><?php echo esc_html( $podatki['prejemnik'] ); ?></dd></div>
					<div><dt>TRR</dt><dd><?php echo esc_html( trim( chunk_split( preg_replace( '/\s+/', '', $iban ), 4, ' ' ) ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Sklic', 'car-modrosti' ); ?></dt><dd><?php echo esc_html( $podatki['referenca'] ); ?></dd></div>
				</dl>
			</div>
			<figure class="car-donacija-qr">
				<div class="car-qr-papir"><canvas role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: order number */ __( 'Koda UPN QR za plačilo naročila %s', 'car-modrosti' ), $st ) ); ?>"></canvas></div>
				<a class="car-qr-shrani" download="<?php echo esc_attr( 'narocilo-' . $st . '.png' ); ?>" href="#"><?php esc_html_e( 'Shrani kodo QR', 'car-modrosti' ); ?></a>
			</figure>
		</section>
		<?php
	},
	5
);


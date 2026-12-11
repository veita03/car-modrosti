<?php
/**
 * Izris bloka Gozdna jasa.
 *
 * Namizje (> 760 px): privzeto »Čarobni portal« (predmeti okoli svetlega kroga);
 * z atributom slog = "jasa" pa stara ilustracija s točkami, panel in gumbi.
 * Mobilno (<= 760 px): kažipot z narisanimi tablicami (primer 7).
 * Brez JavaScripta so točke navadne povezave.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$tocke  = car_modrosti_tocke();
$izbira = $tocke['domov'];
$slika  = get_theme_file_uri( 'assets/images/jasa.jpg' );

$podatki = array();
foreach ( $tocke as $id => $t ) {
	$podatki[ $id ] = array(
		'label' => $t['label'],
		'thing' => $t['thing'],
		'text'  => $t['text'],
		'cta'   => $t['cta'],
		'url'   => $t['url'],
	);
}

$slog    = ( $attributes['slog'] ?? 'portal' ) === 'jasa' ? 'jasa' : 'portal';
$wrapper = get_block_wrapper_attributes( array( 'class' => 'jasa jasa--' . $slog ) );

// Predmeti portala (iz dizajna »5 · Čarobni portal«). x/y/w = položaj in širina slike v px na platnu
// 1440 × 900, mx/my/mw pa na mobilnem platnu 390 × 720. Pod sliko je naša lesena tablica s pravim napisom
// (enaka kot v meniju in na kažipotu). »brez_table« = slika že ima napis (koledar), tablice ni.
// tm/tx = kako daleč tablica prekrije sliko in zamik v desno (tam, kjer je bila v izvirni sliki narisana tablica).
$portal = array(
	'zgodbe'      => array( 'img' => 'predmet-zgodbe', 'iw' => 718, 'ih' => 272, 'x' => 295, 'y' => 198, 'w' => 200, 'mx' => 16, 'my' => 144, 'mw' => 120, 'tm' => '-.9em', 'tx' => '1em' ),
	'trgovinica'  => array( 'img' => 'predmet-trgovinica', 'iw' => 374, 'ih' => 322, 'x' => 987, 'y' => 186, 'w' => 115, 'mx' => 274, 'my' => 112, 'mw' => 82 ),
	'ustvarjanje' => array( 'img' => 'predmet-ustvarjanje', 'iw' => 365, 'ih' => 408, 'x' => 972, 'y' => 455, 'w' => 118, 'mx' => 283, 'my' => 404, 'mw' => 80 ),
	'ideje'       => array( 'img' => 'predmet-ideje', 'iw' => 320, 'ih' => 473, 'x' => 364, 'y' => 451, 'w' => 92, 'mx' => 32, 'my' => 390, 'mw' => 70 ),
	'dogodki'     => array( 'img' => 'dogodki', 'iw' => 448, 'ih' => 388, 'x' => 645, 'y' => 25, 'w' => 150, 'mx' => 135, 'my' => 14, 'mw' => 120, 'brez_table' => true ),
	'misli'       => array( 'x' => 507, 'y' => 668, 'w' => 150, 'mx' => 30, 'my' => 566, 'mw' => 130 ),
	'povejte'     => array( 'x' => 262, 'y' => 512, 'w' => 250, 'mx' => 8, 'my' => 476, 'mw' => 170 ),
	'vtisi'       => array( 'img' => 'predmet-vtisi', 'iw' => 686, 'ih' => 184, 'x' => 595, 'y' => 668, 'w' => 250, 'mx' => 117, 'my' => 532, 'mw' => 156 ),
);
$pc = static fn( float $v, float $od ): string => round( $v / $od * 100, 3 ) . '%';
?>
<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput ?> aria-labelledby="jasa-naslov">
	<h1 id="jasa-naslov" class="screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> – <?php echo esc_html( car_modrosti_slogan() ); ?></h1>

	<?php if ( 'portal' === $slog ) : ?>
	<div class="portal">
		<a class="portal-meni" href="#jasa-kazipot" aria-controls="jasa-kazipot" aria-expanded="false">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
			<span><?php esc_html_e( 'Meni', 'car-modrosti' ); ?></span>
		</a>
		<div class="portal-oder">
			<div class="portal-krog" aria-hidden="true"></div>
			<img class="portal-napis" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/portal/napis.webp' ) ); ?>" width="693" height="503" alt="" fetchpriority="high">
			<p class="portal-slogan"><?php esc_html_e( 'Prostor, kjer domišljija dobi krila.', 'car-modrosti' ); ?></p>
			<nav class="portal-predmeti" aria-label="<?php esc_attr_e( 'Poti po jasi', 'car-modrosti' ); ?>">
				<?php echo car_modrosti_kazipot_defs( 'po' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php foreach ( $portal as $id => $p ) : ?>
					<?php if ( empty( $tocke[ $id ] ) ) { continue; } ?>
					<?php
					$t     = $tocke[ $id ];
					$sirina = 60 + 11 * mb_strlen( $t['label'] ) + ( empty( $t['video'] ) ? 0 : 30 );
					?>
					<a class="ob ob--<?php echo esc_attr( $id ); ?><?php echo empty( $p['img'] ) ? ' ob--tabla' : ''; ?>" href="<?php echo esc_url( $t['url'] ); ?>" style="--x:<?php echo esc_attr( $pc( $p['x'], 1440 ) ); ?>;--y:<?php echo esc_attr( $pc( $p['y'], 900 ) ); ?>;--w:<?php echo esc_attr( $pc( $p['w'], 1440 ) ); ?>;--mx:<?php echo esc_attr( $pc( $p['mx'], 390 ) ); ?>;--my:<?php echo esc_attr( $pc( $p['my'], 720 ) ); ?>;--mw:<?php echo esc_attr( $pc( $p['mw'], 390 ) ); ?><?php echo empty( $p['tm'] ) ? '' : ';--tm:' . esc_attr( $p['tm'] ); ?><?php echo empty( $p['tx'] ) ? '' : ';--tx:' . esc_attr( $p['tx'] ); ?>">
						<?php if ( ! empty( $p['img'] ) ) : ?>
							<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/portal/' . $p['img'] . '.webp' ) ); ?>" width="<?php echo (int) $p['iw']; ?>" height="<?php echo (int) $p['ih']; ?>" alt="" decoding="async">
						<?php endif; ?>
						<?php if ( ! empty( $p['brez_table'] ) ) : ?>
							<span class="screen-reader-text"><?php echo esc_html( $t['label'] ); ?></span>
						<?php else : ?>
							<span class="ob-tabla">
								<?php echo car_modrosti_deska_svg( $sirina, 52, 'n', crc32( 'portal' . $id ), array( 'pfx' => 'po', 'les' => crc32( $id ) % 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="ob-t"><?php echo empty( $t['video'] ) ? '' : car_modrosti_klapna(); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $t['label'] ); ?><?php echo car_modrosti_srcek(); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							</span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="portal-gumbi">
				<?php foreach ( array( 'onas', 'podpora' ) as $id ) : ?>
					<?php if ( ! empty( $tocke[ $id ] ) ) : ?>
						<a class="portal-pill" href="<?php echo esc_url( $tocke[ $id ]['url'] ); ?>"><?php echo esc_html( $tocke[ $id ]['label'] ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php else : ?>
	<div class="jasa-namizje">
		<div class="jasa-scena">
			<img class="jasa-slika" src="<?php echo esc_url( $slika ); ?>" width="1672" height="941" fetchpriority="high" decoding="async"
				alt="<?php esc_attr_e( 'Gozdna jasa z lesenimi tablicami, ki vodijo po straneh društva.', 'car-modrosti' ); ?>">
			<?php foreach ( $tocke as $id => $t ) : ?>
				<a class="hs<?php echo 'domov' === $id ? ' on' : ''; ?>"
					href="<?php echo esc_url( $t['url'] ); ?>"
					data-id="<?php echo esc_attr( $id ); ?>"
					aria-controls="jasa-panel"
					style="left:<?php echo esc_attr( $t['x'] ); ?>%;top:<?php echo esc_attr( $t['y'] ); ?>%;width:<?php echo esc_attr( $t['w'] ); ?>%;height:<?php echo esc_attr( $t['h'] ); ?>%">
					<span class="hs-ime"><?php echo esc_html( $t['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="jasa-panel" id="jasa-panel" aria-live="polite">
			<div class="jasa-panel-besedilo">
				<p class="jasa-izbrano"><?php esc_html_e( 'Izbrano:', 'car-modrosti' ); ?> <span data-p="thing"><?php echo esc_html( $izbira['thing'] ); ?></span></p>
				<h2 class="jasa-panel-naslov" data-p="label"><?php echo esc_html( $izbira['label'] ); ?></h2>
				<p class="jasa-panel-opis" data-p="text"><?php echo esc_html( $izbira['text'] ); ?></p>
			</div>
			<a class="jasa-cta" data-p="cta" href="<?php echo esc_url( $izbira['url'] ); ?>"><?php echo esc_html( $izbira['cta'] ); ?> <span aria-hidden="true">→</span></a>
		</div>

		<nav class="jasa-poti" id="jasa-poti" aria-label="<?php esc_attr_e( 'Poti po jasi', 'car-modrosti' ); ?>">
			<?php foreach ( $tocke as $id => $t ) : ?>
				<a class="chip<?php echo 'domov' === $id ? ' on' : ''; ?>" href="<?php echo esc_url( $t['url'] ); ?>" data-id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $t['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>

	<?php endif; ?>

	<nav class="kp" id="jasa-kazipot" aria-label="<?php esc_attr_e( 'Kažipot', 'car-modrosti' ); ?>">
		<?php if ( 'portal' === $slog ) : ?>
			<a class="kp-zapri" href="#" aria-label="<?php esc_attr_e( 'Zapri meni', 'car-modrosti' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#3B3A1E" stroke-width="2.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5 5 19"/></svg></a>
		<?php endif; ?>
		<?php echo car_modrosti_kazipot_defs(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="kp-log" aria-hidden="true"></div>
		<?php echo car_modrosti_kazipot_vrh(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<ul class="kp-list" role="list">
			<?php
			foreach ( car_modrosti_kazipot_vrstni_red() as $i => $id ) {
				if ( isset( $tocke[ $id ]['kp'] ) ) {
					echo '<li>' . car_modrosti_tablica( $tocke[ $id ], $i ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
			?>
		</ul>
		<div class="kp-ground" aria-hidden="true"></div>
	</nav>
	<?php if ( 'portal' === $slog ) : ?>
		<div class="kp-zavesa" hidden></div>
	<?php endif; ?>

	<?php if ( 'jasa' === $slog ) : ?>
		<script type="application/json" id="jasa-podatki"><?php echo wp_json_encode( $podatki, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
	<?php endif; ?>
</section>

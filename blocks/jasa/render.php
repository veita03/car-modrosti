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
// 1440 × 900, mx/my/mw pa na mobilnem platnu 390 × 820. Pod sliko je naša lesena tablica s pravim napisom
// (enaka kot v meniju in na kažipotu). »brez_table« = slika že ima napis (koledar), tablice ni.
$portal = array(
	'zgodbe'      => array( 'img' => 'predmet-zgodbe', 'iw' => 665, 'ih' => 225, 'x' => 482, 'y' => 81, 'w' => 200, 'mx' => 35, 'my' => 118, 'mw' => 140 ),
	'trgovinica'  => array( 'img' => 'predmet-trgovinica', 'iw' => 359, 'ih' => 315, 'x' => 801, 'y' => 60, 'w' => 115, 'mx' => 258, 'my' => 92, 'mw' => 82 ),
	'ustvarjanje' => array( 'img' => 'predmet-ustvarjanje', 'iw' => 367, 'ih' => 405, 'x' => 993, 'y' => 196, 'w' => 120, 'mx' => 276, 'my' => 196, 'mw' => 82 ),
	'ideje'       => array( 'img' => 'predmet-ideje', 'iw' => 374, 'ih' => 404, 'x' => 993, 'y' => 432, 'w' => 116, 'mx' => 292, 'my' => 470, 'mw' => 78 ),
	'dogodki'     => array( 'img' => 'dogodki', 'iw' => 448, 'ih' => 388, 'x' => 778, 'y' => 618, 'w' => 160, 'mx' => 168, 'my' => 548, 'mw' => 112, 'brez_table' => true ),
	'misli'       => array( 'x' => 507, 'y' => 668, 'w' => 150, 'mx' => 30, 'my' => 650, 'mw' => 130 ),
	'povejte'     => array( 'x' => 262, 'y' => 512, 'w' => 250, 'mx' => 8, 'my' => 560, 'mw' => 170 ),
	'vtisi'       => array( 'img' => 'predmet-vtisi', 'iw' => 524, 'ih' => 177, 'x' => 297, 'y' => 239, 'w' => 180, 'mx' => 10, 'my' => 214, 'mw' => 122 ),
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
					<a class="ob<?php echo empty( $p['img'] ) ? ' ob--tabla' : ''; ?>" href="<?php echo esc_url( $t['url'] ); ?>" style="--x:<?php echo esc_attr( $pc( $p['x'], 1440 ) ); ?>;--y:<?php echo esc_attr( $pc( $p['y'], 900 ) ); ?>;--w:<?php echo esc_attr( $pc( $p['w'], 1440 ) ); ?>;--mx:<?php echo esc_attr( $pc( $p['mx'], 390 ) ); ?>;--my:<?php echo esc_attr( $pc( $p['my'], 820 ) ); ?>;--mw:<?php echo esc_attr( $pc( $p['mw'], 390 ) ); ?>">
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

<?php
/**
 * Trgovinica – stran trgovine (WooCommerce) v slogu »Tržnica na jasi«.
 *
 * Predloga templates/archive-product.html kliče dinamični blok car-modrosti/trgovina,
 * ki izriše oder (obešena tabla, geslo), kategorije na deskah,
 * razvrščanje, mrežo izdelkov in strani. Slogi: assets/css/trgovina.css (samo na straneh trgovine).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ali smo na strani trgovine, kategorije/oznake izdelkov ali izdelka.
 */
function car_modrosti_je_trgovina(): bool {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}
	return is_shop() || is_product_taxonomy() || is_product();
}

add_action(
	'init',
	static function () {
		register_block_type(
			'car-modrosti/trgovina',
			array(
				'render_callback' => 'car_modrosti_trgovina_render',
				'supports'        => array( 'html' => false ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! car_modrosti_je_trgovina() ) {
			return;
		}
		$pot = get_theme_file_path( 'assets/css/trgovina.css' );
		wp_enqueue_style(
			'car-modrosti-trgovina',
			get_theme_file_uri( 'assets/css/trgovina.css' ),
			array( 'car-modrosti' ),
			file_exists( $pot ) ? (string) filemtime( $pot ) : CAR_MODROSTI_VERSION
		);
		if ( ! is_product() ) {
			// Razvrščanje se odda ob spremembi (woocommerce.js), košarica brez osvežitve (wc-add-to-cart).
			wp_enqueue_script( 'woocommerce' );
			wp_enqueue_script( 'wc-add-to-cart' );
		}
	},
	20
);

/**
 * Prednaloži ozadje odra trgovine.
 */
add_action(
	'wp_head',
	static function () {
		if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}
		printf(
			'<link rel="preload" as="image" href="%s" media="(min-width: 761px)" fetchpriority="high">' . "\n",
			esc_url( get_theme_file_uri( 'assets/images/zgodbe-ozadje.jpg' ) )
		);
	},
	1
);

/**
 * Napis z izžganim videzom na deski (svetel odsev + temno vžgan napis).
 */
function car_modrosti_trgovina_vzgano( string $besedilo, string $tag = 'span', string $razred = '' ): string {
	$b = esc_html( $besedilo );
	return sprintf(
		'<%1$s class="trg-vzgano %2$s"><span class="trg-vzgano-sij" aria-hidden="true">%3$s</span><span class="trg-vzgano-t">%3$s</span></%1$s>',
		tag_escape( $tag ),
		esc_attr( $razred ),
		$b
	);
}

/**
 * Izris strani trgovine.
 */
function car_modrosti_trgovina_render(): string {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	global $wp_query;

	$je_kat   = is_product_taxonomy();
	$izraz    = $je_kat ? get_queried_object() : null;
	$naslov   = $izraz instanceof WP_Term ? $izraz->name : __( 'Trgovinica', 'car-modrosti' );
	$opis     = $izraz instanceof WP_Term ? wp_strip_all_tags( term_description( $izraz ) ) : '';
	$geslo    = $opis ?: __( 'Izdelki, ki so nastali z rokami, srcem in domišljijo.', 'car-modrosti' );
	$trgovina = wc_get_page_permalink( 'shop' );

	// Kategorije (prazne in privzeta »Nekategorizirano« niso prikazane).
	$privzeta   = (int) get_option( 'default_product_cat', 0 );
	$kategorije = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'exclude'    => $privzeta ? array( $privzeta ) : array(),
			'orderby'    => 'menu_order',
		)
	);
	$kategorije = is_wp_error( $kategorije ) ? array() : $kategorije;
	$aktivna_id = $izraz instanceof WP_Term && 'product_cat' === $izraz->taxonomy ? (int) $izraz->term_id : 0;

	if ( function_exists( 'wc_setup_loop' ) ) {
		wc_setup_loop();
	}

	ob_start();
	?>
	<div class="trg">
		<section class="trg-oder" aria-labelledby="trg-naslov">
			<div class="trg-tabla">
				<span class="trg-vrv trg-vrv--l" aria-hidden="true"></span>
				<span class="trg-vrv trg-vrv--d" aria-hidden="true"></span>
				<img class="trg-tabla-les" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/deske/velika-1.webp' ) ); ?>" alt="" width="820" height="276" fetchpriority="high">
				<h1 id="trg-naslov" class="trg-tabla-napis"><?php echo car_modrosti_trgovina_vzgano( $naslov ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			</div>
			<p class="trg-geslo"><?php echo esc_html( $geslo ); ?></p>
		</section>

		<div class="trg-vsebina">
			<div class="trg-obvestila"><?php woocommerce_output_all_notices(); ?></div>

			<div class="trg-orodja">
				<?php if ( $kategorije ) : ?>
				<nav class="trg-kategorije" aria-label="<?php esc_attr_e( 'Kategorije izdelkov', 'car-modrosti' ); ?>">
					<ul role="list">
						<li><a class="trg-kat<?php echo 0 === $aktivna_id ? ' je-aktivna' : ''; ?>" href="<?php echo esc_url( $trgovina ); ?>"<?php echo 0 === $aktivna_id ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Vse', 'car-modrosti' ); ?></a></li>
						<?php foreach ( $kategorije as $k ) : ?>
							<?php $a = (int) $k->term_id === $aktivna_id; ?>
							<li><a class="trg-kat<?php echo $a ? ' je-aktivna' : ''; ?>" href="<?php echo esc_url( get_term_link( $k ) ); ?>"<?php echo $a ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $k->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<?php else : ?>
				<div></div>
				<?php endif; ?>
				<div class="trg-razvrsti"><?php woocommerce_catalog_ordering(); ?></div>
			</div>

			<?php if ( $wp_query->have_posts() ) : ?>
				<ul class="trg-mreza" role="list">
					<?php
					$i = 0;
					while ( $wp_query->have_posts() ) :
						$wp_query->the_post();
						$izdelek = wc_get_product( get_the_ID() );
						if ( ! $izdelek ) {
							continue;
						}
						$GLOBALS['product'] = $izdelek; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
						$url   = $izdelek->get_permalink();
						$slika = $izdelek->get_image_id()
							? wp_get_attachment_image( $izdelek->get_image_id(), 'woocommerce_single', false, array( 'class' => 'trg-slika-img', 'loading' => $i < 4 ? 'eager' : 'lazy', 'sizes' => '(max-width: 760px) 44vw, 260px' ) )
							: wc_placeholder_img( 'woocommerce_single', array( 'class' => 'trg-slika-img' ) );
						$deska = ( $i % 6 ) + 1;
						?>
						<li class="trg-izdelek">
							<a class="trg-slika" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo $slika; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
							<h2 class="trg-ime"><a class="trg-ime-deska trg-d<?php echo (int) $deska; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo car_modrosti_trgovina_vzgano( $izdelek->get_name() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></h2>
							<?php if ( $izdelek->get_price_html() ) : ?>
								<p class="trg-cena"><?php echo wp_kses_post( $izdelek->get_price_html() ); ?></p>
							<?php endif; ?>
							<div class="trg-kupi">
								<?php
								$v_kosarico = static function ( $besedilo, $p ) {
									return $p->is_purchasable() && $p->is_in_stock() && $p->is_type( 'simple' ) ? __( 'V košarico', 'car-modrosti' ) : $besedilo;
								};
								add_filter( 'woocommerce_product_add_to_cart_text', $v_kosarico, 20, 2 );
								woocommerce_template_loop_add_to_cart( array( 'class' => implode( ' ', array_filter( array( 'button', 'trg-gumb', 'product_type_' . $izdelek->get_type(), $izdelek->is_purchasable() && $izdelek->is_in_stock() ? 'add_to_cart_button' : '', $izdelek->supports( 'ajax_add_to_cart' ) && $izdelek->is_purchasable() && $izdelek->is_in_stock() ? 'ajax_add_to_cart' : '' ) ) ) ) );
								remove_filter( 'woocommerce_product_add_to_cart_text', $v_kosarico, 20 );
								?>
							</div>
						</li>
						<?php
						++$i;
					endwhile;
					wp_reset_postdata();
					?>
				</ul>

				<?php
				$strani = paginate_links(
					array(
						'total'     => (int) $wp_query->max_num_pages,
						'current'   => max( 1, (int) get_query_var( 'paged' ) ),
						'type'      => 'list',
						'prev_text' => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html__( 'Prejšnja stran', 'car-modrosti' ) . '</span>',
						'next_text' => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html__( 'Naslednja stran', 'car-modrosti' ) . '</span>',
					)
				);
				if ( $strani ) :
					?>
					<nav class="trg-strani" aria-label="<?php esc_attr_e( 'Strani izdelkov', 'car-modrosti' ); ?>"><?php echo wp_kses_post( $strani ); ?></nav>
				<?php endif; ?>
			<?php else : ?>
				<p class="trg-prazno"><?php esc_html_e( 'Tu bodo kmalu novi izdelki.', 'car-modrosti' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
	if ( function_exists( 'wc_reset_loop' ) ) {
		wc_reset_loop();
	}
	return (string) ob_get_clean();
}

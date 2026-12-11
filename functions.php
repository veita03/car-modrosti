<?php
/**
 * Čar modrosti – funkcije teme.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

define( 'CAR_MODROSTI_VERSION', wp_get_theme()->get( 'Version' ) );

require_once __DIR__ . '/inc/tocke.php';
require_once __DIR__ . '/inc/deske.php';
require_once __DIR__ . '/inc/kazipot.php';
require_once __DIR__ . '/inc/zgodbe.php';
require_once __DIR__ . '/inc/zgodbe-admin.php';
require_once __DIR__ . '/inc/donacije.php';
require_once __DIR__ . '/inc/trgovina.php';

// Podstrani (vsaka v svoji datoteki: knjiga vtisov, dogodki, povejte nam, vaše misli, ustvarjanje, ideje).
foreach ( (array) glob( __DIR__ . '/inc/strani/*.php' ) as $car_modrosti_stran ) {
	require_once $car_modrosti_stran;
}
unset( $car_modrosti_stran );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/tema.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'car-modrosti',
			get_theme_file_uri( 'assets/css/tema.css' ),
			array(),
			CAR_MODROSTI_VERSION . '.' . filemtime( get_theme_file_path( 'assets/css/tema.css' ) )
		);
		$deske = car_modrosti_deske_datoteka();
		if ( $deske ) {
			wp_enqueue_style( 'car-modrosti-deske', $deske, array(), null );
		} else {
			wp_add_inline_style( 'car-modrosti', car_modrosti_deske_css() );
		}
	}
);

add_action(
	'init',
	function () {
		register_block_type( __DIR__ . '/blocks/jasa' );
		register_block_type( __DIR__ . '/blocks/zgodbe' );
		$v = wp_get_theme()->get( 'Version' );
		wp_register_script( 'car-modrosti-qr', get_theme_file_uri( 'assets/js/qrcode.js' ), array(), $v, array( 'in_footer' => true ) );
		wp_register_script( 'car-modrosti-donacija', get_theme_file_uri( 'blocks/donacija/view.js' ), array( 'car-modrosti-qr' ), $v, array( 'in_footer' => true ) );
		register_block_type( __DIR__ . '/blocks/donacija' );
	}
);

/**
 * Prednaloži ilustracijo jase na prvi strani (LCP slika).
 */
add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() ) {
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
 * Vse CSS/JS datoteke teme (tudi blokov) dobijo različico po času spremembe datoteke,
 * da obiskovalci po vsaki objavi takoj dobijo novo različico (brez starega predpomnilnika).
 */
function car_modrosti_sveza_razlicica( string $src ): string {
	$osnova = get_template_directory_uri();
	if ( 0 !== strpos( $src, $osnova ) ) {
		return $src;
	}
	$pot = get_template_directory() . substr( (string) wp_parse_url( $src, PHP_URL_PATH ), strlen( (string) wp_parse_url( $osnova, PHP_URL_PATH ) ) );
	if ( is_file( $pot ) ) {
		$src = add_query_arg( 'ver', (string) filemtime( $pot ), remove_query_arg( 'ver', $src ) );
	}
	return $src;
}
add_filter( 'style_loader_src', 'car_modrosti_sveza_razlicica', 20 );
add_filter( 'script_loader_src', 'car_modrosti_sveza_razlicica', 20 );

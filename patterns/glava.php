<?php
/**
 * Title: Glava
 * Slug: car-modrosti/glava
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * Glava podstrani: pas gozdne jase, obešena tablica »Čar modrosti« kot logotip
 * in meni iz lesenih tablic. Na prvi strani glave ni (tam je cela jasa).
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

// »Domov« je viden samo v celozaslonskem meniju (na telefonu ni logotipa).
$povezave = '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => __( 'Domov', 'car-modrosti' ), 'url' => home_url( '/' ), 'kind' => 'custom', 'className' => 'car-domov' ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
foreach ( car_modrosti_tocke() as $id => $t ) {
	if ( 'domov' === $id ) {
		continue;
	}
	$atributi = array(
		'label' => $t['label'],
		'url'   => $t['url'],
		'kind'  => 'custom',
	);
	if ( $t['page_id'] ) {
		$atributi['kind'] = 'post-type';
		$atributi['type'] = 'page';
		$atributi['id']   = $t['page_id'];
	}
	$povezave .= '<!-- wp:navigation-link ' . wp_json_encode( $atributi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
}
?>
<!-- wp:group {"tagName":"header","align":"full","className":"car-glava","layout":{"type":"constrained","contentSize":"1240px"}} -->
<header class="wp-block-group alignfull car-glava">
	<!-- wp:group {"className":"car-glava-vrsta","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
	<div class="wp-block-group car-glava-vrsta">
		<!-- wp:html -->
		<?php echo car_modrosti_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<!-- /wp:html -->
		<!-- wp:navigation {"overlayMenu":"mobile","overlayBackgroundColor":"gozd","overlayTextColor":"krem","className":"car-glava-meni","ariaLabel":"Glavni meni","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} -->
		<?php echo $povezave; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<!-- /wp:navigation -->
	</div>
	<!-- /wp:group -->
</header>
<!-- /wp:group -->

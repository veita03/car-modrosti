<?php
/**
 * Knjižnica projektov (dizajn »4 · Knjižnica projektov«).
 *
 * Filtri so navadne povezave (?tehnika=…&letni-cas=…&starost=…), zato delujejo brez JavaScripta.
 * Izbrani filter je ožgana deska / ožgan kolut / temna značka.
 *
 * @package car-modrosti
 *
 * @var array    $attributes Atributi bloka.
 * @var WP_Block $block      Blok.
 */

defined( 'ABSPATH' ) || exit;

$izbrani  = car_ustvarjanje_izbrani_filtri();
$na_stran = max( 3, min( 48, (int) ( $attributes['naStran'] ?? 12 ) ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javno listanje.
$stran = isset( $_GET['stran'] ) ? max( 1, absint( $_GET['stran'] ) ) : 1;

// Tehnike: samo tiste, ki imajo objavljene projekte (in izbrana, tudi če je prazna).
$tehnike = get_terms(
	array(
		'taxonomy'   => 'tehnika',
		'hide_empty' => true,
		'orderby'    => 'name',
	)
);
$tehnike = is_array( $tehnike ) ? $tehnike : array();

// Letni časi: vedno vsi štirje, v naravnem vrstnem redu.
$casi_vsi = get_terms(
	array(
		'taxonomy'   => 'letni_cas',
		'hide_empty' => false,
	)
);
$casi_vsi = is_array( $casi_vsi ) ? $casi_vsi : array();
$red      = array_keys( car_ustvarjanje_letni_casi() );
usort(
	$casi_vsi,
	static function ( $a, $b ) use ( $red ) {
		$ia = array_search( $a->slug, $red, true );
		$ib = array_search( $b->slug, $red, true );
		return ( false === $ia ? 99 : $ia ) <=> ( false === $ib ? 99 : $ib ) ?: strcmp( $a->name, $b->name );
	}
);

// Poizvedba.
$poizvedba = array(
	'post_type'           => 'car_projekt',
	'post_status'         => 'publish',
	'posts_per_page'      => $na_stran,
	'paged'               => $stran,
	'ignore_sticky_posts' => true,
	'orderby'             => array(
		'menu_order' => 'ASC',
		'date'       => 'DESC',
	),
);
$tax = array();
if ( $izbrani['tehnika'] ) {
	$tax[] = array(
		'taxonomy' => 'tehnika',
		'field'    => 'slug',
		'terms'    => $izbrani['tehnika'],
	);
}
if ( $izbrani['letni-cas'] ) {
	$tax[] = array(
		'taxonomy' => 'letni_cas',
		'field'    => 'slug',
		'terms'    => $izbrani['letni-cas'],
	);
}
if ( $tax ) {
	$poizvedba['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
if ( $izbrani['starost'] ) {
	// Projekti »za vso družino« ustrezajo vsaki starosti.
	$poizvedba['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
		array(
			'key'     => '_car_projekt_starost',
			'value'   => array_unique( array( $izbrani['starost'], 'vsi' ) ),
			'compare' => 'IN',
		),
	);
}
$q = new WP_Query( $poizvedba );

// Naslov rezultata: »Zima · 6–9 let« ali »Vsi projekti«.
$deli = array();
foreach ( array( 'tehnika' => $tehnike, 'letni-cas' => $casi_vsi ) as $kljuc => $izrazi ) {
	foreach ( $izrazi as $t ) {
		if ( $t->slug === $izbrani[ $kljuc ] ) {
			$deli[] = $t->name;
		}
	}
}
if ( $izbrani['starost'] ) {
	$deli[] = car_ustvarjanje_starosti()[ $izbrani['starost'] ]['oznaka'];
}
$filtrirano = (bool) array_filter( $izbrani );

$wrapper = get_block_wrapper_attributes( array( 'class' => 'us-knj' ) );
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput -- WP ubeži. ?>>
	<nav class="us-filtri" aria-label="<?php esc_attr_e( 'Filtri projektov', 'car-modrosti' ); ?>">
		<?php if ( $tehnike ) : ?>
			<div class="us-filter">
				<p class="us-mk" id="us-f-tehnika"><?php esc_html_e( 'Tehnika', 'car-modrosti' ); ?></p>
				<ul class="us-deske" role="list" aria-labelledby="us-f-tehnika">
					<li><a class="us-deska<?php echo $izbrani['tehnika'] ? '' : ' is-on'; ?>" href="<?php echo esc_url( car_ustvarjanje_filter_url( $izbrani, 'tehnika', '' ) ); ?>"<?php echo $izbrani['tehnika'] ? '' : ' aria-current="true"'; ?>><?php esc_html_e( 'Vse', 'car-modrosti' ); ?></a></li>
					<?php foreach ( $tehnike as $t ) : ?>
						<?php $on = $t->slug === $izbrani['tehnika']; ?>
						<li><a class="us-deska<?php echo $on ? ' is-on' : ''; ?>" href="<?php echo esc_url( car_ustvarjanje_filter_url( $izbrani, 'tehnika', $t->slug ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $t->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( $casi_vsi ) : ?>
			<div class="us-filter">
				<p class="us-mk" id="us-f-cas"><?php esc_html_e( 'Letni čas', 'car-modrosti' ); ?></p>
				<ul class="us-casi" role="list" aria-labelledby="us-f-cas">
					<?php foreach ( $casi_vsi as $t ) : ?>
						<?php $on = $t->slug === $izbrani['letni-cas']; ?>
						<li><a class="us-cas<?php echo $on ? ' is-on' : ''; ?>" href="<?php echo esc_url( car_ustvarjanje_filter_url( $izbrani, 'letni-cas', $t->slug ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><span class="us-disk"><?php echo car_ustvarjanje_ikona( $t->slug, 19 ); // phpcs:ignore WordPress.Security.EscapeOutput -- statičen SVG. ?></span><span class="us-cas-ime"><?php echo esc_html( $t->name ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="us-filter">
			<p class="us-mk" id="us-f-starost"><?php esc_html_e( 'Starost', 'car-modrosti' ); ?></p>
			<ul class="us-cipi" role="list" aria-labelledby="us-f-starost">
				<?php foreach ( car_ustvarjanje_starosti() as $k => $s ) : ?>
					<?php $on = (string) $k === $izbrani['starost']; ?>
					<li><a class="us-cip<?php echo $on ? ' is-on' : ''; ?>" href="<?php echo esc_url( car_ustvarjanje_filter_url( $izbrani, 'starost', (string) $k ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $s['filter'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</nav>

	<div class="us-rezultat">
		<h2 class="us-rezultat-naslov"><?php echo esc_html( $deli ? implode( ' · ', $deli ) : __( 'Vsi projekti', 'car-modrosti' ) ); ?></h2>
		<p class="us-rezultat-st">
			<?php echo esc_html( car_ustvarjanje_st_projektov( (int) $q->found_posts ) ); ?>
			<?php if ( $filtrirano ) : ?>
				<a class="us-pocisti" href="<?php echo esc_url( car_ustvarjanje_url() ); ?>"><?php esc_html_e( 'Počisti filtre', 'car-modrosti' ); ?></a>
			<?php endif; ?>
		</p>
	</div>

	<?php if ( $q->have_posts() ) : ?>
		<ul class="us-kartice" role="list">
			<?php
			foreach ( $q->posts as $projekt ) :
				$p      = car_ustvarjanje_projekt( $projekt->ID );
				$slika  = car_ustvarjanje_slika( (int) get_post_thumbnail_id( $projekt ), 'medium_large', '', array( 'sizes' => '(min-width: 1000px) 360px, (min-width: 640px) 45vw, 90vw' ) );
				$oznaka = car_ustvarjanje_oznaka( $p );
				?>
				<li>
					<article class="us-kartica">
						<div class="us-foto<?php echo $slika['izrez'] ? ' is-izrez' : ''; ?>"><?php echo $slika['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image ubeži atribute. ?></div>
						<?php if ( $oznaka ) : ?>
							<p class="us-mk us-kartica-mk"><?php echo esc_html( $oznaka ); ?></p>
						<?php endif; ?>
						<h3 class="us-kartica-naslov"><a href="<?php echo esc_url( get_permalink( $projekt ) ); ?>"><?php echo esc_html( get_the_title( $projekt ) ); ?></a></h3>
						<ul class="us-znacke" role="list">
							<?php if ( $p['zahtevnost'] ) : ?>
								<li class="us-znacka"><?php echo car_ustvarjanje_listki( $p['zahtevnost'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- ubežano v funkciji. ?><?php echo esc_html( car_ustvarjanje_zahtevnosti()[ $p['zahtevnost'] ] ); ?></li>
							<?php endif; ?>
							<?php if ( $p['cas'] ) : ?>
								<li class="us-znacka"><?php echo car_ustvarjanje_ikona( 'cas', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( car_ustvarjanje_minute( $p['cas'] ) ); ?></li>
							<?php endif; ?>
							<?php if ( $p['starost_t'] ) : ?>
								<li class="us-znacka"><?php echo car_ustvarjanje_ikona( 'starost', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $p['starost_t'] ); ?></li>
							<?php endif; ?>
							<?php if ( $p['video'] ) : ?>
								<li class="us-znacka us-znacka-t"><?php echo car_ustvarjanje_ikona( 'video', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'video', 'car-modrosti' ); ?></li>
							<?php endif; ?>
						</ul>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $q->max_num_pages > 1 ) : ?>
			<nav class="us-strani" aria-label="<?php esc_attr_e( 'Strani projektov', 'car-modrosti' ); ?>">
				<ul role="list">
					<?php
					$osnova = array_filter( $izbrani );
					for ( $i = 1; $i <= (int) $q->max_num_pages; $i++ ) :
						$url = add_query_arg( array_map( 'rawurlencode', $osnova ) + ( $i > 1 ? array( 'stran' => $i ) : array() ), car_ustvarjanje_url() );
						?>
						<li><a class="us-deska<?php echo $i === $stran ? ' is-on' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $i === $stran ? ' aria-current="page"' : ''; ?>><?php echo esc_html( (string) $i ); ?></a></li>
					<?php endfor; ?>
				</ul>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="us-prazno">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/ustvarjanje/copici.webp' ) ); ?>" alt="" width="120" height="132" loading="lazy">
			<p><?php esc_html_e( 'Za ta izbor še nimamo projekta. Poskusite z drugim letnim časom ali starostjo.', 'car-modrosti' ); ?></p>
			<a class="us-deska" href="<?php echo esc_url( car_ustvarjanje_url() ); ?>"><?php esc_html_e( 'Vsi projekti', 'car-modrosti' ); ?></a>
		</div>
	<?php endif; ?>
</div>
<?php
wp_reset_postdata();

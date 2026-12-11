<?php
/**
 * Vaše misli – »Vprašanje meseca« (dizajn 10 z artboarda Misli).
 *
 * Jasa v ozadju, velika tabla z vprašanjem, obrazec, razvrščanje na deskah
 * (Najljubši / Najnovejši), kartice odgovorov s »tudi meni« in pretekla vprašanja.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$vpr     = car_vm_trenutno();
$red     = isset( $_GET['razvrsti'] ) && 'najnovejsi' === sanitize_key( wp_unslash( $_GET['razvrsti'] ) ) ? 'novi' : 'srcki'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$stanje  = isset( $_GET['misel'] ) ? sanitize_key( wp_unslash( $_GET['misel'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$sporoc  = $stanje ? car_vm_sporocilo( $stanje ) : null;
$naslov  = get_the_title();
$naslov  = $naslov ? $naslov : __( 'Vaše misli', 'car-modrosti' );
$stran   = get_the_ID();
$osnova  = $stran ? get_permalink( $stran ) : home_url( '/' );
$pretekla = $vpr ? car_vm_pretekla() : array();
$odgovori = $vpr ? car_vm_odgovori( $vpr->ID, $red ) : array();
$odprto   = $vpr && 'open' === $vpr->comment_status;
$prikazi  = 12; // pred »Pokaži več«.

$srce = '<svg class="vm-srce" viewBox="0 0 24 22" width="18" height="17" aria-hidden="true" focusable="false"><path d="M12 20C5 14 2 10.5 2 7a4.8 4.8 0 0 1 10-2.4A4.8 4.8 0 0 1 22 7c0 3.5-3 7-10 13Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>';

$wrapper = get_block_wrapper_attributes(
	array(
		'class'      => 'vm',
		'data-ajax'  => admin_url( 'admin-ajax.php' ),
		'data-nonce' => wp_create_nonce( 'car_vm_srcek' ),
	)
);
?>
<section <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by WP. ?>>
	<div class="vm-jasa">
		<div class="vm-okvir">
			<h1 class="car-naslov-tablica vm-naslov"><?php echo esc_html( $naslov ); ?></h1>

			<?php if ( ! $vpr ) : ?>
				<p class="vm-prazno"><?php esc_html_e( 'Vprašanje meseca bo kmalu objavljeno. Vrnite se v kratkem!', 'car-modrosti' ); ?></p>
			<?php else : ?>
				<?php
				$mesec = (string) get_post_meta( $vpr->ID, 'car_mesec', true );
				$rod   = car_vm_ime_meseca( $mesec, 'rod' );
				?>
				<div class="vm-glava">
					<p class="vm-nadnaslov" id="vm-nadnaslov">
						<?php
						echo esc_html(
							$rod
								/* translators: %s: mesec v rodilniku, npr. »decembra« */
								? sprintf( __( 'Vprašanje %s', 'car-modrosti' ), $rod )
								: __( 'Vprašanje meseca', 'car-modrosti' )
						);
						?>
					</p>
					<h2 class="vm-vprasanje" aria-describedby="vm-nadnaslov"><span><?php echo esc_html( get_the_title( $vpr ) ); ?></span></h2>
				</div>

				<?php if ( $odprto ) : ?>
					<form class="vm-obrazec" id="vm-obrazec" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" tabindex="-1">
						<?php if ( $sporoc ) : ?>
							<p class="vm-sporocilo <?php echo $sporoc[1] ? 'vm-sporocilo--ok' : 'vm-sporocilo--napaka'; ?>" role="<?php echo $sporoc[1] ? 'status' : 'alert'; ?>"><?php echo esc_html( $sporoc[0] ); ?></p>
						<?php endif; ?>
						<div class="vm-polje vm-polje--misel">
							<label for="vm-misel"><?php esc_html_e( 'Tvoj odgovor', 'car-modrosti' ); ?></label>
							<textarea id="vm-misel" name="misel" rows="2" maxlength="<?php echo (int) CAR_VM_DOLZINA; ?>" required placeholder="<?php esc_attr_e( 'Tvoj odgovor …', 'car-modrosti' ); ?>" aria-describedby="vm-stevec vm-namig"></textarea>
							<p class="vm-stevec" id="vm-stevec"><span class="vm-stevec-st">0</span> / <?php echo (int) CAR_VM_DOLZINA; ?> <?php esc_html_e( 'znakov', 'car-modrosti' ); ?></p>
							<p class="screen-reader-text vm-stevec-live" aria-live="polite"></p>
						</div>
						<div class="vm-vrsta">
							<div class="vm-polje vm-polje--ime">
								<label for="vm-ime"><?php esc_html_e( 'Ime ali vzdevek', 'car-modrosti' ); ?></label>
								<input type="text" id="vm-ime" name="ime" maxlength="<?php echo (int) CAR_VM_IME_DOLZ; ?>" required autocomplete="nickname">
							</div>
							<div class="vm-polje vm-polje--starost">
								<label for="vm-starost"><?php esc_html_e( 'Starost', 'car-modrosti' ); ?> <span class="vm-neobvezno"><?php esc_html_e( '(neobvezno)', 'car-modrosti' ); ?></span></label>
								<input type="number" id="vm-starost" name="starost" min="1" max="120" inputmode="numeric">
							</div>
							<button type="submit" class="vm-gumb"><?php esc_html_e( 'Odgovori', 'car-modrosti' ); ?></button>
						</div>
						<p class="vm-namig" id="vm-namig"><?php esc_html_e( 'Kratka misel do 280 znakov. Objavimo jo po pregledu. Prosimo, brez priimkov in drugih osebnih podatkov.', 'car-modrosti' ); ?></p>
						<div class="vm-med" aria-hidden="true">
							<label for="vm-spletna"><?php esc_html_e( 'Pustite prazno', 'car-modrosti' ); ?></label>
							<input type="text" id="vm-spletna" name="spletna_stran" tabindex="-1" autocomplete="off">
						</div>
						<input type="hidden" name="action" value="car_vm_oddaj">
						<input type="hidden" name="vprasanje" value="<?php echo (int) $vpr->ID; ?>">
						<input type="hidden" name="stran" value="<?php echo (int) $stran; ?>">
						<input type="hidden" name="cas" value="<?php echo esc_attr( car_vm_cas_zig() ); ?>">
						<?php wp_nonce_field( 'car_vm_oddaj', 'car_vm_nonce', false ); ?>
					</form>
				<?php else : ?>
					<p class="vm-prazno" id="vm-obrazec"><?php esc_html_e( 'Odgovarjanje na to vprašanje je zaključeno. Hvala za vse misli!', 'car-modrosti' ); ?></p>
				<?php endif; ?>

				<div class="vm-orodja">
					<nav class="vm-razvrsti" aria-label="<?php esc_attr_e( 'Razvrsti odgovore', 'car-modrosti' ); ?>">
						<?php
						$gumbi = array(
							'srcki' => array( 'najljubsi', __( 'Najljubši', 'car-modrosti' ) ),
							'novi'  => array( 'najnovejsi', __( 'Najnovejši', 'car-modrosti' ) ),
						);
						foreach ( $gumbi as $k => $g ) :
							?>
							<a class="vm-deska" href="<?php echo esc_url( add_query_arg( 'razvrsti', $g[0], $osnova ) . '#vm-odgovori' ); ?>" data-red="<?php echo esc_attr( $k ); ?>"<?php echo $k === $red ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $g[1] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $pretekla ) : ?>
						<a class="vm-povezava" href="#vm-pretekla"><?php esc_html_e( 'Pretekla vprašanja', 'car-modrosti' ); ?> <span aria-hidden="true">›</span></a>
					<?php endif; ?>
				</div>

				<?php if ( $odgovori ) : ?>
					<ul class="vm-odgovori" id="vm-odgovori" aria-label="<?php esc_attr_e( 'Odgovori obiskovalcev', 'car-modrosti' ); ?>">
						<?php foreach ( $odgovori as $c ) : ?>
							<?php $st = (int) get_comment_meta( $c->comment_ID, 'car_srcki', true ); ?>
							<li class="vm-odg" data-srcki="<?php echo (int) $st; ?>" data-cas="<?php echo (int) strtotime( $c->comment_date_gmt ); ?>" tabindex="-1">
								<p class="vm-odg-misel"><?php echo esc_html( $c->comment_content ); ?></p>
								<div class="vm-odg-noga">
									<span class="vm-odg-ime"><?php echo esc_html( car_vm_podpis( $c ) ); ?></span>
									<button type="button" class="vm-srcek" data-id="<?php echo (int) $c->comment_ID; ?>" aria-pressed="false">
										<?php echo $srce; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
										<span class="vm-srcek-st"><?php echo (int) $st; ?></span>
										<span><?php esc_html_e( 'tudi meni', 'car-modrosti' ); ?></span>
									</button>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( count( $odgovori ) > $prikazi ) : ?>
						<p class="vm-vec-vrsta"><button type="button" class="vm-vec" hidden><?php esc_html_e( 'Pokaži več odgovorov', 'car-modrosti' ); ?></button></p>
					<?php endif; ?>
				<?php else : ?>
					<p class="vm-prazno" id="vm-odgovori"><?php esc_html_e( 'Še ni objavljenih odgovorov. Bodi prvi, ki deli svojo misel!', 'car-modrosti' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $pretekla ) : ?>
		<section class="vm-pretekla" id="vm-pretekla" aria-labelledby="vm-pretekla-naslov" tabindex="-1">
			<hr class="car-locilo">
			<h2 class="vm-pretekla-naslov" id="vm-pretekla-naslov"><?php esc_html_e( 'Pretekla vprašanja', 'car-modrosti' ); ?></h2>
			<div class="vm-arhiv">
				<?php foreach ( $pretekla as $i => $p ) : ?>
					<?php
					$m    = (string) get_post_meta( $p->ID, 'car_mesec', true );
					$naj  = car_vm_odgovori( $p->ID, 'srcki', 3 );
					$ozn  = $m ? car_vm_ime_meseca( $m ) . ' ' . substr( $m, 0, 4 ) : '';
					?>
					<article class="vm-arhiv-kartica">
						<?php if ( $ozn ) : ?>
							<p class="vm-mesec vm-mesec--<?php echo (int) ( $i % 6 ) + 1; ?>"><span><?php echo esc_html( ucfirst( $ozn ) ); ?></span></p>
						<?php endif; ?>
						<h3 class="vm-arhiv-vprasanje"><?php echo esc_html( get_the_title( $p ) ); ?></h3>
						<?php if ( $naj ) : ?>
							<ul class="vm-arhiv-odg" aria-label="<?php esc_attr_e( 'Najljubši odgovori', 'car-modrosti' ); ?>">
								<?php foreach ( $naj as $c ) : ?>
									<li>
										<p class="vm-arhiv-misel"><?php echo esc_html( $c->comment_content ); ?></p>
										<p class="vm-arhiv-podpis">
											<span><?php echo esc_html( car_vm_podpis( $c ) ); ?></span>
											<span class="vm-arhiv-srcki">
												<?php echo $srce; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
												<?php
												$st = (int) get_comment_meta( $c->comment_ID, 'car_srcki', true );
												/* translators: %d: število srčkov */
												echo '<span class="screen-reader-text">' . esc_html( sprintf( __( 'Tudi meni: %d', 'car-modrosti' ), $st ) ) . '</span><span aria-hidden="true">' . (int) $st . '</span>';
												?>
											</span>
										</p>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="vm-arhiv-misel vm-arhiv-misel--prazno"><?php esc_html_e( 'Ni objavljenih odgovorov.', 'car-modrosti' ); ?></p>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</section>

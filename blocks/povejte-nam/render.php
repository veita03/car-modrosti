<?php
/**
 * Povejte nam – »Povej svojo zgodbo« (snemalnik) + Video kotiček.
 *
 * @package car-modrosti
 */

defined( 'ABSPATH' ) || exit;

$vrste   = car_pn_vrste();
$slike   = get_theme_file_uri( 'assets/images/' );
$koda    = isset( $_GET['pn'] ) ? sanitize_key( wp_unslash( $_GET['pn'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$hvala   = 'hvala' === $koda;
$napaka  = $koda && ! $hvala ? car_pn_sporocilo( $koda ) : '';
$akcija  = add_query_arg( 'action', CAR_PN_AKCIJA, admin_url( 'admin-post.php' ) );
$mb      = static fn( string $v ): string => size_format( car_pn_max_bajtov( $v ) );
$accept  = static fn( array $k ): string => implode( ',', array_map( static fn( $e ) => '.' . $e, $k ) );
$sprejme = array(
	'video' => $accept( $vrste['video']['koncnice'] ) . ',video/*',
	'glas'  => $accept( $vrste['glas']['koncnice'] ) . ',audio/*',
);
$nova    = remove_query_arg( 'pn' );

$ikona = array(
	'mikrofon' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3ZM5.5 11.5a6.5 6.5 0 0 0 13 0M12 18v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
	'nalozi'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 16V5M7.5 9.5 12 5l4.5 4.5M4 15v4h16v-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	'znova'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3M4.5 4v4h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	'predvajaj' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>',
	'film'    => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16v12H4zM4 7l3-3.5h13L17 7M9 4 6.5 7M14 4l-2.5 3M9.5 10.5v6l5-3z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>',
);

$deske = array( 'video' => 'deska-1', 'glas' => 'deska-4', 'zapis' => 'deska-2' );

$koticek = car_pn_koticek_zgodbe();

$wrapper = get_block_wrapper_attributes(
	array(
		'class'          => 'car-povejte',
		'data-akcija'    => $akcija,
		'data-max-video' => (string) car_pn_max_bajtov( 'video' ),
		'data-max-glas'  => (string) car_pn_max_bajtov( 'glas' ),
		'data-sek-video' => (string) $vrste['video']['sekund'],
		'data-sek-glas'  => (string) $vrste['glas']['sekund'],
	)
);
?>
<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

	<section class="pn-uvod" aria-labelledby="pn-uvod-naslov">
		<div class="pn-uvod-besedilo">
			<p class="pn-nadnaslov"><?php esc_html_e( 'Povej svojo zgodbo', 'car-modrosti' ); ?></p>
			<h2 id="pn-uvod-naslov" class="pn-naslov"><?php esc_html_e( 'Z glasom, sliko ali nekaj vrsticami', 'car-modrosti' ); ?></h2>
			<p class="pn-uvod-odstavek"><?php esc_html_e( 'Posnemite kratek video, pošljite glasovno sporočilo ali zapišite, kaj vam pomeni Čar modrosti. Snemate kar v brskalniku, brez aplikacij in brez prijave.', 'car-modrosti' ); ?></p>
			<ul class="pn-zaupanje">
				<li><?php esc_html_e( 'Vse pride zasebno k nam.', 'car-modrosti' ); ?></li>
				<li><?php esc_html_e( 'Na spletu ni nič brez vašega dovoljenja in našega pregleda.', 'car-modrosti' ); ?></li>
				<li><?php esc_html_e( 'Odgovorimo na vaš e-naslov.', 'car-modrosti' ); ?></li>
			</ul>
		</div>
		<div class="pn-tabla">
			<span class="pn-vrv pn-vrv--l" aria-hidden="true"></span>
			<span class="pn-vrv pn-vrv--d" aria-hidden="true"></span>
			<img src="<?php echo esc_url( $slike . 'portal/povejte.webp' ); ?>" width="828" height="270" alt="<?php esc_attr_e( 'Lesena tabla s filmsko klapo: Povejte nam, kaj si mislite o nas', 'car-modrosti' ); ?>" decoding="async">
		</div>
	</section>

	<section id="povej-zgodbo" class="pn-snemalnik" aria-labelledby="pn-vrsta-naslov">

		<div class="pn-hvala"<?php echo $hvala ? '' : ' hidden'; ?> tabindex="-1">
			<p class="pn-hvala-tabla"><span><?php esc_html_e( 'Hvala!', 'car-modrosti' ); ?></span></p>
			<p class="pn-hvala-besedilo"><?php echo esc_html( car_pn_sporocilo( 'hvala' ) ); ?></p>
			<a class="pn-btn pn-btn--mah pn-se-ena" href="<?php echo esc_url( $nova . '#povej-zgodbo' ); ?>"><?php esc_html_e( 'Pošlji še eno zgodbo', 'car-modrosti' ); ?></a>
		</div>

		<form class="pn-forma" method="post" enctype="multipart/form-data" action="<?php echo esc_url( $akcija ); ?>"<?php echo $hvala ? ' hidden' : ''; ?> data-vrsta="video">
			<?php wp_nonce_field( 'car_pn_poslji', 'pn_nonce', false ); ?>
			<input type="hidden" name="pn_cas" value="<?php echo esc_attr( car_pn_casovni_zeton() ); ?>">
			<input type="hidden" name="pn_trajanje" value="0" class="pn-trajanje">

			<fieldset class="pn-vrsta">
				<legend id="pn-vrsta-naslov" class="pn-h3"><?php esc_html_e( 'Kako boste povedali?', 'car-modrosti' ); ?></legend>
				<div class="pn-deske">
					<?php foreach ( $deske as $kljuc => $deska ) : ?>
						<input class="pn-skrito" type="radio" name="pn_vrsta" id="pn-v-<?php echo esc_attr( $kljuc ); ?>" value="<?php echo esc_attr( $kljuc ); ?>" <?php checked( 'video', $kljuc ); ?>>
						<label class="pn-deska" for="pn-v-<?php echo esc_attr( $kljuc ); ?>" style="--pn-d:url(<?php echo esc_url( $slike . 'deske/' . $deska . '.webp' ); ?>)">
							<?php echo esc_html( 'glas' === $kljuc ? __( 'Glas', 'car-modrosti' ) : $vrste[ $kljuc ]['ime'] ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<div class="pn-oder">
				<!-- Video -->
				<div class="pn-zaslon pn-zaslon--video">
					<video class="pn-predogled" playsinline hidden></video>
					<span class="pn-oval" aria-hidden="true"></span>
					<span class="pn-stevec" aria-hidden="true"><span class="pn-pika"></span><span class="pn-stevec-cas"><?php echo esc_html( sprintf( /* translators: %s: m:ss */ __( 'do %s', 'car-modrosti' ), car_pn_cas( $vrste['video']['sekund'] ) ) ); ?></span></span>
					<p class="pn-napotek"><?php esc_html_e( 'Postavite se v okvir in povejte …', 'car-modrosti' ); ?></p>
				</div>

				<!-- Glas -->
				<div class="pn-zaslon pn-zaslon--glas">
					<span class="pn-kresnice" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
					<span class="pn-glas-disk" aria-hidden="true"><?php echo $ikona['mikrofon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<p class="pn-glas-naslov"><?php esc_html_e( 'Povejte z glasom', 'car-modrosti' ); ?></p>
					<p class="pn-glas-podnaslov"><?php echo esc_html( sprintf( /* translators: %s: m:ss */ __( 'Pritisnite gumb in govorite. Do %s minute.', 'car-modrosti' ), car_pn_cas( $vrste['glas']['sekund'] ) ) ); ?></p>
					<span class="pn-val" aria-hidden="true"><?php echo str_repeat( '<i></i>', 36 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<p class="pn-glas-cas" aria-hidden="true">0:00 / <?php echo esc_html( car_pn_cas( $vrste['glas']['sekund'] ) ); ?></p>
					<audio class="pn-poslusaj-zvok" controls hidden></audio>
				</div>

				<!-- Zapis -->
				<div class="pn-zaslon pn-zaslon--zapis">
					<label class="pn-zapis-oznaka" for="pn-zapis"><?php esc_html_e( 'Vaša zgodba', 'car-modrosti' ); ?></label>
					<textarea id="pn-zapis" name="pn_zapis" class="pn-zapis" rows="9" maxlength="<?php echo (int) CAR_PN_MAX_ZAPIS; ?>" aria-describedby="pn-zapis-stevec"></textarea>
					<p id="pn-zapis-stevec" class="pn-zapis-stevec"><?php echo esc_html( sprintf( /* translators: %d: največ znakov */ __( 'Do %d znakov.', 'car-modrosti' ), CAR_PN_MAX_ZAPIS ) ); ?></p>
				</div>

				<div class="pn-upravljanje">
					<button type="button" class="pn-btn pn-znova" hidden><?php echo $ikona['znova']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Posnemi znova', 'car-modrosti' ); ?></span></button>
					<span class="pn-snemaj-ovoj" hidden>
						<button type="button" class="pn-snemaj" aria-describedby="pn-stanje">
							<span class="pn-snemaj-ikona" aria-hidden="true"></span>
							<span class="pn-skrito pn-snemaj-oznaka"><?php esc_html_e( 'Začni snemanje', 'car-modrosti' ); ?></span>
						</button>
						<span class="pn-snemaj-napis" aria-hidden="true"><?php esc_html_e( 'Snemaj', 'car-modrosti' ); ?></span>
					</span>
					<button type="button" class="pn-btn pn-poglej" hidden><?php echo $ikona['predvajaj']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Poglej', 'car-modrosti' ); ?></span></button>
					<label class="pn-btn pn-nalozi">
						<?php echo $ikona['nalozi']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Naloži', 'car-modrosti' ); ?></span>
						<input type="file" name="pn_posnetek" class="pn-datoteka" accept="<?php echo esc_attr( $sprejme['video'] . ',' . $sprejme['glas'] ); ?>" data-video="<?php echo esc_attr( $sprejme['video'] ); ?>" data-glas="<?php echo esc_attr( $sprejme['glas'] ); ?>">
					</label>
				</div>
				<p class="pn-namig">
					<span class="pn-namig-video"><?php echo esc_html( sprintf( /* translators: %s: velikost */ __( 'Ali povlecite posnetek sem · MP4, WEBM ali MOV do %s', 'car-modrosti' ), $mb( 'video' ) ) ); ?></span>
					<span class="pn-namig-glas"><?php echo esc_html( sprintf( /* translators: %s: velikost */ __( 'Ali povlecite posnetek sem · M4A, MP3, OGG, WAV ali WEBM do %s', 'car-modrosti' ), $mb( 'glas' ) ) ); ?></span>
				</p>
				<p id="pn-stanje" class="pn-stanje" role="status" aria-live="polite"></p>
			</div>

			<div class="pn-polja">
				<?php if ( $napaka ) : ?>
					<p class="pn-napaka pn-napaka--streznik" role="alert"><?php echo esc_html( $napaka ); ?></p>
				<?php endif; ?>
				<p class="pn-polje-ovoj">
					<label class="pn-oznaka" for="pn-ime"><?php esc_html_e( 'Vaše ime', 'car-modrosti' ); ?></label>
					<input class="pn-polje" type="text" id="pn-ime" name="pn_ime" required maxlength="80" autocomplete="name">
				</p>
				<p class="pn-polje-ovoj">
					<label class="pn-oznaka" for="pn-eposta"><?php esc_html_e( 'E-pošta za odgovor', 'car-modrosti' ); ?></label>
					<input class="pn-polje" type="email" id="pn-eposta" name="pn_eposta" required maxlength="120" autocomplete="email" aria-describedby="pn-eposta-opis">
					<span id="pn-eposta-opis" class="pn-opis"><?php esc_html_e( 'Samo za naš odgovor. Nikjer je ne objavimo.', 'car-modrosti' ); ?></span>
				</p>
				<p class="pn-polje-ovoj">
					<label class="pn-oznaka" for="pn-naslov"><?php esc_html_e( 'Naslov zgodbe', 'car-modrosti' ); ?> <span class="pn-neobvezno"><?php esc_html_e( '(neobvezno)', 'car-modrosti' ); ?></span></label>
					<input class="pn-polje" type="text" id="pn-naslov" name="pn_naslov" maxlength="120">
				</p>

				<div class="pn-med" aria-hidden="true">
					<label for="pn-spletna"><?php esc_html_e( 'Spletna stran (pustite prazno)', 'car-modrosti' ); ?></label>
					<input type="text" id="pn-spletna" name="pn_spletna" tabindex="-1" autocomplete="off">
				</div>

				<p class="pn-kljukica">
					<input type="checkbox" id="pn-polnoleten" name="pn_polnoleten" value="1" required>
					<label for="pn-polnoleten"><?php esc_html_e( 'Sem polnoleten/a oz. imam soglasje staršev, če v zgodbi nastopajo otroci.', 'car-modrosti' ); ?></label>
				</p>
				<p class="pn-kljukica">
					<input type="checkbox" id="pn-objava" name="pn_objava" value="1" aria-describedby="pn-objava-opis">
					<label for="pn-objava"><?php esc_html_e( 'Dovolim objavo v video kotičku.', 'car-modrosti' ); ?> <span id="pn-objava-opis" class="pn-opis"><?php esc_html_e( 'Neobvezno. Objavimo le pregledane videe.', 'car-modrosti' ); ?></span></label>
				</p>

				<p class="pn-napaka pn-napaka--js" role="alert" hidden></p>

				<button type="submit" class="pn-btn pn-btn--mah pn-poslji"><?php esc_html_e( 'Pošlji zgodbo', 'car-modrosti' ); ?></button>
				<div class="pn-napredek" hidden>
					<span class="pn-napredek-trak" role="progressbar" aria-label="<?php esc_attr_e( 'Pošiljanje', 'car-modrosti' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span></span></span>
					<span class="pn-napredek-besedilo"></span>
				</div>
				<p class="pn-zasebno">
					<?php
					$politika = get_privacy_policy_url();
					esc_html_e( 'Zgodba gre zasebno k ekipi Čar modrosti.', 'car-modrosti' );
					if ( $politika ) {
						echo ' <a href="' . esc_url( $politika ) . '">' . esc_html__( 'Varstvo zasebnosti', 'car-modrosti' ) . '</a>';
					}
					?>
				</p>
			</div>
		</form>
	</section>

	<section class="pn-koticek" aria-labelledby="pn-koticek-naslov">
		<h2 id="pn-koticek-naslov" class="pn-koticek-naslov"><?php esc_html_e( 'Video kotiček', 'car-modrosti' ); ?></h2>
		<p class="pn-koticek-uvod"><?php esc_html_e( 'Kratki posnetki družin, ki so nam dovolile, da jih pokažemo.', 'car-modrosti' ); ?></p>
		<hr class="car-locilo" aria-hidden="true">

		<?php if ( $koticek ) : ?>
			<ul class="pn-videi" role="list">
				<?php
				$poz = array( array( 10, 30 ), array( 45, 60 ), array( 80, 25 ), array( 25, 80 ), array( 65, 45 ), array( 95, 70 ) );
				foreach ( $koticek as $i => $z ) :
					$priponka = (int) get_post_meta( $z->ID, '_car_zgodba_datoteka', true );
					$primer   = (bool) get_post_meta( $z->ID, '_car_zgodba_primer', true );
					if ( ! $primer && ( ! $priponka || ! get_post( $priponka ) ) ) {
						continue;
					}
					$ime   = (string) get_post_meta( $z->ID, '_car_zgodba_ime', true );
					$opis  = (string) get_post_meta( $z->ID, '_car_zgodba_naslov', true );
					$cas   = car_pn_cas( (int) get_post_meta( $z->ID, '_car_zgodba_trajanje', true ) );
					$p     = $poz[ $i % count( $poz ) ];
					$oznak = trim( $ime . ( $opis ? ' · ' . $opis : '' ) );
					?>
					<li class="pn-video">
						<div class="pn-video-okvir" style="--pn-x:<?php echo (int) $p[0]; ?>%;--pn-y:<?php echo (int) $p[1]; ?>%">
							<?php if ( $primer ) : ?>
								<span class="pn-predvajaj pn-predvajaj--primer" aria-hidden="true"><?php echo $ikona['predvajaj']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<span class="pn-primer-oznaka" style="--pn-d:url(<?php echo esc_url( $slike . 'deske/deska-' . ( 1 + $i % 6 ) . '.webp' ); ?>)"><?php esc_html_e( 'Primer', 'car-modrosti' ); ?></span>
							<?php else : ?>
								<button type="button" class="pn-predvajaj" data-src="<?php echo esc_url( car_pn_url_posnetka( $priponka ) ); ?>" data-mime="<?php echo esc_attr( (string) get_post_mime_type( $priponka ) ); ?>">
									<?php echo $ikona['predvajaj']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span class="pn-skrito"><?php echo esc_html( sprintf( /* translators: %s: ime in naslov */ __( 'Predvajaj video: %s', 'car-modrosti' ), $oznak ) ); ?></span>
								</button>
							<?php endif; ?>
							<?php if ( $cas ) : ?>
								<span class="pn-video-cas"><?php echo esc_html( $cas ); ?></span>
							<?php endif; ?>
						</div>
						<p class="pn-video-opis"><b><?php echo esc_html( $ime ); ?></b><?php echo $opis ? ' · ' . esc_html( $opis ) : ''; ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<div class="pn-prazno">
				<span class="pn-prazno-ikona"><?php echo $ikona['film']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<p class="pn-prazno-naslov"><?php esc_html_e( 'Kotiček se šele polni', 'car-modrosti' ); ?></p>
				<p class="pn-prazno-besedilo"><?php esc_html_e( 'Ko nam družine dovolijo objavo in posnetke pregledamo, jih pokažemo tukaj. Morda bo prvi prav vaš?', 'car-modrosti' ); ?></p>
			</div>
		<?php endif; ?>
	</section>
</div>

/**
 * Ustvarjanje – okvir »Podatki o projektu« v administraciji:
 * koraki (dodaj, odstrani, premakni, fotografija), video in predloga iz knjižnice predstavnosti.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $okvir = $( '#car-projekt-podatki' );
		if ( ! $okvir.length || ! window.wp || ! wp.media ) {
			return;
		}
		var $koraki = $okvir.find( '[data-cu-koraki]' );
		var predloga = document.getElementById( 'cu-korak-predloga' );

		function izberi( naslov, vrsta, ok ) {
			var okno = wp.media( {
				title: naslov,
				button: { text: 'Izberi' },
				library: vrsta ? { type: vrsta } : {},
				multiple: false
			} );
			okno.on( 'select', function () {
				ok( okno.state().get( 'selection' ).first().toJSON() );
			} );
			okno.open();
		}

		$okvir.on( 'click', '[data-cu]', function ( e ) {
			var $g = $( this );
			var dejanje = $g.data( 'cu' );
			var $korak = $g.closest( '.cu-korak' );
			e.preventDefault();

			switch ( dejanje ) {
				case 'dodaj':
					var $nov = $( predloga.innerHTML.trim() );
					$koraki.append( $nov );
					$nov.find( 'input[type="text"]' ).first().trigger( 'focus' );
					break;
				case 'odstrani':
					if ( $koraki.children().length > 1 ) {
						$korak.remove();
					} else {
						$korak.find( 'input, textarea' ).val( '' );
						$korak.find( '.cu-predogled' ).text( 'Brez fotografije' );
						$korak.find( '[data-cu="brez-slike"]' ).prop( 'hidden', true );
					}
					break;
				case 'gor':
					$korak.prev().before( $korak );
					$g.trigger( 'focus' );
					break;
				case 'dol':
					$korak.next().after( $korak );
					$g.trigger( 'focus' );
					break;
				case 'slika':
					izberi( 'Fotografija koraka', 'image', function ( a ) {
						var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
						$korak.find( 'input[type="hidden"]' ).val( a.id );
						$korak.find( '.cu-predogled' ).empty().append( $( '<img alt="">' ).attr( 'src', url ) );
						$korak.find( '[data-cu="brez-slike"]' ).prop( 'hidden', false );
					} );
					break;
				case 'brez-slike':
					$korak.find( 'input[type="hidden"]' ).val( '' );
					$korak.find( '.cu-predogled' ).text( 'Brez fotografije' );
					$g.prop( 'hidden', true );
					break;
				case 'video':
					izberi( 'Video projekta', 'video', function ( a ) {
						$( '#cu-video' ).val( a.url );
					} );
					break;
				case 'predloga':
					izberi( 'Predloga za tisk (PDF)', 'application/pdf', function ( a ) {
						$okvir.find( '[data-cu-predloga]' ).val( a.id );
						$okvir.find( '[data-cu-predloga-ime]' ).text( a.title || a.filename );
						$okvir.find( '[data-cu="brez-predloge"]' ).prop( 'hidden', false );
					} );
					break;
				case 'brez-predloge':
					$okvir.find( '[data-cu-predloga]' ).val( '' );
					$okvir.find( '[data-cu-predloga-ime]' ).text( 'Ni predloge' );
					$g.prop( 'hidden', true );
					break;
			}
		} );
	} );
}( jQuery ) );

/* Resource edit screen: show the right fields and pick a PDF from the Media Library. */
( function ( $ ) {
	'use strict';

	var i18n = window.sgkAdmin || {};

	function syncType() {
		var type = $( 'input[name="sgk_type"]:checked' ).val() || 'video';
		$( '[data-sgk-show]' ).each( function () {
			$( this ).toggle( $( this ).data( 'sgkShow' ) === type );
		} );
	}

	$( function () {
		$( document ).on( 'change', 'input[name="sgk_type"]', syncType );
		syncType();

		var frame;
		$( '#sgk_pdf_choose' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: i18n.chooseTitle,
					button: { text: i18n.chooseButton },
					library: { type: 'application/pdf' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var file = frame.state().get( 'selection' ).first().toJSON();
					if ( file.mime !== 'application/pdf' ) {
						window.alert( i18n.notPdf );
						return;
					}
					$( '#sgk_pdf_id' ).val( file.id );
					$( '#sgk_pdf_name' ).text( file.filename || file.title );
					$( '#sgk_pdf_remove' ).prop( 'hidden', false );
				} );
			}
			frame.open();
		} );

		$( '#sgk_pdf_remove' ).on( 'click', function ( e ) {
			e.preventDefault();
			$( '#sgk_pdf_id' ).val( '' );
			$( '#sgk_pdf_name' ).text( i18n.nonePicked );
			$( this ).prop( 'hidden', true );
		} );
	} );
} )( jQuery );

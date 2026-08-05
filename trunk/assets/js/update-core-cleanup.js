( function ( $ ) {
	'use strict';

	$( function () {
		var settings = window.nnaxAdminUpdateCleanup || {};

		if ( settings.hideCore ) {
			$( 'form[name="upgrade"]' ).each( function () {
				$( this ).prevUntil( 'h1, h2, hr' ).remove();
				$( this ).prev( 'h2' ).remove();
				$( this ).remove();
			} );
			$( '.update-core-reinstall-container' ).remove();
		}

		if ( settings.hideTranslations ) {
			$( 'form[name="upgrade-translations"]' ).each( function () {
				var form = $( this );
				form.prev( 'p' ).remove();
				form.prev( 'h2' ).remove();
				form.remove();
			} );
		}

		if ( settings.hidePlugins ) {
			$( '#update-plugins-table' ).parent( 'form' ).each( function () {
				$( this ).prev( 'p' ).remove();
				$( this ).prev( 'h2' ).remove();
				$( this ).remove();
			} );
		}

		if ( settings.hideThemes ) {
			$( '#update-themes-table' ).parent( 'form' ).each( function () {
				$( this ).prev( 'p' ).remove();
				$( this ).prev( 'h2' ).remove();
				$( this ).remove();
			} );
		}
	} );
}( jQuery ) );

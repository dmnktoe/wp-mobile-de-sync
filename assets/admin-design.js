( function ( $ ) {
	'use strict';

	var config = window.wmdsDesign || {};
	var form = document.querySelector( '.wmds-design__form form' );
	var page = document.querySelector( '.wmds-design__page' );
	var warning = document.querySelector( '.wmds-design__warning' );
	var scope = page ? page.querySelector( '.wmds-scope' ) : null;
	var timer = null;
	var latest = 0;

	if ( ! $ || ! $.fn.wpColorPicker || ! form || ! scope || ! window.fetch || ! window.FormData ) {
		return;
	}

	function apply( data ) {
		scope.removeAttribute( 'style' );
		Object.keys( data.properties || {} ).forEach( function ( name ) {
			scope.style.setProperty( name, data.properties[ name ] );
		} );
		page.classList.toggle( 'wmds-dark', !! data.dark );
		if ( warning ) {
			warning.hidden = !! data.readable;
		}
	}

	function refresh() {
		var body = new window.FormData( form );
		var ticket = ++latest;

		body.set( 'action', 'wmds_style_preview' );
		body.set( 'nonce', config.nonce );

		window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( answer ) {
				if ( ticket === latest && answer && answer.success ) {
					apply( answer.data );
				}
			} )
			.catch( function () {} );
	}

	function schedule() {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, 150 );
	}

	$( form ).find( '.wmds-colour' ).wpColorPicker( {
		palettes: config.palette,
		change: schedule,
		clear: schedule
	} );

	form.addEventListener( 'change', schedule );
	form.addEventListener( 'input', schedule );
}( window.jQuery ) );

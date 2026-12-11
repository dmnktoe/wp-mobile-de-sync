( function () {
	'use strict';

	function toNumber( value, fallback ) {
		var parsed = parseFloat( value );

		return isNaN( parsed ) ? fallback : parsed;
	}

	function format( value, plain ) {
		if ( plain ) {
			return String( Math.round( Number( value ) ) );
		}

		try {
			return Number( value ).toLocaleString( document.documentElement.lang || undefined );
		} catch ( error ) {
			return String( value );
		}
	}

	function setUpRange( field ) {
		var low = field.querySelector( '[data-wmds-range-slider="min"]' );
		var high = field.querySelector( '[data-wmds-range-slider="max"]' );
		var lowInput = field.querySelector( '[data-wmds-range-input="min"]' );
		var highInput = field.querySelector( '[data-wmds-range-input="max"]' );
		var readout = field.querySelector( '[data-wmds-range-readout]' );
		var fill = field.querySelector( '[data-wmds-range-fill]' );

		if ( ! low || ! high || ! lowInput || ! highInput ) {
			return;
		}

		var plain = field.hasAttribute( 'data-plain' );
		var unit = field.getAttribute( 'data-unit' ) || '';
		var floor = toNumber( field.getAttribute( 'data-min' ), 0 );
		var ceiling = toNumber( field.getAttribute( 'data-max' ), 0 );
		var span = ceiling - floor;

		function paint() {
			var from = toNumber( low.value, floor );
			var to = toNumber( high.value, ceiling );

			if ( readout ) {
				readout.textContent = format( from, plain ) + ' – ' + format( to, plain ) + ( unit ? ' ' + unit : '' );
			}

			if ( fill && span > 0 ) {
				fill.style.left = ( ( from - floor ) / span ) * 100 + '%';
				fill.style.right = ( ( ceiling - to ) / span ) * 100 + '%';
			}
		}

		function fromSliders() {
			if ( toNumber( low.value, floor ) > toNumber( high.value, ceiling ) ) {
				var swap = low.value;
				low.value = high.value;
				high.value = swap;
			}

			lowInput.value = ( toNumber( low.value, floor ) > floor ) ? low.value : '';
			highInput.value = ( toNumber( high.value, ceiling ) < ceiling ) ? high.value : '';

			paint();
		}

		function fromInputs() {
			low.value = ( '' === lowInput.value ) ? floor : lowInput.value;
			high.value = ( '' === highInput.value ) ? ceiling : highInput.value;

			paint();
		}

		low.addEventListener( 'input', fromSliders );
		high.addEventListener( 'input', fromSliders );
		lowInput.addEventListener( 'change', fromInputs );
		highInput.addEventListener( 'change', fromInputs );

		field.classList.add( 'wmds-facet--enhanced' );
		paint();
	}

	function setUpForm( form ) {
		var ranges = form.querySelectorAll( '[data-wmds-range]' );
		var index;

		for ( index = 0; index < ranges.length; index++ ) {
			setUpRange( ranges[ index ] );
		}

		var sort = form.querySelector( 'select[name$="_sort"]' );

		function prune() {
			var fields = form.querySelectorAll( 'input[name], select[name]' );
			var field;
			var index;

			for ( index = 0; index < fields.length; index++ ) {
				field = fields[ index ];

				if ( 'hidden' === field.type || 'checkbox' === field.type || 'radio' === field.type ) {
					if ( ( 'checkbox' === field.type || 'radio' === field.type ) && field.checked && '' === field.value ) {
						field.disabled = true;
					}
					continue;
				}

				if ( '' === field.value || ( field === sort && 0 === field.selectedIndex ) ) {
					field.disabled = true;
				}
			}

			window.setTimeout( function () {
				for ( index = 0; index < fields.length; index++ ) {
					fields[ index ].disabled = false;
				}
			}, 0 );
		}

		form.addEventListener( 'submit', prune );

		function submitSort() {
			if ( form.requestSubmit ) {
				form.requestSubmit();
			} else {
				prune();
				form.submit();
			}
		}

		if ( sort ) {
			if ( window.jQuery ) {
				window.jQuery( sort ).on( 'change', submitSort );
			} else {
				sort.addEventListener( 'change', submitSort );
			}
		}

		setUpLogos( form );
		setUpSheet( form );
		setUpCounts( form, sort );
		setUpLive( form, sort );

		form.classList.add( 'wmds-facets--enhanced' );
	}

	function setUpLogos( form ) {
		var wraps = form.querySelectorAll( '.wmds-select--logo' );
		var index;

		function watch( wrap ) {
			var select = wrap.querySelector( 'select' );
			var logo = wrap.querySelector( '.wmds-select__logo' );

			if ( ! select || ! logo ) {
				return;
			}

			function update() {
				var option = select.options[ select.selectedIndex ];
				var url = option ? option.getAttribute( 'data-logo' ) : '';

				if ( url ) {
					logo.src = url;
					logo.hidden = false;
					wrap.classList.add( 'wmds-select--has-logo' );
				} else {
					logo.hidden = true;
					wrap.classList.remove( 'wmds-select--has-logo' );
				}
			}

			if ( window.jQuery ) {
				window.jQuery( select ).on( 'change', update );
			} else {
				select.addEventListener( 'change', update );
			}
		}

		for ( index = 0; index < wraps.length; index++ ) {
			watch( wraps[ index ] );
		}
	}

	function setUpCounts( form, sort ) {
		var url = form.getAttribute( 'data-wmds-facets-counts' );
		var button = form.querySelector( '[data-wmds-facets-submit]' );
		var numbers = form.hasAttribute( 'data-wmds-counts' );
		var timer = 0;
		var ticket = 0;

		if ( ! url || ! window.fetch || ! window.FormData || ! window.URLSearchParams ) {
			return;
		}

		function query() {
			var params = new window.URLSearchParams();

			new window.FormData( form ).forEach( function ( value, name ) {
				if ( '' !== value ) {
					params.append( name, value );
				}
			} );

			return params.toString();
		}

		function updatePills( name, entries ) {
			var inputs = form.querySelectorAll( 'input[name="' + name + '"], input[name="' + name + '[]"]' );
			var index;

			for ( index = 0; index < inputs.length; index++ ) {
				var input = inputs[ index ];
				var entry = entries[ input.value ];
				var pill = input.closest( '.wmds-pill' );
				var count = pill ? pill.querySelector( '.wmds-pill__count' ) : null;
				var empty = ! entry || ( 0 === entry.count && ! input.checked );

				if ( '' === input.value ) {
					continue;
				}

				if ( count ) {
					count.textContent = entry ? entry.text : '0';
				}

				input.disabled = empty;

				if ( pill ) {
					pill.classList.toggle( 'wmds-pill--empty', empty );
				}
			}
		}

		function updateSelect( select, list ) {
			var chosen = select.value;
			var index;

			while ( select.options.length > 1 ) {
				select.remove( 1 );
			}

			for ( index = 0; index < list.length; index++ ) {
				var entry = list[ index ];

				if ( 0 === entry.count && entry.value !== chosen ) {
					continue;
				}

				var option = new window.Option( numbers ? entry.value + ' (' + entry.text + ')' : entry.value, entry.value, false, entry.value === chosen );

				if ( entry.logo ) {
					option.setAttribute( 'data-logo', entry.logo );
				}

				select.add( option );
			}

			select.value = chosen;
		}

		function apply( data ) {
			var key;

			for ( key in data.facets ) {
				if ( ! Object.prototype.hasOwnProperty.call( data.facets, key ) ) {
					continue;
				}

				var name = 'wmds_' + key;
				var list = data.facets[ key ];
				var entries = {};
				var index;

				for ( index = 0; index < list.length; index++ ) {
					entries[ list[ index ].value ] = list[ index ];
				}

				var select = form.querySelector( 'select[name="' + name + '"]' );

				if ( select ) {
					updateSelect( select, list );
				} else {
					updatePills( name, entries );
				}
			}

			if ( button && data.button ) {
				button.textContent = data.button;
			}
		}

		function refresh() {
			var mine = ++ticket;

			if ( ! document.documentElement.contains( form ) ) {
				return;
			}

			form.setAttribute( 'aria-busy', 'true' );

			window.fetch( url + '&' + query(), { credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.ok ? response.json() : null;
				} )
				.then( function ( body ) {
					if ( mine === ticket && body && body.success && body.data ) {
						apply( body.data );
					}
				} )
				.catch( function () {} )
				.then( function () {
					if ( mine === ticket ) {
						form.removeAttribute( 'aria-busy' );
					}
				} );
		}

		function schedule( event, delay ) {
			if ( ( event && event.target === sort ) || ( 'change' === event.type && appliesItself( form ) ) ) {
				return;
			}

			window.clearTimeout( timer );
			timer = window.setTimeout( refresh, delay );
		}

		form.addEventListener( 'change', function ( event ) {
			schedule( event, 150 );
		} );

		form.addEventListener( 'input', function ( event ) {
			if ( 'search' === event.target.type || 'text' === event.target.type ) {
				schedule( event, 400 );
			}
		} );

		if ( window.jQuery ) {
			window.jQuery( form ).on( 'change', 'select', function ( event ) {
				schedule( event, 150 );
			} );
		}
	}

	var pending = 0;
	var shown = window.location.href.split( '#' )[ 0 ];

	function canGoLive( url ) {
		var target;

		if ( ! window.fetch || ! window.DOMParser || ! window.history || ! window.history.pushState || ! window.URL ) {
			return false;
		}

		if ( ! document.querySelector( '[data-wmds-swap="results"]' ) ) {
			return false;
		}

		try {
			target = new window.URL( url, window.location.href );
		} catch ( error ) {
			return false;
		}

		return target.origin === window.location.origin && listPath( target.pathname ) === listPath( window.location.pathname );
	}

	function listPath( path ) {
		return path.replace( /\/(?:page\/)?\d+\/?$/, '/' ).replace( /\/?$/, '/' );
	}

	function appliesItself( form ) {
		return canGoLive( formUrl( form ) ) && ! document.documentElement.classList.contains( 'wmds-locked' );
	}

	function formUrl( form ) {
		var action = ( form.getAttribute( 'action' ) || window.location.href ).split( '#' )[ 0 ].split( '?' )[ 0 ];
		var sort = form.querySelector( 'select[name$="_sort"]' );
		var params = new window.URLSearchParams();
		var query;

		new window.FormData( form ).forEach( function ( value, name ) {
			if ( '' === value || ( sort && name === sort.name && 0 === sort.selectedIndex ) ) {
				return;
			}

			params.append( name, value );
		} );

		query = params.toString();

		return action + ( query ? '?' + query : '' );
	}

	function remember() {
		var active = document.activeElement;
		var form = active && active.closest ? active.closest( '[data-wmds-facets]' ) : null;

		if ( ! form || ! active.name ) {
			return null;
		}

		return {
			form: Array.prototype.indexOf.call( document.querySelectorAll( '[data-wmds-facets]' ), form ),
			name: active.name,
			value: 'checkbox' === active.type || 'radio' === active.type ? active.value : null,
		};
	}

	function restore( focus ) {
		var form;
		var fields;
		var index;

		if ( ! focus ) {
			return;
		}

		form = document.querySelectorAll( '[data-wmds-facets]' )[ focus.form ];
		fields = form ? form.querySelectorAll( '[name]' ) : [];

		for ( index = 0; index < fields.length; index++ ) {
			if ( fields[ index ].name === focus.name && ( null === focus.value || fields[ index ].value === focus.value ) ) {
				fields[ index ].focus( { preventScroll: true } );
				return;
			}
		}
	}

	function swap( doc ) {
		var regions = document.querySelectorAll( '[data-wmds-swap]' );
		var forms = document.querySelectorAll( '[data-wmds-facets]' );
		var fresh = doc.querySelectorAll( '[data-wmds-facets]' );
		var index;

		for ( index = 0; index < regions.length; index++ ) {
			var replacement = doc.querySelector( '[data-wmds-swap="' + regions[ index ].getAttribute( 'data-wmds-swap' ) + '"]' );

			if ( replacement ) {
				regions[ index ].parentNode.replaceChild( document.importNode( replacement, true ), regions[ index ] );
			}
		}

		for ( index = 0; index < forms.length && index < fresh.length; index++ ) {
			var form = document.importNode( fresh[ index ], true );

			forms[ index ].dispatchEvent( new window.CustomEvent( 'wmds-close' ) );

			forms[ index ].parentNode.replaceChild( form, forms[ index ] );
			setUpForm( form );
		}

		document.documentElement.classList.remove( 'wmds-locked' );

		if ( doc.title ) {
			document.title = doc.title;
		}
	}

	function reveal( results ) {
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		if ( ! results ) {
			return;
		}

		results.setAttribute( 'tabindex', '-1' );

		if ( results.getBoundingClientRect().top < 0 ) {
			results.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'start' } );
		}

		results.focus( { preventScroll: true } );
	}

	function go( url, push, toResults ) {
		var mine = ++pending;
		var results = document.querySelector( '[data-wmds-swap="results"]' );

		if ( results ) {
			results.setAttribute( 'aria-busy', 'true' );
		}

		window.fetch( url, { credentials: 'same-origin', headers: { Accept: 'text/html' } } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}

				return response.text();
			} )
			.then( function ( html ) {
				var doc;
				var focus;

				if ( mine !== pending ) {
					return;
				}

				doc = new window.DOMParser().parseFromString( html, 'text/html' );

				if ( ! doc.querySelector( '[data-wmds-swap="results"]' ) ) {
					throw new Error( 'no results' );
				}

				focus = remember();
				swap( doc );

				if ( push ) {
					window.history.pushState( null, '', url );
				}

				shown = window.location.href.split( '#' )[ 0 ];

				if ( toResults ) {
					reveal( document.querySelector( '[data-wmds-swap="results"]' ) );
				} else {
					restore( focus );
				}
			} )
			.catch( function () {
				if ( mine === pending ) {
					window.location.href = url;
				}
			} );
	}

	function setUpLive( form, sort ) {
		var timer = 0;

		function apply( event ) {
			if ( event.target === sort || 'search' === event.target.type || 'text' === event.target.type || ! appliesItself( form ) ) {
				return;
			}

			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				if ( document.documentElement.contains( form ) ) {
					go( formUrl( form ), true, false );
				}
			}, 300 );
		}

		form.addEventListener( 'submit', function ( event ) {
			var url = formUrl( form );

			if ( ! canGoLive( url ) ) {
				return;
			}

			event.preventDefault();
			window.clearTimeout( timer );
			go( url, true, false );
		} );

		form.addEventListener( 'change', apply );

		if ( window.jQuery ) {
			window.jQuery( form ).on( 'change', 'select', function ( event ) {
				apply( event );
			} );
		}
	}

	function setUpLinks() {
		document.addEventListener( 'click', function ( event ) {
			var link = event.target && event.target.closest ? event.target.closest( 'a[href]' ) : null;
			var paging;

			if ( ! link || event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target ) {
				return;
			}

			paging = !! link.closest( '[data-wmds-swap="results"] .wmds-pagination' );

			if ( ! paging && ! link.closest( '.wmds-facets__chips, .wmds-facets__buttons, [data-wmds-swap="results"] .wmds-empty' ) ) {
				return;
			}

			if ( ! canGoLive( link.href ) ) {
				return;
			}

			event.preventDefault();
			go( link.href, true, paging );
		} );

		window.addEventListener( 'popstate', function () {
			var url = window.location.href.split( '#' )[ 0 ];

			if ( url !== shown && canGoLive( url ) ) {
				go( url, false, false );
			}
		} );
	}

	function setUpSheet( form ) {
		var opener = form.querySelector( '[data-wmds-facets-open]' );
		var panel = form.querySelector( '[data-wmds-facets-panel]' );
		var closer = form.querySelector( '[data-wmds-facets-close]' );
		var narrow = window.matchMedia ? window.matchMedia( '(max-width: 640px)' ) : null;

		if ( ! opener || ! panel ) {
			return;
		}

		function focusable() {
			var nodes = panel.querySelectorAll( 'a[href], button, input, select, textarea, summary, [tabindex]:not([tabindex="-1"])' );
			var out = [];
			var index;

			for ( index = 0; index < nodes.length; index++ ) {
				if ( ! nodes[ index ].disabled && nodes[ index ].offsetParent !== null ) {
					out.push( nodes[ index ] );
				}
			}

			return out;
		}

		function onKey( event ) {
			if ( 'Escape' === event.key || 'Esc' === event.key ) {
				hide( true );
				return;
			}

			if ( 'Tab' !== event.key ) {
				return;
			}

			var items = focusable();

			if ( ! items.length ) {
				return;
			}

			var first = items[ 0 ];
			var last = items[ items.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}

		var closed = [];
		var spot = null;
		var inline = null;
		var tokens = [ 'accent', 'canvas', 'control', 'danger', 'gap', 'line', 'line-strong', 'muted', 'on-accent', 'positive', 'radius', 'radius-md', 'radius-sm', 'ring', 'shadow', 'shadow-lg', 'surface' ];

		function lift() {
			var style = window.getComputedStyle( form );
			var index;

			if ( spot || form.parentNode === document.body ) {
				return;
			}

			inline = form.getAttribute( 'style' );
			for ( index = 0; index < tokens.length; index++ ) {
				form.style.setProperty( '--wmds-' + tokens[ index ], style.getPropertyValue( '--wmds-' + tokens[ index ] ) );
			}

			spot = document.createElement( 'div' );
			spot.style.height = form.offsetHeight + 'px';
			form.parentNode.insertBefore( spot, form );
			document.body.appendChild( form );
		}

		function drop() {
			if ( ! spot ) {
				return;
			}

			spot.parentNode.insertBefore( form, spot );
			spot.parentNode.removeChild( spot );
			spot = null;

			if ( null === inline ) {
				form.removeAttribute( 'style' );
			} else {
				form.setAttribute( 'style', inline );
			}
		}

		function show() {
			var more = form.querySelectorAll( '[data-wmds-facets-more]' );
			var index;

			closed = [];
			for ( index = 0; index < more.length; index++ ) {
				if ( ! more[ index ].open ) {
					closed.push( more[ index ] );
					more[ index ].open = true;
				}
			}

			lift();
			form.classList.add( 'wmds-facets--open' );
			document.documentElement.classList.add( 'wmds-locked' );
			opener.setAttribute( 'aria-expanded', 'true' );
			panel.setAttribute( 'role', 'dialog' );
			panel.setAttribute( 'aria-modal', 'true' );
			document.addEventListener( 'keydown', onKey );

			( closer || panel ).focus();
		}

		function hide( restore ) {
			var index;

			if ( ! form.classList.contains( 'wmds-facets--open' ) ) {
				return;
			}

			for ( index = 0; index < closed.length; index++ ) {
				closed[ index ].open = false;
			}
			closed = [];

			form.classList.remove( 'wmds-facets--open' );
			drop();
			document.documentElement.classList.remove( 'wmds-locked' );
			opener.setAttribute( 'aria-expanded', 'false' );
			panel.removeAttribute( 'role' );
			panel.removeAttribute( 'aria-modal' );
			document.removeEventListener( 'keydown', onKey );

			if ( restore ) {
				opener.focus();
			}
		}

		opener.addEventListener( 'click', show );

		form.addEventListener( 'wmds-close', function () {
			hide( false );
		} );

		if ( closer ) {
			closer.addEventListener( 'click', function () {
				hide( true );
			} );
		}

		form.addEventListener( 'submit', function () {
			document.documentElement.classList.remove( 'wmds-locked' );
		} );

		window.addEventListener( 'pageshow', function () {
			hide( false );
		} );

		if ( narrow ) {
			var onChange = function ( query ) {
				if ( ! query.matches ) {
					hide( false );
				}
			};

			if ( narrow.addEventListener ) {
				narrow.addEventListener( 'change', onChange );
			} else if ( narrow.addListener ) {
				narrow.addListener( onChange );
			}
		}
	}

	function init() {
		var forms = document.querySelectorAll( '[data-wmds-facets]' );
		var index;

		for ( index = 0; index < forms.length; index++ ) {
			setUpForm( forms[ index ] );
		}

		setUpLinks();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

( function () {
	'use strict';

	var ICON = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="PATH"/></svg>';
	var PREV = 'M15 5l-7 7 7 7';
	var NEXT = 'M9 5l7 7-7 7';
	var CLOSE = 'M6 6l12 12M18 6L6 18';
	var SWIPE = 40;

	function button( className, label, path ) {
		var element = document.createElement( 'button' );

		element.type = 'button';
		element.className = className;
		element.setAttribute( 'aria-label', label );
		element.innerHTML = ICON.replace( 'PATH', path );

		return element;
	}

	function swipe( element, step ) {
		var startX = null;
		var startY = 0;
		var passive = { passive: true };

		element.addEventListener( 'touchstart', function ( event ) {
			if ( 1 !== event.touches.length ) {
				startX = null;
				return;
			}

			startX = event.touches[ 0 ].clientX;
			startY = event.touches[ 0 ].clientY;
		}, passive );

		element.addEventListener( 'touchend', function ( event ) {
			var touch = event.changedTouches[ 0 ];
			var deltaX;
			var deltaY;

			if ( null === startX || ! touch ) {
				return;
			}

			deltaX = touch.clientX - startX;
			deltaY = touch.clientY - startY;
			startX = null;

			if ( Math.abs( deltaX ) > SWIPE && Math.abs( deltaX ) > Math.abs( deltaY ) * 1.5 ) {
				step( deltaX < 0 ? 1 : -1 );
			}
		}, passive );
	}

	function preload( src ) {
		var image;

		if ( src ) {
			image = new Image();
			image.src = src;
		}
	}

	function Lightbox( slides, labels, onClose ) {
		var self = this;

		this.slides = slides;
		this.current = 0;
		this.onClose = onClose;
		this.opener = null;

		this.element = document.createElement( 'div' );
		this.element.className = 'wmds-scope wmds-lightbox';
		this.element.setAttribute( 'role', 'dialog' );
		this.element.setAttribute( 'aria-modal', 'true' );
		this.element.setAttribute( 'aria-label', labels.dialog );
		this.element.hidden = true;

		this.figure = document.createElement( 'figure' );
		this.figure.className = 'wmds-lightbox__stage';

		this.image = document.createElement( 'img' );
		this.image.className = 'wmds-lightbox__image';
		this.image.alt = '';
		this.figure.appendChild( this.image );

		this.counter = document.createElement( 'figcaption' );
		this.counter.className = 'wmds-lightbox__counter';
		this.counter.setAttribute( 'aria-live', 'polite' );
		this.figure.appendChild( this.counter );

		this.close = button( 'wmds-lightbox__close', labels.close, CLOSE );
		this.element.appendChild( this.close );
		this.element.appendChild( this.figure );

		if ( slides.length > 1 ) {
			this.previous = button( 'wmds-lightbox__nav wmds-lightbox__nav--prev', labels.prev, PREV );
			this.next = button( 'wmds-lightbox__nav wmds-lightbox__nav--next', labels.next, NEXT );
			this.element.appendChild( this.previous );
			this.element.appendChild( this.next );
			this.strip = this.thumbnails();
			this.element.appendChild( this.strip );

			this.previous.addEventListener( 'click', function () {
				self.show( self.current - 1 );
			} );
			this.next.addEventListener( 'click', function () {
				self.show( self.current + 1 );
			} );
			swipe( this.figure, function ( step ) {
				self.show( self.current + step );
			} );
		}

		this.close.addEventListener( 'click', function () {
			self.hide();
		} );

		this.element.addEventListener( 'click', function ( event ) {
			if ( event.target === self.element || event.target === self.figure ) {
				self.hide();
			}
		} );

		this.keydown = function ( event ) {
			self.key( event );
		};

		document.body.appendChild( this.element );
	}

	Lightbox.prototype.thumbnails = function () {
		var self = this;
		var list = document.createElement( 'ul' );
		var index;

		list.className = 'wmds-lightbox__thumbs';

		function add( position ) {
			var item = document.createElement( 'li' );
			var control = document.createElement( 'button' );
			var picture = document.createElement( 'img' );

			control.type = 'button';
			control.setAttribute( 'aria-label', ( position + 1 ) + ' / ' + self.slides.length );
			picture.src = self.slides[ position ].thumb;
			picture.alt = '';
			picture.loading = 'lazy';
			control.appendChild( picture );
			control.addEventListener( 'click', function () {
				self.show( position );
			} );
			item.appendChild( control );
			list.appendChild( item );
		}

		for ( index = 0; index < this.slides.length; index++ ) {
			add( index );
		}

		return list;
	};

	Lightbox.prototype.show = function ( index ) {
		var count = this.slides.length;
		var slide;
		var buttons;
		var position;

		this.current = ( index + count ) % count;
		slide = this.slides[ this.current ];

		this.image.src = slide.zoom;
		this.image.alt = slide.alt;
		this.counter.textContent = count > 1 ? ( this.current + 1 ) + ' / ' + count : '';

		if ( this.strip ) {
			buttons = this.strip.querySelectorAll( 'button' );
			for ( position = 0; position < buttons.length; position++ ) {
				buttons[ position ].classList.toggle( 'is-current', position === this.current );
				buttons[ position ].setAttribute( 'aria-current', position === this.current ? 'true' : 'false' );
			}
			if ( buttons[ this.current ].scrollIntoView ) {
				buttons[ this.current ].scrollIntoView( { block: 'nearest', inline: 'nearest' } );
			}
		}

		if ( count > 1 ) {
			preload( this.slides[ ( this.current + 1 ) % count ].zoom );
			preload( this.slides[ ( this.current - 1 + count ) % count ].zoom );
		}
	};

	Lightbox.prototype.open = function ( index ) {
		this.opener = document.activeElement;
		this.element.hidden = false;
		document.documentElement.classList.add( 'wmds-lightbox-open' );
		document.addEventListener( 'keydown', this.keydown );
		this.show( index );
		this.close.focus();
	};

	Lightbox.prototype.hide = function () {
		if ( this.element.hidden ) {
			return;
		}

		this.element.hidden = true;
		document.documentElement.classList.remove( 'wmds-lightbox-open' );
		document.removeEventListener( 'keydown', this.keydown );

		if ( this.onClose ) {
			this.onClose( this.current );
		}
		if ( this.opener && this.opener.focus ) {
			this.opener.focus();
		}
	};

	Lightbox.prototype.key = function ( event ) {
		var focusable;
		var first;
		var last;

		if ( 'Escape' === event.key || 'Esc' === event.key ) {
			event.preventDefault();
			this.hide();
		} else if ( 'ArrowLeft' === event.key && this.slides.length > 1 ) {
			event.preventDefault();
			this.show( this.current - 1 );
		} else if ( 'ArrowRight' === event.key && this.slides.length > 1 ) {
			event.preventDefault();
			this.show( this.current + 1 );
		} else if ( 'Tab' === event.key ) {
			focusable = this.element.querySelectorAll( 'button' );
			first = focusable[ 0 ];
			last = focusable[ focusable.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			} else if ( ! this.element.contains( document.activeElement ) ) {
				event.preventDefault();
				first.focus();
			}
		}
	};

	function setUpGallery( gallery ) {
		var main = gallery.querySelector( '[data-wmds-gallery-main]' );
		var frame = gallery.querySelector( '[data-wmds-gallery-link]' );
		var thumbs = gallery.querySelectorAll( '[data-wmds-gallery-thumb]' );
		var labels = {
			prev: gallery.getAttribute( 'data-label-prev' ) || 'Previous image',
			next: gallery.getAttribute( 'data-label-next' ) || 'Next image',
			close: gallery.getAttribute( 'data-label-close' ) || 'Close',
			dialog: gallery.getAttribute( 'data-label-dialog' ) || 'Pictures',
			zoom: gallery.getAttribute( 'data-label-zoom' ) || 'Show the picture in full size'
		};
		var slides = [];
		var current = 0;
		var lightbox = null;
		var counter;
		var stage;
		var index;

		if ( ! main || ! frame ) {
			return;
		}

		for ( index = 0; index < thumbs.length; index++ ) {
			slides.push( {
				src: thumbs[ index ].getAttribute( 'data-full' ),
				zoom: thumbs[ index ].getAttribute( 'data-zoom' ) || thumbs[ index ].getAttribute( 'data-full' ),
				thumb: thumbs[ index ].querySelector( 'img' ) ? thumbs[ index ].querySelector( 'img' ).src : thumbs[ index ].getAttribute( 'data-full' ),
				alt: thumbs[ index ].querySelector( 'img' ) ? thumbs[ index ].querySelector( 'img' ).alt : ''
			} );
		}

		if ( ! slides.length ) {
			slides.push( {
				src: main.src,
				zoom: frame.getAttribute( 'data-zoom' ) || frame.href,
				thumb: main.src,
				alt: main.alt
			} );
		}

		function show( position ) {
			var slide;
			var item;

			current = ( position + slides.length ) % slides.length;
			slide = slides[ current ];

			if ( ! slide.src ) {
				return;
			}

			main.src = slide.src;
			main.alt = slide.alt || main.alt;
			frame.href = slide.zoom;

			for ( item = 0; item < thumbs.length; item++ ) {
				thumbs[ item ].classList.toggle( 'is-current', item === current );
				thumbs[ item ].setAttribute( 'aria-current', item === current ? 'true' : 'false' );
			}

			if ( counter ) {
				counter.textContent = ( current + 1 ) + ' / ' + slides.length;
			}

			if ( thumbs[ current ] && thumbs[ current ].scrollIntoView && gallery.classList.contains( 'wmds-gallery--enhanced' ) ) {
				thumbs[ current ].scrollIntoView( { block: 'nearest', inline: 'nearest' } );
			}
		}

		function zoom() {
			if ( ! lightbox ) {
				lightbox = new Lightbox( slides, labels, function ( position ) {
					show( position );
				} );
			}

			lightbox.open( current );
		}

		function bind( position ) {
			thumbs[ position ].addEventListener( 'click', function ( event ) {
				event.preventDefault();
				show( position );
			} );
		}

		for ( index = 0; index < thumbs.length; index++ ) {
			bind( index );
		}

		stage = document.createElement( 'div' );
		stage.className = 'wmds-gallery__stage';
		frame.parentNode.insertBefore( stage, frame );
		stage.appendChild( frame );

		frame.setAttribute( 'aria-label', labels.zoom );
		frame.setAttribute( 'aria-haspopup', 'dialog' );
		frame.addEventListener( 'click', function ( event ) {
			if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || 0 !== event.button ) {
				return;
			}

			event.preventDefault();
			zoom();
		} );

		if ( slides.length > 1 ) {
			var previous = button( 'wmds-gallery__nav wmds-gallery__nav--prev', labels.prev, PREV );
			var next = button( 'wmds-gallery__nav wmds-gallery__nav--next', labels.next, NEXT );

			counter = document.createElement( 'span' );
			counter.className = 'wmds-gallery__counter';
			counter.setAttribute( 'aria-live', 'polite' );

			stage.appendChild( previous );
			stage.appendChild( next );
			stage.appendChild( counter );

			previous.addEventListener( 'click', function () {
				show( current - 1 );
			} );
			next.addEventListener( 'click', function () {
				show( current + 1 );
			} );

			stage.addEventListener( 'keydown', function ( event ) {
				if ( 'ArrowLeft' === event.key ) {
					show( current - 1 );
				} else if ( 'ArrowRight' === event.key ) {
					show( current + 1 );
				}
			} );

			swipe( frame, function ( step ) {
				show( current + step );
			} );
		}

		show( 0 );
		gallery.classList.add( 'wmds-gallery--enhanced' );
	}

	function setUpShare( box ) {
		var copy = box.querySelector( '[data-wmds-share-copy]' );
		var native = box.querySelector( '[data-wmds-share-native]' );
		var status = box.querySelector( '[data-wmds-share-status]' );
		var url = box.getAttribute( 'data-url' );
		var title = box.getAttribute( 'data-title' );
		var timer;

		function say( text ) {
			if ( ! status ) {
				return;
			}

			status.textContent = text;
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				status.textContent = '';
			}, 4000 );
		}

		function fallback() {
			var field = document.createElement( 'textarea' );
			var done = false;

			field.value = url;
			field.setAttribute( 'readonly', '' );
			field.style.position = 'fixed';
			field.style.opacity = '0';
			document.body.appendChild( field );
			field.select();

			try {
				done = document.execCommand( 'copy' );
			} catch ( error ) {
				done = false;
			}

			document.body.removeChild( field );

			return done;
		}

		if ( copy ) {
			copy.parentNode.hidden = false;
			copy.addEventListener( 'click', function () {
				var copied = copy.getAttribute( 'data-copied' );
				var failed = copy.getAttribute( 'data-failed' );

				if ( navigator.clipboard && window.isSecureContext ) {
					navigator.clipboard.writeText( url ).then( function () {
						say( copied );
					}, function () {
						say( fallback() ? copied : failed );
					} );
					return;
				}

				say( fallback() ? copied : failed );
			} );
		}

		if ( native && navigator.share ) {
			native.parentNode.hidden = false;
			native.addEventListener( 'click', function () {
				navigator.share( { title: title, url: url } ).catch( function () {} );
			} );
		}
	}

	function init() {
		var galleries = document.querySelectorAll( '[data-wmds-gallery]' );
		var shares = document.querySelectorAll( '[data-wmds-share]' );
		var index;

		for ( index = 0; index < galleries.length; index++ ) {
			setUpGallery( galleries[ index ] );
		}

		for ( index = 0; index < shares.length; index++ ) {
			setUpShare( shares[ index ] );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );

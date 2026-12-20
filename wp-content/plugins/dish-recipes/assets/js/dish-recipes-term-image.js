/**
 * Dish Recipes — Term image media uploader.
 */
( function ( window, document ) {
	'use strict';

	function init() {
		var idField   = document.getElementById( 'dish-term-image-id' );
		var preview   = document.getElementById( 'dish-term-image-preview' );
		var btnSelect = document.getElementById( 'dish-term-image-select' );
		var frame;

		if ( ! idField || ! preview || ! btnSelect || typeof window.wp === 'undefined' || typeof window.wp.media !== 'function' ) {
			return;
		}

		function ensureRemoveButton() {
			var button = document.getElementById( 'dish-term-image-remove' );
			if ( button ) {
				return button;
			}

			button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button';
			button.id = 'dish-term-image-remove';
			button.textContent = 'Remove';
			button.addEventListener( 'click', clearSelection );
			btnSelect.insertAdjacentElement( 'afterend', button );
			return button;
		}

		function clearSelection() {
			var button = document.getElementById( 'dish-term-image-remove' );
			idField.value = '';
			preview.replaceChildren();
			if ( button ) {
				button.remove();
			}
		}

		var initialRemove = document.getElementById( 'dish-term-image-remove' );
		if ( initialRemove ) {
			initialRemove.addEventListener( 'click', clearSelection );
		}

		btnSelect.addEventListener( 'click', function () {
			if ( frame ) {
				frame.open();
				return;
			}

			frame = window.wp.media( {
				title:    'Select Category Image',
				button:   { text: 'Use this image' },
				multiple: false,
				library:  { type: 'image' },
			} );

			frame.on( 'select', function () {
				var selected = frame.state().get( 'selection' ).first();
				if ( ! selected ) {
					return;
				}

				var attachment = selected.toJSON();
				var url = attachment.sizes && attachment.sizes.medium
					? attachment.sizes.medium.url
					: attachment.url;
				var image;

				if ( ! attachment.id || ! url ) {
					return;
				}

				image = document.createElement( 'img' );
				image.src = url;
				image.alt = '';
				image.style.maxWidth = '300px';
				image.style.height = 'auto';
				image.style.display = 'block';
				image.style.marginBottom = '8px';

				idField.value = String( attachment.id );
				preview.replaceChildren( image );
				ensureRemoveButton();
			} );

			frame.open();
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}( window, document ) );

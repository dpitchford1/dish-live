/**
 * WooCommerce classic checkout enhancements.
 */
( function () {
	'use strict';

	var config = window.basecampCheckoutCart;
	if ( ! config ) {
		return;
	}

	/** Move notices into the theme's main checkout column. */
	function moveNotices() {
		var form = document.querySelector( 'form.woocommerce-checkout' );
		var main = form ? form.querySelector( ':scope > main.main--content' ) : null;
		var notices = form ? form.querySelector( ':scope > .woocommerce-notices-wrapper' ) : null;

		if ( main && notices && notices.parentNode === form ) {
			main.insertBefore( notices, main.firstChild );
		}
	}

	/** Show the pickup field only while a pickup shipping method is selected. */
	function updatePickupField() {
		var field = document.querySelector( '[name="shipping_pickup_datetime"]' );
		var wrapper = field ? field.closest( '.form-row' ) : null;
		var selected = document.querySelector( '[name^="shipping_method"]:checked' );
		if ( ! selected ) {
			selected = document.querySelector( '[name^="shipping_method"]' );
		}
		if ( ! field || ! wrapper || ! selected ) {
			return;
		}

		var methodId = ( selected.value || '' ).split( ':' )[0];
		var isPickup = ( config.pickupMethods || [] ).indexOf( methodId ) !== -1;
		wrapper.hidden = ! isPickup;
		field.required = isPickup;
	}

	/** Remove an item from the current checkout cart. */
	async function removeItem( button ) {
		button.disabled = true;

		var params = new URLSearchParams( {
			action: 'basecamp_remove_checkout_item',
			nonce: config.nonce,
			cart_item_key: button.dataset.cartItemKey || ''
		} );

		try {
			var response = await fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: params.toString()
			} );
			var result = await response.json();

			if ( ! result.success ) {
				throw new Error( 'remove_failed' );
			}

			if ( result.data.cartEmpty ) {
				window.location.assign( result.data.cartUrl );
				return;
			}

			window.location.reload();
		} catch ( error ) {
			button.disabled = false;
			window.alert( config.error );
		}
	}

	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches( '[name^="shipping_method"]' ) ) {
			updatePickupField();
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.basecamp-checkout-remove' );
		if ( ! button ) {
			return;
		}

		event.preventDefault();
		removeItem( button );
	} );

	function updateUi() {
		moveNotices();
		updatePickupField();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', updateUi );
	} else {
		updateUi();
	}

	var observer = new MutationObserver( updateUi );
	observer.observe( document.body, { childList: true, subtree: true } );
}() );

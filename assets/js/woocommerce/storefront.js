/**
 * WooCommerce storefront enhancements.
 */
( function () {
	'use strict';

	/** Add the theme button treatment to WooCommerce's AJAX view-cart link. */
	function styleCartLinks( root ) {
		if ( root.matches && root.matches( '.added_to_cart' ) ) {
			root.classList.add( 'button', 'button--secondary' );
		} 

		var links = root.querySelectorAll( '.added_to_cart' );
		links.forEach( function ( link ) {
			link.classList.add( 'button', 'button--secondary' );
		} );
	}

	styleCartLinks( document );

	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart', function ( event, fragments, hash, button ) {
			if ( ! button || ! button.length ) {
				return;
			}
			button.addClass( 'is--added' ).text( 'Added!' ).attr( 'aria-label', 'Added to cart' );
		} );
	}

	var observer = new MutationObserver( function ( mutations ) {
		mutations.forEach( function ( mutation ) {
			mutation.addedNodes.forEach( function ( node ) {
				if ( 1 === node.nodeType ) {
					styleCartLinks( node );
				}
			} );
		} );
	} );
	observer.observe( document.body, { childList: true, subtree: true } );
}() );

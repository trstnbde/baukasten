/**
 * OwnPremises Wishlist - asks before a link marked `data-baukasten-confirm` is followed.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( 'a[data-baukasten-confirm]' );

		if ( link && ! window.confirm( link.getAttribute( 'data-baukasten-confirm' ) ) ) {
			event.preventDefault();
		}
	} );
}() );

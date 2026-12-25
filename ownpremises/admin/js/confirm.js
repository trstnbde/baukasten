/**
 * OwnPremises - asks before a form marked `data-baukasten-confirm` is sent.
 *
 * The question is the attribute's value, translated on the server. Used by the
 * buttons that change or remove a lot at once, on any OwnPremises tab.
 */
( function () {
	'use strict';

	document.addEventListener( 'submit', function ( event ) {
		var form = event.target.closest ? event.target.closest( 'form[data-baukasten-confirm]' ) : null;

		if ( form && ! window.confirm( form.getAttribute( 'data-baukasten-confirm' ) ) ) {
			event.preventDefault();
		}
	} );
}() );

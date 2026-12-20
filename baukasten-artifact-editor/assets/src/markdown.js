/*
 * Baukasten Addon: Artifact Editor – highlights code on the Markdown page.
 * highlight.js (BSD-3-Clause) is loaded before this file, both deferred.
 */
( function () {
	'use strict';

	if ( ! window.hljs ) {
		return;
	}

	document.querySelectorAll( 'pre code' ).forEach( function ( block ) {
		window.hljs.highlightElement( block );
	} );
}() );

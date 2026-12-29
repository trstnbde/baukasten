/**
 * OwnPremises - keeps the active tab in view when the tab bar scrolls (on a phone).
 */
( function () {
	'use strict';

	var active = document.querySelector( '.ownpremises-wrap .nav-tab-active' );

	if ( active && active.parentNode && active.parentNode.scrollWidth > active.parentNode.clientWidth ) {
		active.parentNode.scrollLeft = Math.max( 0, active.offsetLeft - 16 );
	}
}() );

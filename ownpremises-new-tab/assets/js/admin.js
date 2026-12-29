/**
 * OwnPremises New Tab Page - the settings tab.
 *
 * The media dialog for the background images. Without it the tab still
 * saves; only the images cannot be chosen. The favourites have their own
 * script, favorites.js.
 */
( function () {
	'use strict';

	var strings = window.ownpremisesNewTab && window.ownpremisesNewTab.i18n ? window.ownpremisesNewTab.i18n : {};

	/* Background images. */

	var media = document.querySelector( '[data-ownpremises-new-tab-media]' );

	if ( media && window.wp && window.wp.media ) {
		var field = media.querySelector( 'input[name="media_ids"]' );
		var list = media.querySelector( '.ownpremises-new-tab-media__list' );
		var frame = null;

		var ids = function () {
			return field.value.split( ',' ).filter( Boolean );
		};

		var render = function ( attachments ) {
			list.textContent = '';

			attachments.forEach( function ( attachment ) {
				var item = document.createElement( 'li' );
				var image = document.createElement( 'img' );
				var remove = document.createElement( 'button' );
				var sizes = attachment.sizes || {};
				var thumb = sizes.thumbnail || sizes.medium || sizes.full || {};

				item.setAttribute( 'data-id', attachment.id );
				image.src = thumb.url || attachment.url;
				image.alt = '';
				image.width = 75;
				image.height = 75;
				remove.type = 'button';
				remove.className = 'button-link ownpremises-new-tab-media__remove';
				remove.setAttribute( 'aria-label', strings.removed || '' );
				remove.textContent = '×';

				item.appendChild( image );
				item.appendChild( remove );
				list.appendChild( item );
			} );

			field.value = attachments.map( function ( attachment ) {
				return attachment.id;
			} ).join( ',' );
		};

		// Remove buttons for the images printed by the server.
		Array.prototype.forEach.call( list.children, function ( item ) {
			var remove = document.createElement( 'button' );

			remove.type = 'button';
			remove.className = 'button-link ownpremises-new-tab-media__remove';
			remove.setAttribute( 'aria-label', strings.removed || '' );
			remove.textContent = '×';
			item.appendChild( remove );
		} );

		list.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.ownpremises-new-tab-media__remove' );

			if ( ! button ) {
				return;
			}

			var item = button.closest( 'li' );
			var id = item.getAttribute( 'data-id' );

			item.parentNode.removeChild( item );
			field.value = ids().filter( function ( value ) {
				return value !== id;
			} ).join( ',' );
		} );

		media.querySelector( '[data-ownpremises-new-tab-choose]' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: strings.choose,
					button: { text: strings.use },
					library: { type: 'image' },
					multiple: 'add',
				} );

				frame.on( 'open', function () {
					var selection = frame.state().get( 'selection' );

					selection.reset();

					ids().forEach( function ( id ) {
						var attachment = window.wp.media.attachment( id );

						attachment.fetch();
						selection.add( attachment );
					} );
				} );

				frame.on( 'select', function () {
					render( frame.state().get( 'selection' ).toJSON() );
				} );
			}

			frame.open();
		} );
	}
}() );

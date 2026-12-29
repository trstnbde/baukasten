/**
 * OwnPremises New Tab Page - service worker.
 *
 * A template, not a file the browser loads from here: PWA::worker() fills in
 * the quoted names below and serves the result from the site's root.
 *
 * The page is shown from the cache and fetched again in the background. Only
 * a response the server marked as cacheable is kept; anything else (a private
 * page, a redirect to the login) removes what was kept.
 */
( function () {
	'use strict';

	var CACHE = __CACHE__;
	var PAGE = __PAGE__;
	var FILES = __FILES__;
	var PATHS = __PATHS__;
	var HEADER = __HEADER__;

	self.addEventListener( 'install', function ( event ) {
		event.waitUntil(
			caches.open( CACHE )
				.then( function ( cache ) {
					return cache.addAll( FILES );
				} )
				.then( function () {
					return self.skipWaiting();
				} )
		);
	} );

	self.addEventListener( 'activate', function ( event ) {
		event.waitUntil(
			caches.keys()
				.then( function ( keys ) {
					return Promise.all( keys.filter( function ( key ) {
						// Also the caches named "baukasten-new-tab-…" until 1.0.x.
						return ( key.indexOf( 'ownpremises-new-tab-' ) === 0 || key.indexOf( 'baukasten-new-tab-' ) === 0 ) && key !== CACHE;
					} ).map( function ( key ) {
						return caches.delete( key );
					} ) );
				} )
				.then( function () {
					return self.clients.claim();
				} )
		);
	} );

	function page( event ) {
		return caches.open( CACHE ).then( function ( cache ) {
			return cache.match( PAGE ).then( function ( cached ) {
				var fresh = fetch( event.request ).then( function ( response ) {
					var kept = response.ok && ! response.redirected && response.headers.get( HEADER ) === '1'
						? cache.put( PAGE, response.clone() )
						: cache.delete( PAGE );

					return kept.then( function () {
						return response;
					} );
				} );

				if ( cached ) {
					event.waitUntil( fresh.catch( function () {} ) );

					return cached;
				}

				return fresh;
			} );
		} );
	}

	function file( request ) {
		return caches.open( CACHE ).then( function ( cache ) {
			return cache.match( request ).then( function ( cached ) {
				return cached || fetch( request ).then( function ( response ) {
					if ( response.ok ) {
						cache.put( request, response.clone() );
					}

					return response;
				} );
			} );
		} );
	}

	self.addEventListener( 'fetch', function ( event ) {
		var request = event.request;
		var url = new URL( request.url );

		if ( request.method !== 'GET' || url.origin !== self.location.origin ) {
			return;
		}

		// The page itself, not a search or an address passed to it.
		if ( request.mode === 'navigate' && url.pathname === PAGE && url.search === '' ) {
			event.respondWith( page( event ) );
		} else if ( PATHS.indexOf( url.pathname ) !== -1 ) {
			event.respondWith( file( request ) );
		}
	} );
}() );

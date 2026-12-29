<?php
/**
 * Manifest and service worker.
 *
 * @package OwnPremises\NewTab
 */

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the page a progressive web app, so the browser has it at hand.
 *
 * A start page is opened dozens of times a day, and every time the browser
 * waits for the server before it can draw anything. The service worker keeps
 * the page and its three files in the browser and shows them at once; the
 * page is fetched again in the background, so the next visit has the news.
 * The manifest makes the page installable.
 *
 * Both are served by this class on `wp_loaded`, from the site's root, with a
 * query argument. A rewrite rule cannot point at a file (Developer Guide,
 * section 5), and a script served from the root can control any page, which a
 * file under `wp-content/plugins/` could not.
 *
 * Only a public page is cached. The page of a signed-out visitor is the page
 * of everybody; a private or password-protected page is nobody's but its
 * readers', and must not outlive the visit in a cache. The server marks the
 * responses that may be kept with a header, and the worker keeps nothing
 * else (and throws away what it has when the mark is gone).
 */
final class PWA {

	/**
	 * Query argument that selects the file.
	 */
	const QUERY = 'ownpremises-new-tab';

	/**
	 * Response header that marks a page the worker may keep.
	 */
	const HEADER = 'X-OwnPremises-New-Tab-Cacheable';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'wp_loaded', array( __CLASS__, 'serve' ) );
	}

	/**
	 * Whether the page is an app: public, and at an address with a path.
	 *
	 * @return bool True when the manifest, the worker and the cache apply.
	 */
	public static function enabled(): bool {
		$page_id = Settings::page_id();
		$page    = 0 < $page_id ? get_post( $page_id ) : null;

		$enabled = $page instanceof \WP_Post
			&& 'page' === $page->post_type
			&& 'publish' === $page->post_status
			&& '' === (string) $page->post_password
			&& ! Legal_Links::is_private( $page_id )
			&& '' === (string) wp_parse_url( (string) get_permalink( $page_id ), PHP_URL_QUERY );

		/**
		 * Filters whether the New Tab Page is a progressive web app.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $enabled True for a public page at a pretty address.
		 */
		return (bool) apply_filters( 'ownpremises/new_tab/pwa', $enabled );
	}

	/**
	 * The path the app lives at.
	 *
	 * @return string Path with a trailing slash, such as `/start/`.
	 */
	public static function scope(): string {
		$path = (string) wp_parse_url( (string) get_permalink( Settings::page_id() ), PHP_URL_PATH );

		return trailingslashit( '' !== $path ? $path : '/' );
	}

	/**
	 * Where the browser fetches the worker or the manifest.
	 *
	 * Relative to the host, because on a domain served by Multi-Domain the
	 * page and its worker must be on the same one.
	 *
	 * @param string $file `sw` or `manifest`.
	 * @return string Path and query.
	 */
	public static function url( string $file ): string {
		return Renderer::relative( add_query_arg( self::QUERY, $file, home_url( '/' ) ) );
	}

	/**
	 * Files the worker keeps ready, as paths relative to the host.
	 *
	 * @return string[] Style sheet, script and font.
	 */
	public static function precache(): array {
		return array(
			Renderer::relative( Renderer::asset( 'assets/css/new-tab.css' ) ),
			Renderer::relative( Renderer::asset( 'assets/js/new-tab.js' ) ),
			Renderer::relative( plugin_url( 'assets/fonts/noto-sans-sc-latin.woff2' ) ),
		);
	}

	/**
	 * Answers a request for the manifest or the worker, and ends it.
	 *
	 * Anything else, and any request while the page is not an app, is a 404:
	 * a browser that asks a worker for its update and gets one unregisters it.
	 *
	 * @return void
	 */
	public static function serve(): void {
		// A public file, no state: there is nothing a nonce would protect.
		$file = isset( $_GET[ self::QUERY ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::QUERY ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $file, array( 'sw', 'manifest' ), true ) ) {
			return;
		}

		if ( ! self::enabled() ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: no-cache' );

		if ( 'sw' === $file ) {
			header( 'Content-Type: text/javascript; charset=utf-8' );
			header( 'Service-Worker-Allowed: /' );

			echo self::worker(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JavaScript built from JSON-encoded values.
		} else {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );

			echo wp_json_encode( self::manifest(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		exit;
	}

	/**
	 * The web app manifest.
	 *
	 * Named after the site, not the page: the page's title is the title of a
	 * page that may be edited into something private later.
	 *
	 * @return array<string, mixed> Manifest.
	 */
	public static function manifest(): array {
		$name  = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		$scope = self::scope();
		$icons = array();

		foreach ( array( 192, 512 ) as $size ) {
			$icon = get_site_icon_url( $size );

			if ( '' !== $icon ) {
				$icons[] = array(
					'src'   => Renderer::relative( $icon ),
					'sizes' => $size . 'x' . $size,
					'type'  => 'image/png',
				);
			}
		}

		$manifest = array(
			'id'               => $scope,
			'name'             => '' !== $name ? $name : 'New Tab',
			'short_name'       => mb_substr( '' !== $name ? $name : 'New Tab', 0, 12 ),
			'start_url'        => $scope,
			'scope'            => $scope,
			'display'          => 'standalone',
			'background_color' => Backgrounds::FALLBACK_COLOR,
			'theme_color'      => Backgrounds::FALLBACK_COLOR,
		);

		if ( array() !== $icons ) {
			$manifest['icons'] = $icons;
		}

		return $manifest;
	}

	/**
	 * The service worker.
	 *
	 * Its cache is named after the files it keeps, so a changed file makes
	 * for a changed worker, which the browser installs, and which deletes the
	 * caches of its predecessors.
	 *
	 * @return string JavaScript.
	 */
	public static function worker(): string {
		$files  = self::precache();
		$paths  = array_map(
			static fn( string $file ): string => (string) wp_parse_url( $file, PHP_URL_PATH ),
			$files
		);
		$values = array(
			'__CACHE__'  => 'ownpremises-new-tab-' . substr( md5( implode( '|', $files ) ), 0, 12 ),
			'__PAGE__'   => self::scope(),
			'__FILES__'  => $files,
			'__PATHS__'  => $paths,
			'__HEADER__' => self::HEADER,
		);

		$source = (string) file_get_contents( PLUGIN_DIR . 'assets/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.

		foreach ( $values as $placeholder => $value ) {
			$source = str_replace( $placeholder, (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES ), $source );
		}

		return $source;
	}
}

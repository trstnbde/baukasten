<?php
/**
 * Serving artifacts.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Post;

/**
 * Takes an artifact's address over and serves it without the theme.
 *
 * **HTML** is served as stored, byte for byte, with
 * `Content-Security-Policy: sandbox …`. The sandbox gives the document an
 * origin of its own, so its scripts run but cannot read this site's cookies
 * or act in the WordPress admin of whoever opens it — which matters, because
 * anyone who has the editor password can publish HTML. Scripts, styles and
 * fonts from elsewhere stay allowed: artifacts load their libraries from CDNs.
 *
 * A server may replace the policy PHP sends with one of its own (Apache's
 * `Header always set`; bundeshub.de did, until its rule was made
 * conditional). The sandbox cannot be set from a `<meta>` tag, so the plugin
 * asks itself, through a loopback request, whether the header arrives; if it
 * does not, every HTML artifact is served inside a sandboxed `<iframe
 * srcdoc>` that fills the window instead. Either way it is sandboxed.
 *
 * **Markdown** is rendered on the server (`Markdown`), cleaned, and set as a
 * plain reading page in Noto Serif, with a policy that runs only the plugin's
 * own script. It is not sandboxed: fonts requested from a sandboxed document
 * are cross-origin and would need CORS headers the web server does not send.
 *
 * An artifact is only served at its address. Asked for by ID
 * (`?post_type=baukasten_artifact&p=12`), as an embed or as a feed it is a
 * 404 — otherwise `redirect_canonical()` would answer an enumeration of IDs
 * with the secret addresses.
 */
final class Renderer {

	/**
	 * Query argument of the loopback probe.
	 */
	const PROBE = 'baukasten_ae_probe';

	/**
	 * Transient caching the result of the probe.
	 */
	const TRANSIENT_DELIVERY = 'baukasten_artifact_editor_delivery';

	/**
	 * Sandbox flags for HTML, in the header and on the fallback frame.
	 */
	const SANDBOX = 'allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads';

	/**
	 * What the template prints, built once per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $view = null;

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( __CLASS__, 'answer_probe' ), 99 );
		add_action( 'wp', array( __CLASS__, 'detach' ) );
		add_action( 'template_redirect', array( __CLASS__, 'take_over' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'use_template' ), 99 );
	}

	/**
	 * Whether this request is an artifact.
	 *
	 * @return bool True on an artifact's address.
	 */
	public static function is_artifact(): bool {
		return is_singular( Post_Types::ARTIFACT );
	}

	/**
	 * Switches off what would otherwise attach itself to the page.
	 *
	 * @return void
	 */
	public static function detach(): void {
		if ( ! self::is_artifact() ) {
			return;
		}

		add_filter( 'show_admin_bar', '__return_false' );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		remove_action( 'template_redirect', 'redirect_canonical' );
	}

	/**
	 * Builds the view and sends the headers, or turns the request into a 404.
	 *
	 * @return void
	 */
	public static function take_over(): void {
		if ( ! self::is_artifact() ) {
			return;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post || ! self::asked_by_address( $post ) || is_embed() || is_feed() ) {
			self::not_found();

			return;
		}

		self::$view = self::build_view( $post );

		self::send_headers( self::$view );
	}

	/**
	 * Swaps in the artifact's template.
	 *
	 * @param mixed $template Template WordPress would have loaded.
	 * @return string Template to load.
	 */
	public static function use_template( $template ): string {
		if ( null === self::$view || ! self::is_artifact() ) {
			return (string) $template;
		}

		$file = PLUGIN_DIR . 'templates/' . self::$view['template'] . '.php';

		return is_readable( $file ) ? $file : (string) $template;
	}

	/**
	 * The view the templates print.
	 *
	 * @return array<string, mixed> View.
	 */
	public static function view(): array {
		return self::$view ?? array();
	}

	/**
	 * Builds the view of an artifact.
	 *
	 * @param WP_Post $post The artifact.
	 * @return array<string, mixed> View.
	 */
	public static function build_view( WP_Post $post ): array {
		$name    = (string) $post->post_title;
		$type    = Names::type( $name );
		$content = (string) $post->post_content;
		$base    = Names::base( $name );

		if ( 'markdown' === $type ) {
			$html = Markdown::render( $content );

			return array(
				'template' => 'markdown',
				'type'     => 'markdown',
				'title'    => Markdown::title( $html, $base ),
				'html'     => $html,
				'lang'     => self::lang(),
				'assets'   => Assets::markdown(),
			);
		}

		$delivery = self::delivery();

		return array(
			'template' => 'header' === $delivery ? 'html' : 'frame',
			'type'     => 'html',
			'title'    => self::html_title( $content, $base ),
			'html'     => $content,
			'lang'     => self::lang(),
			'delivery' => $delivery,
		);
	}

	/**
	 * The title of an HTML document, from its own `<title>`.
	 *
	 * Used by the frame, which is a document of its own around the artifact,
	 * so the tab shows what the artifact itself says.
	 *
	 * @param string $html     Document.
	 * @param string $fallback Title when there is none.
	 * @return string Plain text title.
	 */
	public static function html_title( string $html, string $fallback ): string {
		if ( 1 === preg_match( '#<title\b[^>]*>(.*?)</title>#is', $html, $match ) ) {
			$title = trim( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			if ( '' !== $title ) {
				return $title;
			}
		}

		return $fallback;
	}

	/**
	 * How HTML artifacts reach the browser: `header` or `frame`.
	 *
	 * @param bool $fresh Whether to ignore the cached result.
	 * @return string `header` when the sandbox header arrives, `frame` otherwise.
	 */
	public static function delivery( bool $fresh = false ): string {
		$cached = $fresh ? false : get_transient( self::TRANSIENT_DELIVERY );

		if ( 'header' !== $cached && 'frame' !== $cached ) {
			$cached = self::probe() ? 'header' : 'frame';

			// A failed probe is asked again soon: the loopback may only have
			// timed out.
			set_transient( self::TRANSIENT_DELIVERY, $cached, 'header' === $cached ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
		}

		/**
		 * Filters how HTML artifacts are served.
		 *
		 * `header` sends the document as it is with a sandbox policy;
		 * `frame` wraps it in a sandboxed `<iframe srcdoc>`. Only return
		 * `header` where the web server is known to keep the policy.
		 *
		 * @since 1.0.0
		 *
		 * @param string $delivery `header` or `frame`, as the probe found.
		 */
		$delivery = (string) apply_filters( 'baukasten/artifact_editor/delivery', $cached );

		return 'header' === $delivery ? 'header' : 'frame';
	}

	/**
	 * Asks this site whether a sandbox policy sent by PHP arrives.
	 *
	 * @return bool True when the response carries it.
	 */
	private static function probe(): bool {
		$response = wp_remote_get(
			add_query_arg( self::PROBE, '1', home_url( '/' ) ),
			array(
				'timeout'     => 5,
				'redirection' => 0,
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's own filter for loopback requests.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		if ( '1' !== (string) wp_remote_retrieve_header( $response, 'x-baukasten-probe' ) ) {
			return false;
		}

		$policy = wp_remote_retrieve_header( $response, 'content-security-policy' );
		$policy = is_array( $policy ) ? implode( ', ', $policy ) : (string) $policy;

		return str_contains( $policy, 'sandbox' );
	}

	/**
	 * Answers the probe.
	 *
	 * Harmless to anyone who calls it: an empty sandboxed document.
	 *
	 * @return void
	 */
	public static function answer_probe(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only probe without input.
		if ( ! isset( $_GET[ self::PROBE ] ) || headers_sent() ) {
			return;
		}

		header( 'Content-Security-Policy: sandbox' );
		header( 'X-Baukasten-Probe: 1' );
		header( 'Cache-Control: no-store' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Content-Type: text/plain; charset=utf-8' );

		echo 'ok';
		exit;
	}

	/**
	 * Whether the artifact was asked for by its address, not by its ID.
	 *
	 * @param WP_Post $post The artifact.
	 * @return bool True for its address.
	 */
	private static function asked_by_address( WP_Post $post ): bool {
		if ( ! empty( get_query_var( 'p' ) ) || ! empty( get_query_var( 'page_id' ) ) ) {
			return false;
		}

		return (string) get_query_var( Post_Types::ARTIFACT ) === $post->post_name;
	}

	/**
	 * Turns the request into a plain 404.
	 *
	 * @return void
	 */
	private static function not_found(): void {
		global $wp_query;

		$wp_query->posts      = array();
		$wp_query->post       = null;
		$wp_query->post_count = 0;
		$wp_query->set_404();

		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Sends the headers of an artifact.
	 *
	 * @param array<string, mixed> $view View.
	 * @return void
	 */
	private static function send_headers( array $view ): void {
		if ( headers_sent() ) {
			return;
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		header( 'X-Content-Type-Options: nosniff' );
		// The address is the secret. Nothing an artifact links to or loads
		// may learn it from the referrer.
		header( 'Referrer-Policy: no-referrer' );
		header( 'Cache-Control: no-cache, private' );

		if ( 'markdown' === $view['type'] ) {
			header( 'Content-Security-Policy: ' . self::markdown_policy() );
		} elseif ( 'html' === $view['template'] ) {
			header( 'Content-Security-Policy: sandbox ' . self::SANDBOX );
		}
	}

	/**
	 * The policy of a Markdown page.
	 *
	 * Also printed as a `<meta>` tag, without `frame-ancestors`, which a meta
	 * policy cannot carry: a server that replaces the header leaves that one.
	 *
	 * @param bool $for_meta Whether it is for a `<meta>` tag.
	 * @return string Policy.
	 */
	public static function markdown_policy( bool $for_meta = false ): string {
		$own = array_values( array_unique( array( "'self'", self::origin( plugins_url( '/', PLUGIN_FILE ) ) ) ) );
		$own = array_values( array_filter( $own ) );

		$directives = array(
			'default-src'     => array( "'none'" ),
			'script-src'      => $own,
			'style-src'       => array_merge( $own, array( "'unsafe-inline'" ) ),
			'font-src'        => $own,
			'img-src'         => array( 'https:', 'data:' ),
			'media-src'       => array( 'https:', 'data:' ),
			'base-uri'        => array( "'none'" ),
			'form-action'     => array( "'none'" ),
			'object-src'      => array( "'none'" ),
			'frame-ancestors' => array( "'self'" ),
		);

		if ( $for_meta ) {
			unset( $directives['frame-ancestors'] );
		}

		$policy = array();

		foreach ( $directives as $name => $sources ) {
			$policy[] = $name . ' ' . implode( ' ', $sources );
		}

		return implode( '; ', $policy );
	}

	/**
	 * The origin of a URL.
	 *
	 * @param string $url URL.
	 * @return string `scheme://host[:port]`, or empty.
	 */
	private static function origin( string $url ): string {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}

		return ( $parts['scheme'] ?? 'https' ) . '://' . strtolower( $parts['host'] ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}

	/**
	 * The site language as an HTML `lang` value.
	 *
	 * @return string Language tag.
	 */
	private static function lang(): string {
		return str_replace( '_', '-', get_locale() );
	}
}

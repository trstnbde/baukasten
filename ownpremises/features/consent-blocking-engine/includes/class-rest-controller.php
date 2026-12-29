<?php
/**
 * The consent REST endpoints.
 *
 * @package OwnPremises\ConsentBlockingEngine
 */

namespace OwnPremises\ConsentBlockingEngine;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and records the visitor's decision.
 *
 * `POST /consent` asks for no capability on purpose. The people whose consent
 * matters most are not logged in, and requiring a capability would make the
 * endpoint useless for exactly them. What guards it instead:
 *
 * - an origin check as its permission callback: the request must come from a
 *   page of this site, as JSON (see `is_same_origin()`), so another site
 *   cannot forge a decision;
 * - a whitelist: only categories that are actually registered are accepted,
 *   never free text;
 * - a rate limit, because this is a public endpoint that writes rows.
 *
 * The rate limit keys a transient by a hash of the client address. The hash,
 * not the address, is part of the transient's name in the options table for
 * five minutes, then the transient expires. The address itself is not stored.
 */
final class REST_Controller {

	/**
	 * REST namespace.
	 */
	const NAMESPACE = 'ownpremises-consent/v1';

	/**
	 * Writes allowed per address within the window.
	 */
	private const RATE_LIMIT = 30;

	/**
	 * Rate limit window in seconds.
	 */
	private const RATE_WINDOW = 300;

	/**
	 * Registers the routes.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the two routes.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/consent-state',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_state' ),
				// Public: the categories, and the decision in the caller's own cookie.
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/consent',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'set_consent' ),
				'permission_callback' => array( __CLASS__, 'check_origin' ),
				'args'                => array(
					'categories' => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'string' ),
					),
				),
			)
		);
	}

	/**
	 * Returns the categories and the visitor's current decision.
	 *
	 * @return \WP_REST_Response The current state.
	 */
	public static function get_state(): \WP_REST_Response {
		return new \WP_REST_Response( self::state(), 200 );
	}

	/**
	 * Refuses a decision that was not sent by a page of this site.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return true|\WP_Error True when the request may write.
	 */
	public static function check_origin( \WP_REST_Request $request ) {
		if ( self::is_same_origin( $request ) ) {
			return true;
		}

		return new \WP_Error(
			'ownpremises_consent_forbidden',
			__( 'Consent can only be given on this site.', 'ownpremises' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Records a decision.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return \WP_REST_Response|\WP_Error The new state, or an error.
	 */
	public static function set_consent( \WP_REST_Request $request ) {
		if ( ! self::within_rate_limit() ) {
			return new \WP_Error(
				'ownpremises_consent_rate_limited',
				__( 'Too many consent updates. Please try again in a few minutes.', 'ownpremises' ),
				array( 'status' => 429 )
			);
		}

		$requested = (array) $request->get_param( 'categories' );
		$requested = array_map( 'sanitize_key', array_map( 'strval', $requested ) );

		// Whitelist, not free text: only categories a visitor may actually
		// decide on are taken from the request. Required ones are added by
		// Consent_State::write() whether they were sent or not.
		$accepted = array_values( array_intersect( Categories::optional_slugs(), $requested ) );

		$existing = Consent_State::read();
		$payload  = Consent_State::write( $accepted, null === $existing ? '' : $existing['id'] );

		Consent_Log::record( $payload['id'], $payload['categories'], $payload['policy'] );

		/**
		 * Fires after a visitor's decision was recorded.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $categories Categories the visitor allows.
		 * @param string   $policy     Policy version in force.
		 */
		do_action( 'ownpremises/consent/recorded', $payload['categories'], $payload['policy'] );

		return new \WP_REST_Response( self::state(), 200 );
	}

	/**
	 * Builds the state payload.
	 *
	 * @return array<string, mixed> Categories, the decision, and the policy version.
	 */
	public static function state(): array {
		$stored = Consent_State::read();

		$categories = array();

		foreach ( Categories::all() as $slug => $definition ) {
			$categories[] = array(
				'slug'        => $slug,
				'label'       => $definition['label'],
				'description' => $definition['description'],
				'required'    => (bool) $definition['required'],
			);
		}

		return array(
			'categories'     => $categories,
			'allowed'        => Consent_State::allowed(),
			'decided'        => null !== $stored,
			'policyVersion'  => Settings::policy_version(),
			'decidedAgainst' => null === $stored ? '' : $stored['policy'],
		);
	}

	/**
	 * Whether the request was sent by a page of this site, as JSON.
	 *
	 * The route has to be open to anonymous visitors, and a `wp_rest` nonce
	 * protects nothing here: core only checks it when one is sent, and for a
	 * logged-out visitor it is the same for everyone. What does protect it is
	 * that a browser always tells the truth about where a request came from.
	 *
	 * - `Origin` must be one of this site's own origins: scheme, host and port.
	 *   The host alone is not enough, because another port or plain HTTP on
	 *   the same host is a different origin. Browsers send the header on every
	 *   cross-origin POST, form submissions included.
	 * - Without an `Origin`, `Sec-Fetch-Site: same-origin` is accepted.
	 * - The body must be `application/json`, which a plain HTML form cannot
	 *   send. This is no substitute for the origin check: WordPress answers
	 *   CORS preflights for REST routes from any origin.
	 *
	 * Requests with neither header (curl, server to server) are refused as
	 * well: consent is given in a browser or not at all.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return bool True when the request may write.
	 */
	public static function is_same_origin( \WP_REST_Request $request ): bool {
		$type = $request->get_content_type();

		if ( ! is_array( $type ) || 'application/json' !== ( $type['value'] ?? '' ) ) {
			return false;
		}

		$origin = (string) $request->get_header( 'origin' );

		if ( '' !== $origin && 'null' !== $origin ) {
			$origin = self::normalize_origin( $origin );

			return '' !== $origin && in_array( $origin, self::own_origins(), true );
		}

		return 'same-origin' === strtolower( (string) $request->get_header( 'sec_fetch_site' ) );
	}

	/**
	 * Origins this site answers on.
	 *
	 * @return string[] Normalized origins.
	 */
	private static function own_origins(): array {
		$home    = home_url( '/' );
		$origins = array( $home, site_url( '/' ) );

		/**
		 * Filters further hosts a consent decision may be sent from.
		 *
		 * The Multi-Domain addon adds every domain it serves. A bare host name
		 * stands for the scheme of the site address on its default port; a full
		 * origin such as `https://example.org:8443` is taken as it is.
		 *
		 * @since 1.0.0
		 *
		 * @param string[] $hosts Host names or origins.
		 */
		$hosts  = (array) apply_filters( 'ownpremises/consent/allowed_hosts', array() );
		$scheme = (string) wp_parse_url( $home, PHP_URL_SCHEME );

		foreach ( array_filter( array_map( 'strval', $hosts ) ) as $host ) {
			$origins[] = str_contains( $host, '://' ) ? $host : $scheme . '://' . $host;
		}

		return array_values( array_filter( array_unique( array_map( array( __CLASS__, 'normalize_origin' ), $origins ) ) ) );
	}

	/**
	 * Reduces a URL to its origin: lower case, with the port always spelled out.
	 *
	 * @param string $url URL or origin.
	 * @return string `scheme://host:port`, or an empty string if it has none.
	 */
	private static function normalize_origin( string $url ): string {
		$parts  = (array) wp_parse_url( $url );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
		$host   = strtolower( (string) ( $parts['host'] ?? '' ) );

		if ( '' === $host || ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}

		$port = (int) ( $parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ) );

		return $scheme . '://' . $host . ':' . $port;
	}

	/**
	 * Whether this client may write another row right now.
	 *
	 * @return bool True when within the limit.
	 */
	private static function within_rate_limit(): bool {
		$client = self::address_key();

		if ( '' === $client ) {
			return true;
		}

		$key   = 'ownpremises_consent_rl_' . $client;
		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT ) {
			return false;
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return true;
	}

	/**
	 * The hashed visitor address.
	 *
	 * Taken from Login Legal Pages where it is running, so a site behind a
	 * proxy sets the address once, through `ownpremises/login/client_ip`.
	 * Without that every visitor would share the allowance of the proxy.
	 *
	 * @return string Hash, or an empty string without an address.
	 */
	private static function address_key(): string {
		if ( class_exists( '\OwnPremises\LoginLegalPages\Rate_Limit' ) ) {
			return \OwnPremises\LoginLegalPages\Rate_Limit::key();
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
			: '';

		return '' === $address ? '' : wp_hash( $address );
	}
}

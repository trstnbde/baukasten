<?php
/**
 * The editor's REST routes.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Create, read, update and trash, for artifacts and folders.
 *
 * Every route answers only a request from an unlocked editor page, see
 * `Access::check_request()`. Deleting means the trash; nothing here deletes
 * for good.
 */
final class REST_Controller {

	/**
	 * Route namespace.
	 */
	const NAMESPACE = 'baukasten-artifact-editor/v1';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers the routes.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		$allowed = array( Access::class, 'check_request' );
		$id      = array(
			'id' => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
		);

		register_rest_route(
			self::NAMESPACE,
			'/tree',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'tree' ),
				'permission_callback' => $allowed,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/artifacts',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_artifact' ),
				'permission_callback' => $allowed,
				'args'                => array(
					'name'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'parent'  => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'content' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/artifacts/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_artifact' ),
					'permission_callback' => $allowed,
					'args'                => $id,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'update_artifact' ),
					'permission_callback' => $allowed,
					'args'                => array_merge(
						$id,
						array(
							'name'     => array( 'type' => 'string' ),
							'parent'   => array( 'type' => 'integer' ),
							'content'  => array( 'type' => 'string' ),
							'modified' => array(
								'type'    => 'string',
								'default' => '',
							),
						)
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'trash' ),
					'permission_callback' => $allowed,
					'args'                => $id,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/folders',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create_folder' ),
				'permission_callback' => $allowed,
				'args'                => array(
					'name'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'parent' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/folders/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'update_folder' ),
					'permission_callback' => $allowed,
					'args'                => array_merge(
						$id,
						array(
							'name'   => array( 'type' => 'string' ),
							'parent' => array( 'type' => 'integer' ),
						)
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'trash' ),
					'permission_callback' => $allowed,
					'args'                => $id,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/restore/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'restore' ),
				'permission_callback' => $allowed,
				'args'                => $id,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'preview' ),
				'permission_callback' => $allowed,
				'args'                => array(
					'content' => array(
						'type'    => 'string',
						'default' => '',
					),
					'name'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * GET /tree.
	 *
	 * @return WP_REST_Response Folders and artifacts.
	 */
	public static function tree(): WP_REST_Response {
		return self::respond( Store::tree() );
	}

	/**
	 * GET /artifacts/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error Artifact with content.
	 */
	public static function get_artifact( WP_REST_Request $request ) {
		return self::respond( Store::artifact( (int) $request['id'] ) );
	}

	/**
	 * POST /artifacts.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The new artifact.
	 */
	public static function create_artifact( WP_REST_Request $request ) {
		return self::respond(
			Store::create_artifact( $request['name'], $request['parent'], (string) $request['content'] ),
			201
		);
	}

	/**
	 * PUT /artifacts/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The artifact as stored now.
	 */
	public static function update_artifact( WP_REST_Request $request ) {
		return self::respond(
			Store::update_artifact( (int) $request['id'], self::changes( $request, array( 'name', 'parent', 'content' ) ), (string) $request['modified'] )
		);
	}

	/**
	 * POST /folders.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The new folder.
	 */
	public static function create_folder( WP_REST_Request $request ) {
		return self::respond( Store::create_folder( $request['name'], $request['parent'] ), 201 );
	}

	/**
	 * PUT /folders/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The folder as stored now.
	 */
	public static function update_folder( WP_REST_Request $request ) {
		return self::respond( Store::update_folder( (int) $request['id'], self::changes( $request, array( 'name', 'parent' ) ) ) );
	}

	/**
	 * DELETE /artifacts/<id> and /folders/<id>: to the trash.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The tree after the change.
	 */
	public static function trash( WP_REST_Request $request ) {
		$result = Store::trash( (int) $request['id'] );

		return is_wp_error( $result ) ? $result : self::respond( Store::tree() );
	}

	/**
	 * POST /restore/<id>.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error The tree after the change.
	 */
	public static function restore( WP_REST_Request $request ) {
		$result = Store::restore( (int) $request['id'] );

		return is_wp_error( $result ) ? $result : self::respond( Store::tree() );
	}

	/**
	 * POST /preview: Markdown rendered as its page would show it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error HTML and title.
	 */
	public static function preview( WP_REST_Request $request ) {
		$content = (string) $request['content'];

		if ( strlen( $content ) > Settings::max_size_bytes() ) {
			return new WP_Error(
				'baukasten_ae_too_large',
				__( 'The artifact is larger than the size limit.', 'baukasten-artifact-editor' ),
				array( 'status' => 413 )
			);
		}

		$html = Markdown::render( $content );

		return self::respond(
			array(
				'html'  => $html,
				'title' => Markdown::title( $html, Names::base( Names::clean( $request['name'] ) ) ),
			)
		);
	}

	/**
	 * The fields of a request that were actually sent.
	 *
	 * `$request->has_param()` tells a field left out from one sent empty —
	 * an empty `content` is a real change.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param string[]        $fields  Fields to look at.
	 * @return array<string, mixed> Changes.
	 */
	private static function changes( WP_REST_Request $request, array $fields ): array {
		$body    = (array) $request->get_json_params() + (array) $request->get_body_params();
		$changes = array();

		foreach ( $fields as $field ) {
			if ( array_key_exists( $field, $body ) ) {
				$changes[ $field ] = $request[ $field ];
			}
		}

		return $changes;
	}

	/**
	 * Wraps a result in a response that is never cached.
	 *
	 * @param mixed $data   Data or error.
	 * @param int   $status Status on success.
	 * @return WP_REST_Response|WP_Error Response.
	 */
	private static function respond( $data, int $status = 200 ) {
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store, private' );
		$response->header( 'X-Robots-Tag', 'noindex' );

		return $response;
	}
}

<?php
/**
 * Who may use the editor.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_Post;

/**
 * Whoever has entered the password of an editor page.
 *
 * An editor page is a published post or page with the shortcode in it. The
 * editor has no accounts: the page's WordPress password is the key, and the
 * core's rate limit already counts every attempt at it on `postpass`. The
 * REST routes ask the same question the page does — `post_password_required()`
 * on that page — because the password cookie travels with a same-origin
 * `fetch()` as well.
 *
 * An editor page without a password would let the whole internet publish
 * under this domain, so such a page is closed to everyone who could not edit
 * it anyway. A signed-in user who can edit the page gets past its password,
 * the way Business Cards and New Tab Page let their owners in.
 *
 * Every request also carries a nonce bound to the page, printed only into the
 * unlocked editor: the password cookie would otherwise be sent along by a
 * form on another site that posts here.
 */
final class Access {

	/**
	 * Header carrying the ID of the editor page.
	 */
	const HEADER_PAGE = 'X-Baukasten-Editor-Page';

	/**
	 * Header carrying the editor's nonce.
	 */
	const HEADER_NONCE = 'X-Baukasten-Editor-Nonce';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'post_password_required', array( __CLASS__, 'let_editors_in' ), 10, 2 );
	}

	/**
	 * Nonce action for one editor page.
	 *
	 * @param int $page_id Page ID.
	 * @return string Action.
	 */
	public static function nonce_action( int $page_id ): string {
		return 'baukasten_artifact_editor_' . $page_id;
	}

	/**
	 * Whether a post is an editor page: published, viewable, with the shortcode.
	 *
	 * @param mixed $post Post or ID.
	 * @return bool True for an editor page.
	 */
	public static function is_editor_page( $post ): bool {
		$post = get_post( $post );

		return $post instanceof WP_Post
			&& 'publish' === $post->post_status
			&& ! in_array( $post->post_type, array( Post_Types::ARTIFACT, Post_Types::FOLDER ), true )
			&& is_post_type_viewable( $post->post_type )
			&& has_shortcode( $post->post_content, Editor_Page::SHORTCODE );
	}

	/**
	 * Whether the current visitor may edit this post in WordPress.
	 *
	 * @param WP_Post $post The page.
	 * @return bool True for its editors.
	 */
	public static function is_page_editor( WP_Post $post ): bool {
		return is_user_logged_in() && current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Lets a user who can edit an editor page past its password.
	 *
	 * @param mixed $required Whether a password is required.
	 * @param mixed $post     The post.
	 * @return bool Whether a password is required.
	 */
	public static function let_editors_in( $required, $post ): bool {
		if ( ! $required || ! is_user_logged_in() ) {
			return (bool) $required;
		}

		$post = get_post( $post );

		if ( ! $post instanceof WP_Post || ! has_shortcode( $post->post_content, Editor_Page::SHORTCODE ) ) {
			return true;
		}

		return ! self::is_page_editor( $post );
	}

	/**
	 * Why the current visitor may not use the editor on this page, if not.
	 *
	 * @param mixed $post Post or ID.
	 * @return string `''` when they may, else `not_editor_page`, `no_password` or `locked`.
	 */
	public static function refusal( $post ): string {
		$post = get_post( $post );

		if ( ! $post instanceof WP_Post || ! self::is_editor_page( $post ) ) {
			return 'not_editor_page';
		}

		if ( '' === $post->post_password && ! self::is_page_editor( $post ) ) {
			return 'no_password';
		}

		if ( post_password_required( $post ) ) {
			return 'locked';
		}

		return '';
	}

	/**
	 * Permission callback of every REST route.
	 *
	 * @param \WP_REST_Request $request The request.
	 * @return true|WP_Error True when allowed.
	 */
	public static function check_request( \WP_REST_Request $request ) {
		$page_id = absint( $request->get_header( str_replace( '-', '_', strtolower( self::HEADER_PAGE ) ) ) );
		$nonce   = (string) $request->get_header( str_replace( '-', '_', strtolower( self::HEADER_NONCE ) ) );

		if ( 0 === $page_id || '' !== self::refusal( $page_id ) ) {
			return new WP_Error(
				'baukasten_ae_forbidden',
				__( 'The editor is locked. Reload the page and enter the password again.', 'baukasten-artifact-editor' ),
				array( 'status' => 403 )
			);
		}

		if ( false === wp_verify_nonce( $nonce, self::nonce_action( $page_id ) ) ) {
			return new WP_Error(
				'baukasten_ae_bad_nonce',
				__( 'The editor has been open for too long. Reload the page.', 'baukasten-artifact-editor' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}

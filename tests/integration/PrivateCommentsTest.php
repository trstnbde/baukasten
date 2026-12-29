<?php
/**
 * Comments on private entries are as private as the entries.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\ContentVisibility\Visibility;

/**
 * REST API, comment queries and comment feed.
 */
class PrivateCommentsTest extends WP_UnitTestCase {

	/**
	 * Comment on a private entry.
	 *
	 * @var int
	 */
	private int $private_comment;

	/**
	 * Comment on a public entry.
	 *
	 * @var int
	 */
	private int $public_comment;

	/**
	 * One private and one public post, each with a comment.
	 */
	public function set_up(): void {
		parent::set_up();

		// The guards are hooked when the server starts; one left over from another test has lost them.
		$GLOBALS['wp_rest_server'] = null;

		$private = self::factory()->post->create();
		$public  = self::factory()->post->create();

		Visibility::set( $private, 'private' );
		Visibility::set( $public, 'public' );

		$this->private_comment = self::factory()->comment->create( array( 'comment_post_ID' => $private ) );
		$this->public_comment  = self::factory()->comment->create( array( 'comment_post_ID' => $public ) );
	}

	/**
	 * Ids the REST API lists.
	 *
	 * @return int[] Comment ids.
	 */
	private static function listed(): array {
		return wp_list_pluck( rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/comments' ) )->get_data(), 'id' );
	}

	/**
	 * A logged-in user first, so that a cached list would be served to the visitor.
	 */
	public function test_rest_list_depends_on_the_viewer(): void {
		wp_set_current_user( self::factory()->user->create() );
		$this->assertEqualsCanonicalizing( array( $this->private_comment, $this->public_comment ), self::listed() );

		wp_set_current_user( 0 );
		$this->assertSame( array( $this->public_comment ), self::listed() );
	}

	/**
	 * Neither can the comment be read by its id.
	 */
	public function test_single_comment(): void {
		wp_set_current_user( 0 );

		$this->assertSame( 404, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/comments/' . $this->private_comment ) )->get_status() );
		$this->assertSame( 200, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/comments/' . $this->public_comment ) )->get_status() );
	}

	/**
	 * The comment feed leaves it out.
	 */
	public function test_comment_feed(): void {
		wp_set_current_user( 0 );
		$this->go_to( '/?feed=comments-rss2' );

		$this->assertSame( array( $this->public_comment ), array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->comments, 'comment_ID' ) ) );
	}
}

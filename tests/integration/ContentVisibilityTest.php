<?php
/**
 * Private content stays private through embed, oEmbed and REST (Recommendation 1).
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\ContentVisibility\Frontend_Guard;
use OwnPremises\ContentVisibility\Visibility;

/**
 * Anonymous requests for a private post.
 */
class ContentVisibilityTest extends WP_UnitTestCase {

	/**
	 * A published post flagged private.
	 *
	 * @var int
	 */
	private int $post_id;

	/**
	 * Creates the post and logs out.
	 */
	public function set_up(): void {
		parent::set_up();

		// Hooks are restored after every test, the REST server is not: start a
		// fresh one so rest_api_init runs again and the guards are registered.
		$GLOBALS['wp_rest_server'] = null;

		$this->post_id = self::factory()->post->create(
			array(
				'post_title'   => 'Secret title',
				'post_excerpt' => 'Secret excerpt',
				'post_status'  => 'publish',
			)
		);

		Visibility::set( $this->post_id, Visibility::VISIBILITY_PRIVATE );
		wp_set_current_user( 0 );
	}

	/**
	 * The embed view answers 404 and has no post left to render.
	 */
	public function test_embed_view_is_not_found(): void {
		$this->go_to( get_post_embed_url( $this->post_id ) );

		$this->assertTrue( is_embed() );

		Frontend_Guard::guard_singular();

		$this->assertTrue( is_404() );
		$this->assertFalse( have_posts() );
	}

	/**
	 * A private posts page is guarded like any private page.
	 */
	public function test_private_posts_page_is_guarded(): void {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', self::factory()->post->create( array( 'post_type' => 'page' ) ) );
		update_option( 'page_for_posts', self::factory()->post->create( array( 'post_type' => 'page' ) ) );
		Visibility::set( (int) get_option( 'page_for_posts' ), Visibility::VISIBILITY_PRIVATE );

		// A 403 instead of the login redirect, which would end the test run.
		add_filter( 'ownpremises/content_visibility/login_redirect', '__return_empty_string' );

		$this->go_to( get_permalink( (int) get_option( 'page_for_posts' ) ) );

		$this->assertTrue( is_home() );
		$this->expectException( WPDieException::class );

		Frontend_Guard::guard_singular();
	}

	/**
	 * The oEmbed endpoint treats the URL as unknown.
	 */
	public function test_oembed_endpoint_refuses(): void {
		$request = new WP_REST_Request( 'GET', '/oembed/1.0/embed' );
		$request->set_param( 'url', get_permalink( $this->post_id ) );

		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 404, $response->get_status() );
		$this->assertStringNotContainsString( 'Secret title', wp_json_encode( $response->get_data() ) );
	}

	/**
	 * The REST item route refuses the post.
	 */
	public function test_rest_item_refuses(): void {
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/posts/' . $this->post_id ) );

		$this->assertGreaterThanOrEqual( 400, $response->get_status() );
		$this->assertStringNotContainsString( 'Secret title', wp_json_encode( $response->get_data() ) );
	}

	/**
	 * A logged-in visitor still gets the oEmbed data.
	 */
	public function test_logged_in_visitor_sees_oembed(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$this->assertSame( $this->post_id, Frontend_Guard::guard_oembed( $this->post_id ) );
	}

	/**
	 * Titles of private entries stay out of the links to neighbouring posts and out of the archive list.
	 */
	public function test_neighbours_and_archives_skip_private_entries(): void {
		$first  = self::factory()->post->create( array( 'post_date' => '2026-01-01 10:00:00' ) );
		$hidden = self::factory()->post->create( array( 'post_date' => '2026-01-02 10:00:00', 'post_title' => 'Hidden title' ) );
		$last   = self::factory()->post->create( array( 'post_date' => '2026-01-03 10:00:00' ) );

		\OwnPremises\ContentVisibility\Visibility::set( $first, 'public' );
		\OwnPremises\ContentVisibility\Visibility::set( $hidden, 'private' );
		\OwnPremises\ContentVisibility\Visibility::set( $last, 'public' );

		$GLOBALS['post'] = get_post( $first );
		$archive         = array( 'type' => 'postbypost', 'echo' => 0 );

		wp_set_current_user( self::factory()->user->create() );
		$this->assertSame( $hidden, get_adjacent_post( false, '', false )->ID );
		$this->assertStringContainsString( 'Hidden title', wp_get_archives( $archive ) );

		wp_set_current_user( 0 );
		$this->assertSame( $last, get_adjacent_post( false, '', false )->ID );
		$this->assertStringNotContainsString( 'Hidden title', wp_get_archives( $archive ) );
	}

	/**
	 * The upgrade to 1.1.0 could leave a post with a former `private` flag
	 * next to a default `public` one. Private wins everywhere, and the repair
	 * leaves one row.
	 */
	public function test_a_post_flagged_twice_stays_private(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Twice flagged' ) );
		add_post_meta( $page, Visibility::META_KEY, Visibility::VISIBILITY_PRIVATE );
		add_post_meta( $page, Visibility::META_KEY, Visibility::VISIBILITY_PUBLIC );

		$this->assertSame( Visibility::VISIBILITY_PRIVATE, Visibility::get( $page ) );

		$archive = array( 'type' => 'postbypost', 'post_type' => 'page', 'echo' => 0 );
		$this->assertStringNotContainsString( 'Twice flagged', wp_get_archives( $archive ) );

		$this->assertSame( 1, Visibility::repair_duplicates() );
		$this->assertSame( array( Visibility::VISIBILITY_PRIVATE ), get_post_meta( $page, Visibility::META_KEY, false ) );

		$response = rest_get_server()->dispatch( new WP_REST_Request( 'GET', '/wp/v2/pages' ) );
		$this->assertStringNotContainsString( 'Twice flagged', wp_json_encode( $response->get_data() ) );
	}

	/**
	 * Renaming the former flag next to a default added before the move leaves
	 * one row, the former choice.
	 */
	public function test_rename_does_not_leave_two_flags(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		delete_post_meta( $page, Visibility::META_KEY );
		add_post_meta( $page, '_baukasten_visibility', Visibility::VISIBILITY_PRIVATE );
		add_post_meta( $page, Visibility::META_KEY, Visibility::VISIBILITY_PUBLIC );

		\OwnPremises\Rename::run();

		$this->assertSame( array( Visibility::VISIBILITY_PRIVATE ), get_post_meta( $page, Visibility::META_KEY, false ) );
		$this->assertSame( array(), get_post_meta( $page, '_baukasten_visibility', false ) );
	}

	/**
	 * The repair runs once per site.
	 */
	public function test_repair_runs_once(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		add_post_meta( $page, Visibility::META_KEY, Visibility::VISIBILITY_PUBLIC );
		delete_option( Visibility::OPTION_REPAIRED );

		Visibility::maybe_repair_duplicates();
		$this->assertCount( 1, get_post_meta( $page, Visibility::META_KEY, false ) );
		$this->assertSame( 1, get_option( Visibility::OPTION_REPAIRED )['count'] );

		add_post_meta( $page, Visibility::META_KEY, Visibility::VISIBILITY_PRIVATE );
		Visibility::maybe_repair_duplicates();
		$this->assertCount( 2, get_post_meta( $page, Visibility::META_KEY, false ), 'Second call does nothing.' );
	}
}

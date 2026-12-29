<?php
/**
 * Multi-Domain: who may assign a domain, which one, and to what.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\MultiDomain\Domain_Map;
use OwnPremises\MultiDomain\Domain_Router;
use OwnPremises\MultiDomain\Meta_Box;

/**
 * Assignment and routing.
 */
class MultiDomainTest extends WP_UnitTestCase {

	/**
	 * Forgets what the request before looked up.
	 */
	public function set_up(): void {
		parent::set_up();
		$this->forget_request();
	}

	/**
	 * Restores the host of the test site.
	 */
	public function tear_down(): void {
		$_SERVER['HTTP_HOST'] = WP_TESTS_DOMAIN;
		$this->forget_request();
		parent::tear_down();
	}

	/**
	 * Clears the page the router has settled on.
	 */
	private function forget_request(): void {
		$property = new ReflectionProperty( Domain_Router::class, 'page_id' );
		$property->setAccessible( true );
		$property->setValue( null, null );
	}

	/**
	 * The front page a host is routed to.
	 *
	 * @param string $host Host name.
	 * @return int Page id, or 0.
	 */
	private function route( string $host ): int {
		$_SERVER['HTTP_HOST'] = $host;
		$this->forget_request();

		return Domain_Router::page_id();
	}

	/**
	 * Writes the domain through the REST API as a user of the given role.
	 *
	 * @param string $role User role.
	 * @param int    $page Page id.
	 * @return int HTTP status.
	 */
	private function save_as( string $role, int $page ): int {
		// Registered before the user is known, as with an application password.
		wp_set_current_user( 0 );
		Meta_Box::register_meta();
		$GLOBALS['wp_rest_server'] = null;
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$request = new WP_REST_Request( 'POST', '/wp/v2/pages/' . $page );
		$request->set_body_params(
			array(
				'title' => "Saved by $role",
				'meta'  => array( Domain_Map::META_KEY => 'kunde.example' ),
			)
		);

		return rest_do_request( $request )->get_status();
	}

	/**
	 * An editor can still save the page, but not its domain.
	 */
	public function test_only_administrators_assign_a_domain(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->assertSame( 200, $this->save_as( 'editor', $page ) );
		$this->assertSame( 'Saved by editor', get_post( $page )->post_title );
		$this->assertSame( array(), Domain_Map::all() );

		$this->assertSame( 200, $this->save_as( 'administrator', $page ) );
		$this->assertSame( $page, Domain_Map::page_for( 'kunde.example' ) );
		$this->assertSame( $page, Domain_Map::page_for( 'www.kunde.example' ) );
	}

	/**
	 * The meta box field is ignored for an editor.
	 */
	public function test_meta_box_needs_the_right(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$_POST = array(
			Meta_Box::NONCE    => wp_create_nonce( Meta_Box::NONCE ),
			'ownpremises_domain' => 'kunde.example',
		);
		$_REQUEST = $_POST;
		Meta_Box::save( $page );

		$_POST    = array();
		$_REQUEST = array();

		$this->assertSame( array(), Domain_Map::all() );
	}

	/**
	 * The site's own address is refused, and ignored where it is already stored.
	 */
	public function test_own_address_cannot_be_assigned(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		foreach ( array( WP_TESTS_DOMAIN, 'www.' . WP_TESTS_DOMAIN, 'https://' . WP_TESTS_DOMAIN . '/x' ) as $domain ) {
			Domain_Map::assign( $page, $domain );
			$this->assertSame( array(), Domain_Map::all(), $domain );
		}

		update_option( Domain_Map::OPTION, array( WP_TESTS_DOMAIN => $page ) );
		$this->assertSame( 0, $this->route( WP_TESTS_DOMAIN ) );
	}

	/**
	 * Only a published page answers, and a domain belongs to one page.
	 */
	public function test_routing(): void {
		$draft = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'draft' ) );
		$page  = self::factory()->post->create( array( 'post_type' => 'page' ) );

		Domain_Map::assign( $draft, 'kunde.example' );
		$this->assertSame( 0, $this->route( 'kunde.example' ) );
		$this->assertSame( 302, Domain_Router::filter_redirect_status( 301 ), 'Browsers must not remember it.' );

		Domain_Map::assign( $page, 'kunde.example' );
		$this->assertSame( $page, $this->route( 'kunde.example' ) );
		$this->assertSame( $page, $this->route( 'www.kunde.example' ) );
		$this->assertSame( 301, Domain_Router::filter_redirect_status( 301 ) );
		$this->assertSame( 0, $this->route( 'other.example' ) );
		$this->assertSame( '', Domain_Map::domain_of( $draft ) );

		wp_trash_post( $page );
		$this->assertSame( 0, $this->route( 'kunde.example' ) );
	}
}

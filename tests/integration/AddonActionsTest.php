<?php
/**
 * The addon list on the overview: what it offers, and what it refuses.
 *
 * Nothing is deleted here: in a development setup the plugin directories are
 * links into the repository, and deleting would follow them.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\Addon_Actions;
use OwnPremises\Addons_Table;
use OwnPremises\Catalog;

/**
 * Actions and rows of the addon list.
 */
class AddonActionsTest extends WP_UnitTestCase {

	private const FILE = 'ownpremises-multi-domain/ownpremises-multi-domain.php';

	/**
	 * An administrator on a site where only the core is active.
	 */
	public function set_up(): void {
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/admin.php';

		update_option( 'active_plugins', array( 'ownpremises/ownpremises.php' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Clears the simulated request.
	 */
	public function tear_down(): void {
		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();

		parent::tear_down();
	}

	/**
	 * An addon as the catalog would describe it.
	 *
	 * @param string $status Catalog status.
	 * @return array<string, mixed> Addon.
	 */
	private static function addon( string $status ): array {
		return array(
			'id'          => 'multi-domain',
			'slug'        => 'ownpremises-multi-domain',
			'file'        => self::FILE,
			'title'       => 'Multi-Domain',
			'description' => 'Text',
			'position'    => 60,
			'status'      => $status,
			'version'     => '1.0.0',
			'has_tab'     => false,
		);
	}

	/**
	 * Runs a request and returns where it ended.
	 *
	 * @param array<string, mixed> $request Request fields.
	 * @return string Redirect target.
	 */
	private function request( array $request ): string {
		$_REQUEST = $request;
		$target   = '';
		$stop     = static function ( $location ) use ( &$target ): void {
			$target = (string) $location;
			throw new RuntimeException( 'redirect' );
		};

		// activate_plugin() announces its own error address first; only the last redirect counts.
		$skip = static fn ( $location ) => str_contains( (string) $location, Addon_Actions::ERROR_ARG ) ? false : $location;

		add_filter( 'wp_redirect', $skip, 1 );
		add_filter(
			'wp_redirect',
			$check = static function ( $location ) use ( $stop ) {
				if ( $location ) {
					$stop( $location );
				}
				return $location;
			},
			2
		);

		try {
			Addon_Actions::handle();
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		} finally {
			remove_filter( 'wp_redirect', $skip, 1 );
			remove_filter( 'wp_redirect', $check, 2 );
		}

		return $target;
	}

	/**
	 * Each state offers its own actions, and none of them is an installation.
	 */
	public function test_row_actions_follow_the_state(): void {
		$this->assertSame( array( 'activate', 'delete' ), array_keys( Addons_Table::actions( self::addon( Catalog::INACTIVE ) ) ) );
		$this->assertSame( array( 'delete' ), array_keys( Addons_Table::actions( self::addon( Catalog::INACTIVE ), array( 'Two Factor' ) ) ) );

		$missing = Addons_Table::actions( self::addon( Catalog::MISSING ) );

		$this->assertSame( array( 'github' ), array_keys( $missing ) );
		$this->assertStringContainsString( 'https://github.com/trstnbde/ownpremises/tree/main/ownpremises-multi-domain', $missing['github'] );

		update_option( 'active_plugins', array( 'ownpremises/ownpremises.php', self::FILE ) );

		$this->assertSame( array( 'deactivate' ), array_keys( Addons_Table::actions( self::addon( Catalog::ACTIVE ) ) ) );
	}

	/**
	 * Built-in features can neither be ticked nor switched off.
	 */
	public function test_built_in_features_have_no_actions(): void {
		$this->assertSame( array(), array_diff( array_keys( Addons_Table::actions( Catalog::all()['consent'] ) ), array( 'settings' ) ) );
		$this->assertSame( array(), Addon_Actions::resolve( array( 'consent', 'content-visibility', 'login-legal-pages', 'akismet', '../x' ) ) );
	}

	/**
	 * Without the right for plugins the list offers and does nothing.
	 */
	public function test_plugin_rights_are_needed(): void {
		$user = self::factory()->user->create_and_get( array( 'role' => 'editor' ) );
		$user->add_cap( OwnPremises\CAPABILITY );
		wp_set_current_user( $user->ID );

		$this->assertSame( array(), Addons_Table::actions( self::addon( Catalog::INACTIVE ) ) );

		$addons = array( 'multi-domain' => self::addon( Catalog::INACTIVE ) );

		foreach ( array( Addon_Actions::ACTIVATE, Addon_Actions::DEACTIVATE, Addon_Actions::DELETE ) as $action ) {
			$this->assertSame( 'error', Addon_Actions::run( $action, $addons )[0], $action );
		}

		$this->assertFalse( is_plugin_active( self::FILE ) );
	}

	/**
	 * One addon is switched on and off again, and the browser returns to the overview.
	 */
	public function test_activate_and_deactivate(): void {
		parse_str( (string) wp_parse_url( Addon_Actions::url( Addon_Actions::ACTIVATE, 'multi-domain' ), PHP_URL_QUERY ), $query );

		$this->assertStringContainsString( 'options-general.php?page=ownpremises', $this->request( $query ) );
		$this->assertTrue( is_plugin_active( self::FILE ) );

		$this->request(
			array(
				'action'   => '-1',
				'action2'  => Addon_Actions::DEACTIVATE,
				'checked'  => array( 'multi-domain', 'consent' ),
				'_wpnonce' => wp_create_nonce( Addon_Actions::BULK_NONCE ),
			)
		);

		$this->assertFalse( is_plugin_active( self::FILE ) );
		$this->assertArrayHasKey( self::FILE, get_option( 'recently_activated' ) );
	}

	/**
	 * A nonce for one addon is good for no other.
	 */
	public function test_nonce_is_bound_to_the_addon(): void {
		parse_str( (string) wp_parse_url( Addon_Actions::url( Addon_Actions::ACTIVATE, 'new-tab' ), PHP_URL_QUERY ), $query );
		$query['addon'] = 'multi-domain';

		$this->expectException( WPDieException::class );
		$this->request( $query );
	}

	/**
	 * Deleting asks first, and an active addon is not up for it.
	 */
	public function test_deleting_needs_confirmation(): void {
		parse_str( (string) wp_parse_url( Addon_Actions::url( Addon_Actions::DELETE, 'multi-domain' ), PHP_URL_QUERY ), $query );

		$this->assertSame( '', $this->request( $query ), 'No redirect: the question is shown.' );
		$this->assertSame( array( 'multi-domain' ), array_keys( Addon_Actions::to_confirm() ) );
		$this->assertFileExists( WP_PLUGIN_DIR . '/' . self::FILE );

		update_option( 'active_plugins', array( 'ownpremises/ownpremises.php', self::FILE ) );

		$this->assertNotSame( '', Addon_Actions::refusal( Addon_Actions::DELETE, self::addon( Catalog::ACTIVE ) ) );
		$this->assertNotSame( '', $this->request( $query ), 'Sent back with an error.' );
	}

	/**
	 * The filters count every row, and the search looks at titles and descriptions.
	 */
	public function test_filter_and_search(): void {
		$addons = array(
			'a' => self::addon( Catalog::INACTIVE ),
			'b' => array_merge( self::addon( Catalog::MISSING ), array( 'title' => 'Other' ) ),
		);

		$_GET  = array( Addons_Table::STATUS_ARG => Catalog::MISSING );
		$table = new Addons_Table( $addons );
		$table->prepare_items();
		$this->assertSame( array( 'b' ), array_keys( $table->items ) );

		$_GET  = array( 's' => 'multi' );
		$table = new Addons_Table( $addons );
		$table->prepare_items();
		$this->assertSame( array( 'a' ), array_keys( $table->items ) );
	}
}

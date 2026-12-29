<?php
/**
 * The handover from the plugins this family was called before December 2026.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\Features;

/**
 * An old plugin is retired once its successor is active, and never uninstalled.
 */
class RenamedPluginsTest extends WP_UnitTestCase {

	private const OLD = 'baukasten/baukasten.php';

	/**
	 * Puts a stand-in for the old plugin into the plugins directory.
	 */
	public function set_up(): void {
		parent::set_up();

		if ( file_exists( WP_PLUGIN_DIR . '/baukasten' ) ) {
			$this->markTestSkipped( 'The plugins directory holds a real copy of the old plugin.' );
		}

		mkdir( WP_PLUGIN_DIR . '/baukasten' );
		file_put_contents( WP_PLUGIN_DIR . '/' . self::OLD, "<?php\n/* Plugin Name: Old */\n" );
	}

	/**
	 * Removes the stand-in.
	 */
	public function tear_down(): void {
		if ( is_file( WP_PLUGIN_DIR . '/' . self::OLD ) && 1 === count( glob( WP_PLUGIN_DIR . '/baukasten/*' ) ) ) {
			unlink( WP_PLUGIN_DIR . '/' . self::OLD );
			rmdir( WP_PLUGIN_DIR . '/baukasten' );
		}

		parent::tear_down();
	}

	/**
	 * Without its successor, the old plugin is left alone.
	 */
	public function test_old_plugin_is_left_alone_until_its_successor_is_active(): void {
		update_option( 'active_plugins', array( self::OLD ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		Features::retire_legacy_plugins();
		Features::refuse_uninstall( self::OLD );

		$this->assertTrue( is_plugin_active( self::OLD ) );
		$this->assertArrayHasKey( 'delete', Features::remove_delete_link( array( 'delete' => 'x' ), self::OLD ) );
	}

	/**
	 * With its successor active, the old plugin is switched off and its delete link gone.
	 */
	public function test_old_plugin_is_retired(): void {
		update_option( 'active_plugins', array( self::OLD, 'ownpremises/ownpremises.php' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		Features::retire_legacy_plugins();

		$this->assertFalse( is_plugin_active( self::OLD ) );
		$this->assertTrue( is_plugin_active( 'ownpremises/ownpremises.php' ) );
		$this->assertArrayNotHasKey( 'delete', Features::remove_delete_link( array( 'delete' => 'x' ), self::OLD ) );
		$this->assertArrayHasKey( 'delete', Features::remove_delete_link( array( 'delete' => 'x' ), 'ownpremises/ownpremises.php' ) );
	}

	/**
	 * The old uninstall routine would delete the shared data, so it must not run.
	 */
	public function test_old_plugin_cannot_be_uninstalled(): void {
		update_option( 'active_plugins', array( 'ownpremises/ownpremises.php' ) );

		$this->expectException( WPDieException::class );

		do_action( 'pre_uninstall_plugin', self::OLD, array() );
	}
}

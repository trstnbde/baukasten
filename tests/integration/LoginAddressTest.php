<?php
/**
 * The login address is off until it is configured, and never takes over an existing one.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\LoginLegalPages\Login_URL;
use OwnPremises\LoginLegalPages\Settings_Tab;

/**
 * Login_URL and the check in the settings tab.
 */
class LoginAddressTest extends WP_UnitTestCase {

	/**
	 * Pretty permalinks, without which there is no login address at all.
	 */
	public function set_up(): void {
		parent::set_up();
		$this->set_permalink_structure( '/%postname%/' );
	}

	/**
	 * A fresh activation leaves wp-login.php alone.
	 */
	public function test_activation_claims_no_address(): void {
		delete_option( Login_URL::OPTION_SLUG );
		OwnPremises\Installer::activate();

		$this->assertSame( '', get_option( Login_URL::OPTION_SLUG ) );
		$this->assertFalse( Login_URL::is_enabled() );
		$this->assertStringContainsString( 'wp-login.php', wp_login_url() );
	}

	/**
	 * A site that already uses an address keeps it.
	 */
	public function test_activation_keeps_a_configured_address(): void {
		update_option( Login_URL::OPTION_SLUG, 'login' );
		OwnPremises\Installer::activate();

		$this->assertSame( home_url( '/login/' ), wp_login_url() );
	}

	/**
	 * Pages, WordPress's own directories and rewrite rules are taken; other words are not.
	 */
	public function test_taken_addresses_are_recognised(): void {
		$this->assertFalse( Settings_Tab::is_slug_taken( 'login' ) );

		self::factory()->post->create( array( 'post_type' => 'page', 'post_name' => 'login', 'post_title' => 'Login' ) );

		$this->assertTrue( Settings_Tab::is_slug_taken( 'login' ) );
		$this->assertTrue( Settings_Tab::is_slug_taken( 'wp-admin' ) );
		$this->assertTrue( Settings_Tab::is_slug_taken( 'wp-json' ) );
		$this->assertFalse( Settings_Tab::is_slug_taken( 'sign-in' ) );
	}
}

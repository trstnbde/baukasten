<?php
/**
 * Two-Factor Approval: the life of a challenge.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\TwoFactor\Challenges;
use OwnPremises\TwoFactor\Settings;

/**
 * Only the right request, in time and once.
 */
class TwoFactorChallengesTest extends WP_UnitTestCase {

	/**
	 * Creates the table.
	 */
	public function set_up(): void {
		parent::set_up();
		Challenges::install();
	}

	/**
	 * An approved challenge signs in once, and only the login it belongs to.
	 */
	public function test_an_approval_is_spent_once(): void {
		$user = self::factory()->user->create();
		$id   = Challenges::create( $user, 'login', 'nonce', '' )['id'];

		$this->assertFalse( Challenges::consume( $id, $user, 'nonce' ), 'Not approved yet.' );

		$row = Challenges::pending_for_user( $user, 'other' );

		$this->assertFalse( Challenges::decide( (int) $row['id'], $user + 1, true ), 'Somebody else.' );
		$this->assertTrue( Challenges::decide( (int) $row['id'], $user, true ) );
		$this->assertFalse( Challenges::consume( $id, $user, 'another login' ) );
		$this->assertFalse( Challenges::consume( $id, $user + 1, 'nonce' ) );
		$this->assertTrue( Challenges::consume( $id, $user, 'nonce' ) );
		$this->assertFalse( Challenges::consume( $id, $user, 'nonce' ) );
	}

	/**
	 * A declined challenge stays declined.
	 */
	public function test_a_declined_challenge_is_worthless(): void {
		$user = self::factory()->user->create();
		$id   = Challenges::create( $user, 'login', 'nonce', '' )['id'];
		$row  = Challenges::pending_for_user( $user, '' );

		$this->assertTrue( Challenges::decide( (int) $row['id'], $user, false ) );
		$this->assertFalse( Challenges::decide( (int) $row['id'], $user, true ) );
		$this->assertFalse( Challenges::consume( $id, $user, 'nonce' ) );
	}

	/**
	 * "Send again" replaces the open request, and counts towards the limit.
	 */
	public function test_repeated_requests_are_limited(): void {
		$user = self::factory()->user->create();

		for ( $i = 0; $i < Settings::rate_limit(); $i++ ) {
			$this->assertNotNull( Challenges::create( $user, 'login', 'nonce', '' ), "Request $i" );
		}

		$this->assertNull( Challenges::create( $user, 'login', 'nonce', '' ) );
		$this->assertNotNull( Challenges::create( self::factory()->user->create(), 'login', 'nonce', '' ), 'Counted per user.' );
	}

	/**
	 * Behind a proxy the prompt names the visitor's network.
	 */
	public function test_context_uses_the_forwarded_address(): void {
		add_filter( 'ownpremises/login/client_ip', static fn () => '203.0.113.77' );

		$this->assertSame( '203.0.113.0', OwnPremises\TwoFactor\Context::ip_label() );
	}
}

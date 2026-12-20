<?php
/**
 * The settings screen: tab order, and that nothing changes the site until it is switched on.
 *
 * @package Baukasten\Tests
 */

use Baukasten\Addons;
use Baukasten\Catalog;
use Baukasten\ConsentBlockingEngine\Settings;

/**
 * Tab order and defaults.
 */
class AdminTabsTest extends WP_UnitTestCase {

	/**
	 * Tab ids in the order the screen shows them: privacy first, then access, then pages and tools.
	 *
	 * @var string[]
	 */
	private const ORDER = array(
		'consent',
		'form-privacy',
		'login-legal-pages',
		'content-visibility',
		'2fa',
		'multi-domain',
		'business-cards',
		'new-tab',
		'wishlist',
		'artifact-editor',
	);

	/**
	 * The tabs that are registered come in the agreed order.
	 */
	public function test_tabs_are_in_the_agreed_order(): void {
		$registered = array_keys( Addons::all() );

		$this->assertSame(
			array_values( array_intersect( self::ORDER, $registered ) ),
			array_values( array_intersect( $registered, self::ORDER ) )
		);
	}

	/**
	 * The overview lists the addons in the order of the tab bar, and its position is the tab's.
	 */
	public function test_catalog_and_tabs_agree(): void {
		$catalog = array_keys( Catalog::all() );

		$this->assertSame( self::ORDER, array_values( array_intersect( $catalog, self::ORDER ) ) );

		foreach ( Catalog::all() as $id => $entry ) {
			if ( Addons::has( $id ) ) {
				$this->assertSame( $entry['position'], (int) Addons::get( $id )['position'], $id );
			}
		}
	}

	/**
	 * Every measure that changes the site as a whole starts switched off.
	 */
	public function test_site_wide_measures_are_off_by_default(): void {
		$defaults = Settings::defaults();

		foreach ( array(
			'block_comment_ip',
			'block_dashboard_requests',
			'auto_update_all',
			'hide_rest_users',
			'disable_author_archives',
			'strip_oembed_author',
			'disable_users_sitemap',
			'disable_xmlrpc',
			'disable_application_passwords',
		) as $key ) {
			$this->assertFalse( $defaults[ $key ], $key );
		}
	}
}

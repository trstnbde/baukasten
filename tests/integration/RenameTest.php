<?php
/**
 * The one-time move from the family's former name.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\Rename;

/**
 * Seeds data under the former names, runs the move, and checks the result.
 */
class RenameTest extends WP_UnitTestCase {

	/**
	 * Options, transients, post types, post meta, user meta, the capability,
	 * cron, the theme's data and Contact Form 7 mail tags move; the names of
	 * the plugins that left the family stay.
	 */
	public function test_moves_the_family_and_leaves_the_others(): void {
		global $wpdb;

		delete_option( 'ownpremises_page_for_terms' );
		add_option( 'baukasten_page_for_terms', 42 );
		add_option( 'baukasten_wishlist_currency', 'CHF' );
		add_option( 'theme_mods_baukasten-tt5-fork', array( 'custom_logo' => 7 ) );
		set_transient( 'baukasten_login_rl_abc', 3, 600 );

		$card = self::factory()->post->create( array( 'post_type' => 'post' ) );
		$wpdb->update( $wpdb->posts, array( 'post_type' => 'baukasten_card' ), array( 'ID' => $card ) );
		add_post_meta( $card, '_baukasten_card_first_name', 'Lena' );
		add_post_meta( $card, '_baukasten_wishlist_person', 'bleibt' );

		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => '<!-- wp:pattern {"slug":"baukasten-tt5-fork/hero"} /--> Ein Baukasten aus Holz.',
			)
		);
		add_post_meta( $page, '_baukasten_visibility', 'private' );

		$form = self::factory()->post->create(
			array(
				'post_type'    => 'wpcf7_contact_form',
				'post_content' => 'To: [_bkbc_card_email]',
			)
		);
		add_post_meta( $form, '_mail', array( 'recipient' => '[_bkbc_card_email]', 'subject' => 'Karte: [_bkbc_card_title]' ) );

		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		update_user_meta( $user, 'baukasten_2fa_notice_dismissed', 1 );
		update_user_meta( $user, '_two_factor_enabled_providers', array( 'Two_Factor_Totp', 'Baukasten_Two_Factor_Approve' ) );
		update_user_meta( $user, 'metaboxhidden_page', array( 'baukasten-content-visibility', 'slugdiv' ) );
		update_user_meta( $user, 'description', 'Ich mag baukasten-Spiele.' );

		$admin = get_role( 'administrator' );
		$admin->add_cap( 'manage_baukasten' );
		$admin->remove_cap( 'manage_ownpremises' );

		wp_schedule_event( time() + 60, 'daily', 'baukasten/2fa/purge' );

		Rename::run();
		clean_post_cache( $card );
		clean_post_cache( $page );
		clean_post_cache( $form );

		$this->assertSame( 42, (int) get_option( 'ownpremises_page_for_terms' ) );
		$this->assertFalse( get_option( 'baukasten_page_for_terms' ) );
		$this->assertSame( 'CHF', get_option( 'baukasten_wishlist_currency' ), 'Wunschliste moves its own options.' );
		$this->assertSame( array( 'custom_logo' => 7 ), get_option( 'theme_mods_baukasten-tt5-fork' ), 'Theme options move only on the switch.' );
		$this->assertFalse( get_transient( 'baukasten_login_rl_abc' ) );

		$this->assertSame( 'ownpremises_card', get_post_type( $card ) );
		$this->assertSame( 'Lena', get_post_meta( $card, '_ownpremises_card_first_name', true ) );
		$this->assertSame( 'bleibt', get_post_meta( $card, '_baukasten_wishlist_person', true ) );
		$this->assertSame( 'private', get_post_meta( $page, '_ownpremises_visibility', true ) );

		$content = get_post_field( 'post_content', $page );
		$this->assertStringContainsString( '"slug":"baukasten-tt5-fork/hero"', $content, 'The theme slug changes only on the switch.' );
		$this->assertStringContainsString( 'Ein Baukasten aus Holz.', $content, 'Text of the site is left alone.' );

		$this->assertSame( 'To: [_opbc_card_email]', get_post_field( 'post_content', $form ) );
		$this->assertSame( array( 'recipient' => '[_opbc_card_email]', 'subject' => 'Karte: [_opbc_card_title]' ), get_post_meta( $form, '_mail', true ) );

		$this->assertSame( '1', (string) get_user_meta( $user, 'ownpremises_2fa_notice_dismissed', true ) );
		$this->assertSame( array( 'Two_Factor_Totp', 'OwnPremises_Two_Factor_Approve' ), get_user_meta( $user, '_two_factor_enabled_providers', true ) );
		$this->assertSame( array( 'ownpremises-content-visibility', 'slugdiv' ), get_user_meta( $user, 'metaboxhidden_page', true ) );
		$this->assertSame( 'Ich mag baukasten-Spiele.', get_user_meta( $user, 'description', true ), 'Free text is left alone.' );

		$admin = get_role( 'administrator' );
		$this->assertTrue( $admin->has_cap( 'manage_ownpremises' ) );
		$this->assertFalse( $admin->has_cap( 'manage_baukasten' ) );
		$this->assertFalse( wp_next_scheduled( 'baukasten/2fa/purge' ) );

		$before = $wpdb->get_var( "SELECT MD5( GROUP_CONCAT( post_type, post_content ORDER BY ID ) ) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		Rename::run();
		$after = $wpdb->get_var( "SELECT MD5( GROUP_CONCAT( post_type, post_content ORDER BY ID ) ) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$this->assertSame( $before, $after, 'A second run changes nothing.' );
		$this->assertSame( 42, (int) get_option( 'ownpremises_page_for_terms' ) );
	}

	/**
	 * A current option wins over a former one that is still stored.
	 */
	public function test_current_option_wins(): void {
		update_option( 'ownpremises_login_slug', 'anmelden' );
		add_option( 'baukasten_login_slug', 'login' );

		Rename::run();

		$this->assertSame( 'anmelden', get_option( 'ownpremises_login_slug' ) );
		$this->assertFalse( get_option( 'baukasten_login_slug' ) );
	}

	/**
	 * The consent log table is renamed when only the former one exists.
	 */
	public function test_renames_the_consent_log_table(): void {
		global $wpdb;

		$current = $wpdb->prefix . 'ownpremises_consent_log';
		$former  = $wpdb->prefix . 'baukasten_consent_log';

		// The test case turns CREATE and DROP into temporary tables, which a
		// real RENAME TABLE cannot see. Real tables here; restored at the end.
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE IF EXISTS {$current}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$former}" );
		$wpdb->query( "CREATE TABLE {$former} ( id bigint unsigned NOT NULL AUTO_INCREMENT, PRIMARY KEY ( id ) )" );
		$wpdb->query( "INSERT INTO {$former} ( id ) VALUES ( 5 )" );

		Rename::run();

		$this->assertSame( $current, $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $current ) ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $former ) ) );
		$this->assertSame( '5', (string) $wpdb->get_var( "SELECT id FROM {$current}" ) );

		$wpdb->query( "DROP TABLE IF EXISTS {$current}" );
		// phpcs:enable
		\OwnPremises\ConsentBlockingEngine\Consent_Log::install();

		add_filter( 'query', array( $this, '_create_temporary_tables' ) );
		add_filter( 'query', array( $this, '_drop_temporary_tables' ) );
	}
	/**
	 * The plugin never switches the theme, not even when the new folder is
	 * there; it only says so. When the user switches, customizations and
	 * content follow.
	 */
	public function test_never_switches_the_theme_and_takes_over_after_the_users_switch(): void {
		$root = get_temp_dir() . 'op-themes-' . wp_generate_password( 6, false );
		wp_mkdir_p( $root . '/baukasten-tt5-fork' );
		file_put_contents( $root . '/baukasten-tt5-fork/style.css', "/*\nTheme Name: Former\n*/" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $root . '/baukasten-tt5-fork/index.php', '<?php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		register_theme_directory( $root );
		search_theme_directories( true );

		update_option( 'stylesheet', 'baukasten-tt5-fork' );
		update_option( 'template', 'baukasten-tt5-fork' );
		update_option( 'theme_mods_baukasten-tt5-fork', array( 'background_color' => 'abcdef' ) );
		delete_option( 'theme_mods_ownpremises-tt5-fork' );
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => '<!-- wp:pattern {"slug":"baukasten-tt5-fork/hero"} /-->' ) );

		$this->assertFalse( Rename::former_theme_active(), 'No new folder yet: no notice.' );

		wp_mkdir_p( $root . '/ownpremises-tt5-fork' );
		file_put_contents( $root . '/ownpremises-tt5-fork/style.css', "/*\nTheme Name: OwnPremises Theme: TT5 Fork\n*/" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $root . '/ownpremises-tt5-fork/index.php', '<?php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		search_theme_directories( true );
		wp_clean_themes_cache();

		// A request with both folders present changes nothing.
		delete_option( Rename::DONE );
		Rename::maybe_run();

		$this->assertSame( 'baukasten-tt5-fork', get_option( 'stylesheet' ) );
		$this->assertSame( 'baukasten-tt5-fork', get_option( 'template' ) );
		$this->assertSame( array( 'background_color' => 'abcdef' ), get_option( 'theme_mods_baukasten-tt5-fork' ) );
		$this->assertTrue( Rename::former_theme_active() );

		// The notice, for someone who may switch themes, on the Themes screen.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'themes' );
		ob_start();
		Rename::theme_notice();
		$notice = (string) ob_get_clean();
		$this->assertStringContainsString( 'themes.php', $notice );
		$this->assertStringNotContainsString( 'action=activate', $notice, 'The notice links to the Themes screen, it does not switch.' );

		update_user_meta( get_current_user_id(), Rename::NOTICE_DISMISSED, 1 );
		ob_start();
		Rename::theme_notice();
		$this->assertSame( '', (string) ob_get_clean(), 'Dismissed: no notice.' );
		set_current_screen( 'front' );

		// The user switches. In the admin, switch_theme() creates the new
		// folder's mods; the former ones still win.
		$former = wp_get_theme( 'baukasten-tt5-fork' );
		switch_theme( 'ownpremises-tt5-fork' );
		update_option( 'theme_mods_ownpremises-tt5-fork', array( 'nav_menu_locations' => array() ) );
		do_action( 'after_switch_theme', $former->get( 'Name' ), $former );
		clean_post_cache( $page );

		$this->assertSame( 'ownpremises-tt5-fork', get_option( 'stylesheet' ) );
		$this->assertSame(
			array(
				'nav_menu_locations' => array(),
				'background_color'   => 'abcdef',
			),
			get_option( 'theme_mods_ownpremises-tt5-fork' )
		);
		$this->assertFalse( get_option( 'theme_mods_baukasten-tt5-fork' ) );
		$this->assertStringContainsString( '"slug":"ownpremises-tt5-fork/hero"', get_post_field( 'post_content', $page ) );
		$this->assertFalse( Rename::former_theme_active() );
	}

	/**
	 * Switching from any other theme leaves the content alone.
	 */
	public function test_takes_nothing_over_from_another_theme(): void {
		$page  = self::factory()->post->create( array( 'post_type' => 'page', 'post_content' => '<!-- wp:pattern {"slug":"baukasten-tt5-fork/hero"} /-->' ) );
		$other = wp_get_theme( 'default' );

		update_option( 'stylesheet', 'ownpremises-tt5-fork' );
		Rename::take_over_theme( $other->get( 'Name' ), $other );
		clean_post_cache( $page );

		$this->assertStringContainsString( 'baukasten-tt5-fork/hero', get_post_field( 'post_content', $page ) );
		update_option( 'stylesheet', WP_DEFAULT_THEME );
	}
	/**
	 * Activating the core over a site that still has the former plugin keeps
	 * the site's settings: the move runs before the defaults are added.
	 */
	public function test_activation_moves_before_adding_defaults(): void {
		delete_option( Rename::DONE );
		delete_option( 'ownpremises_page_for_terms' );
		delete_option( 'ownpremises_login_slug' );
		add_option( 'baukasten_page_for_terms', 2 );
		add_option( 'baukasten_login_slug', 'anmelden' );

		\OwnPremises\Installer::activate();

		$this->assertSame( 2, (int) get_option( 'ownpremises_page_for_terms' ) );
		$this->assertSame( 'anmelden', get_option( 'ownpremises_login_slug' ) );
		$this->assertFalse( get_option( 'baukasten_login_slug' ) );
	}
}
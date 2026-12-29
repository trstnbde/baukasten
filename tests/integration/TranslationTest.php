<?php
/**
 * The bundled German translation loads without load_plugin_textdomain().
 *
 * @package OwnPremises\Tests
 */

/**
 * The plugin loads a translation its own archive carries.
 */
class TranslationTest extends WP_UnitTestCase {

	/**
	 * Back to English after each test.
	 */
	public function tear_down(): void {
		remove_all_filters( 'determine_locale' );
		OwnPremises\Loader::load_bundled_translation();
		parent::tear_down();
	}

	/**
	 * A string of the plugin comes out in German under de_DE.
	 */
	public function test_bundled_german_is_used(): void {
		if ( ! is_readable( OwnPremises\PLUGIN_DIR . 'languages/ownpremises-de_DE.mo' ) ) {
			$this->markTestSkipped( 'The archive for WordPress.org carries no .mo file.' );
		}

		add_filter( 'determine_locale', static fn() => 'de_DE' );
		OwnPremises\Loader::load_bundled_translation();

		$this->assertSame( 'Einstellungen gespeichert.', __( 'Settings saved.', 'ownpremises' ) );
	}

	/**
	 * Without a file for the locale nothing is loaded and English stays.
	 */
	public function test_no_file_keeps_english(): void {
		add_filter( 'determine_locale', static fn() => 'fr_FR' );
		OwnPremises\Loader::load_bundled_translation();

		$this->assertSame( 'Settings saved.', __( 'Settings saved.', 'ownpremises' ) );
	}
}

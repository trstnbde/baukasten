<?php
/**
 * Plugin bootstrap.
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

/**
 * Wires up the plugin: the features, the addon registry and the admin surface.
 */
final class Loader {

	/**
	 * Admin controller.
	 *
	 * @var Admin|null
	 */
	private ?Admin $admin = null;

	/**
	 * Registers all hooks.
	 *
	 * @return void
	 */
	public function run(): void {
		Rename::register();
		add_action( 'init', array( __CLASS__, 'load_bundled_translation' ), 1 );
		add_action( 'change_locale', array( __CLASS__, 'load_bundled_translation' ) );
		add_action( 'wp_loaded', array( Installer::class, 'maybe_install_features' ), 1 );
		add_action( 'init', array( Addons::class, 'collect' ), 20 );

		if ( is_admin() ) {
			add_action( 'admin_init', array( Installer::class, 'maybe_upgrade' ) );

			$this->admin = new Admin();
			$this->admin->register();
		}
	}

	/**
	 * Returns the admin controller, if the request is an admin request.
	 *
	 * @return Admin|null Admin controller.
	 */
	public function admin(): ?Admin {
		return $this->admin;
	}
	/**
	 * Loads a translation the package carries itself.
	 *
	 * WordPress loads translations from translate.wordpress.org on its own, and
	 * the archive for the directory carries no .mo file, so this does nothing
	 * there. The archive from GitHub ships `languages/ownpremises-<locale>.mo`,
	 * which WordPress would not find by itself.
	 *
	 * @return void
	 */
	public static function load_bundled_translation(): void {
		$file = PLUGIN_DIR . 'languages/ownpremises-' . determine_locale() . '.mo';

		unload_textdomain( 'ownpremises', true );

		if ( is_readable( $file ) ) {
			load_textdomain( 'ownpremises', $file );
		}
	}
}

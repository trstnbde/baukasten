<?php
/**
 * Plugin bootstrap.
 *
 * @package Baukasten
 */

namespace Baukasten;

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
}

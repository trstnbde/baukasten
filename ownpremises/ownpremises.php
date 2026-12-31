<?php
/**
 * Plugin Name:       OwnPremises - Privacy and Business Tools
 * Plugin URI:        https://github.com/trstnbde/ownpremises
 * Description:       Consent-based blocking of third parties, a public/private switch on all content, legal links on a tidy login screen, and site hardening you switch on yourself. Business tools come as separate addons.
 * Version:           1.1.1
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises
 * Domain Path:       /languages
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

/*
 * A second copy of this plugin in another folder stands back. The plugins it
 * used to be (Baukasten until 1.0.x) have their own namespace and are retired by
 * `Features::retire_legacy_plugins()`; their data moves in `Rename`.
 */
if ( defined( 'OwnPremises\VERSION' ) ) {
	return;
}

const VERSION = '1.1.1';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'OwnPremises\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory, with trailing slash.
 */
define( 'OwnPremises\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'OwnPremises\PLUGIN_FILE', __FILE__ );

/**
 * Capability required to reach the OwnPremises settings screen.
 */
const CAPABILITY = 'manage_ownpremises';

require_once PLUGIN_DIR . 'includes/class-autoloader.php';

Autoloader::register();

register_activation_hook( __FILE__, array( Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Installer::class, 'deactivate' ) );

Features::load();

( new Loader() )->run();

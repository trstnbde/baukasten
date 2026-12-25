<?php
/**
 * Plugin Name:       OwnPremises - Privacy and Business Tools
 * Plugin URI:        https://github.com/trstnbde/ownpremises
 * Description:       Consent-based blocking of third parties, site hardening, a public/private switch on all content, and legal links on a tidy login screen. Business tools come as separate addons.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises
 * Domain Path:       /languages
 *
 * @package Baukasten
 */

namespace Baukasten;

defined( 'ABSPATH' ) || exit;

/*
 * This plugin used to be called Baukasten, in the folder `baukasten`, and keeps
 * its namespace. While the old one is still active its code is already loaded,
 * so this one only sees to it that the old one is deactivated.
 */
if ( defined( 'Baukasten\VERSION' ) ) {
	require_once __DIR__ . '/includes/handover.php';

	return;
}

const VERSION = '1.0.0';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory, with trailing slash.
 */
define( 'Baukasten\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\PLUGIN_FILE', __FILE__ );

/**
 * Capability required to reach the OwnPremises settings screen.
 */
const CAPABILITY = 'manage_baukasten';

require_once PLUGIN_DIR . 'includes/class-autoloader.php';

Autoloader::register();

register_activation_hook( __FILE__, array( Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Installer::class, 'deactivate' ) );

Features::load();

( new Loader() )->run();

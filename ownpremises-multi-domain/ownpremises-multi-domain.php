<?php
/**
 * Plugin Name:       OwnPremises Addon: Multi-Domain Landingpage
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-multi-domain
 * Description:       Assigns domains to pages, so one WordPress install serves a different front page under each domain.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  ownpremises
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises-multi-domain
 * Domain Path:       /languages
 *
 * @package Baukasten\MultiDomain
 */

namespace Baukasten\MultiDomain;

defined( 'ABSPATH' ) || exit;

/*
 * This addon used to be the plugin `baukasten-multi-domain` and keeps its namespace.
 * While the old one is still active its code is already loaded, so this one
 * stands back for the request; the core deactivates the old one on the next
 * admin request (`Baukasten\Features::retire_legacy_plugins()`).
 */
if ( defined( 'Baukasten\MultiDomain\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.0.0';
const TEXTDOMAIN = 'ownpremises-multi-domain';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\MultiDomain\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'Baukasten\MultiDomain\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\MultiDomain\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

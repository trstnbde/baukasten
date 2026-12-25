<?php
/**
 * Plugin Name:       OwnPremises Addon: Business Cards
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-business-cards
 * Description:       Digital business cards as a custom post type, served on their own short URL and detached from the active theme.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  ownpremises, contact-form-7
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises-business-cards
 * Domain Path:       /languages
 *
 * @package Baukasten\BusinessCards
 */

namespace Baukasten\BusinessCards;

defined( 'ABSPATH' ) || exit;

/*
 * This addon used to be the plugin `baukasten-business-cards` and keeps its namespace.
 * While the old one is still active its code is already loaded, so this one
 * stands back for the request; the core deactivates the old one on the next
 * admin request (`Baukasten\Features::retire_legacy_plugins()`).
 */
if ( defined( 'Baukasten\BusinessCards\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.0.0';
const TEXTDOMAIN = 'ownpremises-business-cards';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\BusinessCards\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'Baukasten\BusinessCards\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\BusinessCards\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

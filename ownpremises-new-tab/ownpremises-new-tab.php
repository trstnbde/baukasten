<?php
/**
 * Plugin Name:       OwnPremises Addon: New Tab Page
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-new-tab
 * Description:       Turns one page into a browser start page: search, favourites in groups, a greeting and a background, detached from the theme.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  ownpremises
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises-new-tab
 * Domain Path:       /languages
 *
 * @package Baukasten\NewTab
 */

namespace Baukasten\NewTab;

defined( 'ABSPATH' ) || exit;

/*
 * This addon used to be the plugin `baukasten-new-tab` and keeps its namespace.
 * While the old one is still active its code is already loaded, so this one
 * stands back for the request; the core deactivates the old one on the next
 * admin request (`Baukasten\Features::retire_legacy_plugins()`).
 */
if ( defined( 'Baukasten\NewTab\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.0.0';
const TEXTDOMAIN = 'ownpremises-new-tab';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\NewTab\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\NewTab\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

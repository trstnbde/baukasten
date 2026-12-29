<?php
/**
 * Plugin Name:       OwnPremises Addon: Form Privacy
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-form-privacy
 * Description:       Contact Form 7 and Flamingo without the leaks: form assets only where a form is, no IP address, no address book, a retention period, an exporter, and spam protection without a third party.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  ownpremises, contact-form-7
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises-form-privacy
 * Domain Path:       /languages
 *
 * @package OwnPremises\FormPrivacy
 */

namespace OwnPremises\FormPrivacy;

defined( 'ABSPATH' ) || exit;

/*
 * A second copy of this addon in another folder stands back for the request.
 * The plugin it used to be (`baukasten-…` until 1.0.x) has its own namespace;
 * the core retires it (`OwnPremises\Features::retire_legacy_plugins()`).
 */
if ( defined( 'OwnPremises\FormPrivacy\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.1.0';
const TEXTDOMAIN = 'ownpremises-form-privacy';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'OwnPremises\FormPrivacy\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'OwnPremises\FormPrivacy\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'OwnPremises\FormPrivacy\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

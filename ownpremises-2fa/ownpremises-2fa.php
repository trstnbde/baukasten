<?php
/**
 * Plugin Name:       OwnPremises Addon: Two-Factor Approval
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-2fa
 * Description:       Adds a two-factor method that asks a second, already signed-in browser session to approve the login from the WordPress admin bar.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  ownpremises, two-factor
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ownpremises-2fa
 * Domain Path:       /languages
 *
 * @package Baukasten\TwoFactor
 */

namespace Baukasten\TwoFactor;

defined( 'ABSPATH' ) || exit;

/*
 * This addon used to be the plugin `baukasten-2fa` and keeps its namespace.
 * While the old one is still active its code is already loaded, so this one
 * stands back for the request; the core deactivates the old one on the next
 * admin request (`Baukasten\Features::retire_legacy_plugins()`).
 */
if ( defined( 'Baukasten\TwoFactor\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.0.0';
const TEXTDOMAIN = 'ownpremises-2fa';

/**
 * The key this provider is registered under in Two Factor.
 *
 * Two Factor stores this string in user meta, in session meta and in the
 * site-wide allowlist option, so it is effectively a data format: renaming the
 * class later is a migration, not a rename.
 */
const PROVIDER_KEY = 'Baukasten_Two_Factor_Approve';

/**
 * Cron hook that deletes decided and expired challenges.
 */
const PURGE_HOOK = 'baukasten/2fa/purge';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\TwoFactor\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'Baukasten\TwoFactor\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\TwoFactor\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

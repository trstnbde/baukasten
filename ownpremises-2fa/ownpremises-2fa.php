<?php
/**
 * Plugin Name:       OwnPremises Addon: Two-Factor Approval
 * Plugin URI:        https://github.com/trstnbde/ownpremises/tree/main/ownpremises-2fa
 * Description:       Adds a two-factor method that asks a second, already signed-in browser session to approve the login from the WordPress admin bar.
 * Version:           1.1.1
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
 * @package OwnPremises\TwoFactor
 */

namespace OwnPremises\TwoFactor;

defined( 'ABSPATH' ) || exit;

/*
 * A second copy of this addon in another folder stands back for the request.
 * The plugin it used to be (`baukasten-…` until 1.0.x) has its own namespace;
 * the core retires it (`OwnPremises\Features::retire_legacy_plugins()`).
 */
if ( defined( 'OwnPremises\TwoFactor\PLUGIN_FILE' ) ) {
	return;
}

const VERSION    = '1.1.1';
const TEXTDOMAIN = 'ownpremises-2fa';

/**
 * The key this provider is registered under in Two Factor.
 *
 * Two Factor stores this string in user meta, in session meta and in the
 * site-wide allowlist option, so it is effectively a data format: renaming the
 * class later is a migration, not a rename.
 */
const PROVIDER_KEY = 'OwnPremises_Two_Factor_Approve';

/**
 * Cron hook that deletes decided and expired challenges.
 */
const PURGE_HOOK = 'ownpremises/2fa/purge';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'OwnPremises\TwoFactor\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'OwnPremises\TwoFactor\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'OwnPremises\TwoFactor\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/bootstrap.php';

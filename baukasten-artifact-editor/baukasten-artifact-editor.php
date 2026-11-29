<?php
/**
 * Plugin Name:       Baukasten Addon: Artifact Editor
 * Plugin URI:        https://github.com/trstnbde/baukasten
 * Description:       Publishes AI artifacts as HTML or Markdown, each on its own random address, from a file tree editor on a password-protected page.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Tested up to:      7.1
 * Requires PHP:      8.1
 * Requires Plugins:  baukasten
 * Author:            Torsten B.
 * Author URI:        https://github.com/trstnbde
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       baukasten-artifact-editor
 * Domain Path:       /languages
 * Update URI:        https://github.com/trstnbde/baukasten
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

const VERSION    = '1.0.0';
const TEXTDOMAIN = 'baukasten-artifact-editor';

/**
 * Absolute path to the plugin directory, with trailing slash.
 */
define( 'Baukasten\ArtifactEditor\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL of the plugin directory, with trailing slash.
 */
define( 'Baukasten\ArtifactEditor\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Absolute path to the main plugin file.
 */
define( 'Baukasten\ArtifactEditor\PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/lib/parsedown/class-parsedown.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-post-types.php';
require_once __DIR__ . '/includes/class-permalink-field.php';
require_once __DIR__ . '/includes/class-slug.php';
require_once __DIR__ . '/includes/class-names.php';
require_once __DIR__ . '/includes/class-store.php';
require_once __DIR__ . '/includes/class-markdown.php';
require_once __DIR__ . '/includes/class-access.php';
require_once __DIR__ . '/includes/class-assets.php';
require_once __DIR__ . '/includes/class-rest-controller.php';
require_once __DIR__ . '/includes/class-renderer.php';
require_once __DIR__ . '/includes/class-editor-page.php';
require_once __DIR__ . '/includes/class-admin-screens.php';
require_once __DIR__ . '/includes/class-settings-tab.php';

/**
 * Registers all hooks.
 *
 * @return void
 */
function boot(): void {
	add_action( 'init', __NAMESPACE__ . '\load_textdomain', 1 );

	Post_Types::register();
	Slug::register();
	Access::register();
	REST_Controller::register();
	Renderer::register();
	Editor_Page::register();

	if ( is_admin() ) {
		Permalink_Field::register();
		Admin_Screens::register();
		Settings_Tab::register();
	}
}

/**
 * Loads the plugin translations.
 *
 * On `init` rather than on `plugins_loaded`: since WordPress 6.7 loading a
 * text domain before `init` is flagged as doing it wrong.
 *
 * @return void
 */
function load_textdomain(): void {
	load_plugin_textdomain( TEXTDOMAIN, false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
}

/**
 * Runs once on activation.
 *
 * @return void
 */
function activate(): void {
	add_option( Settings::OPTION_MAX_SIZE, Settings::DEFAULT_MAX_SIZE, '', false );
	add_option( Settings::OPTION_BASE, Settings::DEFAULT_BASE, '', true );

	Post_Types::register_post_types();
	flush_rewrite_rules( false );
	update_option( Post_Types::OPTION_STAMP, Post_Types::stamp(), true );
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );

register_activation_hook( __FILE__, __NAMESPACE__ . '\activate' );

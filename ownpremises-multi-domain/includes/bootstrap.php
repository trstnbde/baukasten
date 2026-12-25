<?php
/**
 * Loads the classes and registers the hooks of Multi-Domain Landingpage.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package Baukasten\MultiDomain
 */

namespace Baukasten\MultiDomain;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-domain.php';
require_once __DIR__ . '/class-domain-map.php';
require_once __DIR__ . '/class-domain-router.php';
require_once __DIR__ . '/class-page-list.php';
require_once __DIR__ . '/class-meta-box.php';
require_once __DIR__ . '/class-settings-tab.php';

/**
 * Registers all hooks.
 *
 * @return void
 */
function boot(): void {
	add_action( 'init', __NAMESPACE__ . '\\load_textdomain', 1 );

	Domain_Map::register();
	Meta_Box::register();
	Domain_Router::register();

	if ( is_admin() ) {
		Page_List::register();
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
 * Rebuilds rather than starting empty: a site that had this plugin before
 * still has the meta on its pages, and reactivating should pick it back up
 * instead of quietly serving the wrong front page.
 *
 * @return void
 */
function activate(): void {
	Domain_Map::rebuild();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\boot' );

register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\activate' );

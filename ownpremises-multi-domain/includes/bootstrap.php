<?php
/**
 * Loads the classes and registers the hooks of Multi-Domain Landingpage.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package OwnPremises\MultiDomain
 */

namespace OwnPremises\MultiDomain;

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
	add_action( 'change_locale', __NAMESPACE__ . '\\load_textdomain' );

	Domain_Map::register();
	Meta_Box::register();
	Domain_Router::register();

	if ( is_admin() ) {
		Page_List::register();
		Settings_Tab::register();
	}
}

/**
 * Loads a translation the package carries itself.
 *
 * WordPress loads translations from translate.wordpress.org on its own, and
 * the archive for the directory carries no .mo file, so this does nothing
 * there. The archive from GitHub ships `languages/<text-domain>-<locale>.mo`,
 * which WordPress would not find by itself.
 *
 * @return void
 */
function load_textdomain(): void {
	$file = PLUGIN_DIR . 'languages/' . TEXTDOMAIN . '-' . determine_locale() . '.mo';

	\unload_textdomain( TEXTDOMAIN, true );

	if ( is_readable( $file ) ) {
		\load_textdomain( TEXTDOMAIN, $file );
	}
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

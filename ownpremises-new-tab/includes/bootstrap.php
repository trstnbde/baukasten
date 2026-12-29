<?php
/**
 * Loads the classes and registers the hooks of New Tab Page.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package OwnPremises\NewTab
 */

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-clock.php';
require_once __DIR__ . '/class-holidays.php';
require_once __DIR__ . '/class-greetings.php';
require_once __DIR__ . '/class-search.php';
require_once __DIR__ . '/class-suggest.php';
require_once __DIR__ . '/class-unsplash.php';
require_once __DIR__ . '/class-backgrounds.php';
require_once __DIR__ . '/class-favicons.php';
require_once __DIR__ . '/class-legal-links.php';
require_once __DIR__ . '/class-page-setting.php';
require_once __DIR__ . '/class-admin-bar.php';
require_once __DIR__ . '/class-rest-controller.php';
require_once __DIR__ . '/class-renderer.php';
require_once __DIR__ . '/class-pwa.php';
require_once __DIR__ . '/class-settings-tab.php';

/**
 * Registers all hooks.
 *
 * @return void
 */
function boot(): void {
	add_action( 'init', __NAMESPACE__ . '\load_textdomain', 1 );
	add_action( 'change_locale', __NAMESPACE__ . '\load_textdomain' );

	Page_Setting::register();
	Admin_Bar::register();
	Renderer::register();
	PWA::register();
	REST_Controller::register();
	Favicons::register();
	Backgrounds::register();

	if ( is_admin() ) {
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
 * The URL of a file in this plugin.
 *
 * Through `plugins_url()` on every call rather than a constant taken at
 * include time, so the Multi-Domain addon can point it at the host the page
 * was requested on.
 *
 * @param string $path Path relative to the plugin directory.
 * @return string URL.
 */
function plugin_url( string $path ): string {
	return plugins_url( $path, PLUGIN_FILE );
}

/**
 * Runs once on activation.
 *
 * @return void
 */
function activate(): void {
	add_option( Settings::OPTION, Settings::defaults(), '', true );

	Favicons::schedule();
}

/**
 * Runs once on deactivation.
 *
 * Settings and the selected page stay; only the weekly icon refresh stops.
 *
 * @return void
 */
function deactivate(): void {
	wp_clear_scheduled_hook( Favicons::CRON_HOOK );
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );

register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\activate' );
register_deactivation_hook( PLUGIN_FILE, __NAMESPACE__ . '\deactivate' );

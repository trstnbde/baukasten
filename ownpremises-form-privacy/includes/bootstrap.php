<?php
/**
 * Loads the classes and registers the hooks of Form Privacy.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package OwnPremises\FormPrivacy
 */

namespace OwnPremises\FormPrivacy;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-assets.php';
require_once __DIR__ . '/class-remote-ip.php';
require_once __DIR__ . '/class-address-book.php';
require_once __DIR__ . '/class-submissions.php';
require_once __DIR__ . '/class-retention.php';
require_once __DIR__ . '/class-cleanup.php';
require_once __DIR__ . '/class-exporter.php';
require_once __DIR__ . '/class-policy-text.php';
require_once __DIR__ . '/class-honeypot.php';
require_once __DIR__ . '/class-cli.php';
require_once __DIR__ . '/class-settings-tab.php';

/**
 * Registers all hooks.
 *
 * Filters are registered whatever is installed. They only ever run when
 * Contact Form 7 or Flamingo fires them, so a missing plugin simply means they
 * never do. Only calls into those plugins are guarded.
 *
 * @return void
 */
function boot(): void {
	add_action( 'init', __NAMESPACE__ . '\\load_textdomain', 1 );
	add_action( 'change_locale', __NAMESPACE__ . '\\load_textdomain' );

	Assets::register();
	Remote_Ip::register();
	Address_Book::register();
	Submissions::register();
	Retention::register();
	Exporter::register();
	Policy_Text::register();
	Honeypot::register();
	CLI::register();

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
 * Runs once on activation.
 *
 * The cleanup of existing data is not part of it and never will be: it deletes
 * things, and that is a decision somebody makes on the settings tab.
 *
 * @return void
 */
function activate(): void {
	add_option( Settings::OPTION, Settings::defaults(), '', true );

	Retention::schedule();
}

/**
 * Runs on deactivation.
 *
 * @return void
 */
function deactivate(): void {
	Retention::unschedule();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\boot' );

register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\activate' );
register_deactivation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\deactivate' );

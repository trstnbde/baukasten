<?php
/**
 * Loads the classes and registers the hooks of Business Cards.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package OwnPremises\BusinessCards
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-fields.php';
require_once __DIR__ . '/class-icons.php';
require_once __DIR__ . '/class-obfuscate.php';
require_once __DIR__ . '/class-skins.php';
require_once __DIR__ . '/class-legal-links.php';
require_once __DIR__ . '/class-post-type.php';
require_once __DIR__ . '/class-slug.php';
require_once __DIR__ . '/class-permalink-field.php';
require_once __DIR__ . '/class-meta-boxes.php';
require_once __DIR__ . '/class-renderer.php';
require_once __DIR__ . '/class-vcard.php';
require_once __DIR__ . '/class-pass.php';
require_once __DIR__ . '/class-forms.php';
require_once __DIR__ . '/class-settings-tab.php';

/**
 * Registers all hooks.
 *
 * @return void
 */
function boot(): void {
	add_action( 'init', __NAMESPACE__ . '\load_textdomain', 1 );
	add_action( 'change_locale', __NAMESPACE__ . '\load_textdomain' );

	Post_Type::register();
	Slug::register();
	Renderer::register();
	VCard::register();
	Pass::register();
	Forms::register();

	if ( is_admin() ) {
		Meta_Boxes::register();
		Permalink_Field::register();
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
 * `activate_plugin()` includes this file mid-request, long after
 * `plugins_loaded` has fired, so `boot()` never ran and the post type is not
 * registered. Registering it here first is what makes the flush write rules
 * for the card route rather than rules without it.
 *
 * @return void
 */
function activate(): void {
	add_option( Settings::OPTION_BASE, Settings::DEFAULT_BASE, '', true );

	Post_Type::register_post_type();

	flush_rewrite_rules();
}

/**
 * Runs once on deactivation.
 *
 * The post type is likewise not registered in this request, so a plain flush
 * regenerates the rules without the card route — which is exactly right.
 *
 * @return void
 */
function deactivate(): void {
	delete_option( Post_Type::OPTION_STAMP );

	flush_rewrite_rules();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );

register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\activate' );
register_deactivation_hook( PLUGIN_FILE, __NAMESPACE__ . '\deactivate' );

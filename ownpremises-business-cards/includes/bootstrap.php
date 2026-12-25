<?php
/**
 * Loads the classes and registers the hooks of Business Cards.
 *
 * Apart from the main file because PHP declares the functions of a file before
 * it runs the first line: the main file could not stand back for the old
 * plugin if it declared them itself.
 *
 * @package Baukasten\BusinessCards
 */

namespace Baukasten\BusinessCards;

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

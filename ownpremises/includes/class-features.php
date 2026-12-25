<?php
/**
 * The features built into the core.
 *
 * @package Baukasten
 */

namespace Baukasten;

defined( 'ABSPATH' ) || exit;

/**
 * Loads Consent Blocking Engine, Content Visibility and Login Legal Pages.
 *
 * Until they were merged into the core these were three separate plugins.
 * Their code moved unchanged into `features/<slug>/`, and each keeps its own
 * namespace, options and hooks. What this class adds is the handover from a
 * site that still has one of the old plugins installed:
 *
 * - WordPress loads `baukasten-consent-blocking-engine/…` before
 *   `ownpremises/ownpremises.php`, because `-` sorts before `/`. If an old plugin
 *   is still active, its classes already exist by the time the core loads,
 *   and loading the feature a second time would be a fatal error. So the
 *   feature is skipped for that request, and the old plugin keeps working.
 * - On the next admin request the old plugin is deactivated, and from then
 *   on the feature takes over.
 * - The old plugin must not be deleted through the Plugins screen: its own
 *   `uninstall.php` would delete the very data the feature now uses. A
 *   notice says so, its delete link is removed, and an attempt to delete it
 *   all the same is stopped before the uninstall routine runs.
 *
 * The same goes for the core and the addons under the name they had until
 * December 2026, `baukasten` and `baukasten-<addon>`, as soon as their
 * successor is active.
 */
final class Features {

	/**
	 * The built-in features: slug => namespace.
	 *
	 * The slug is the directory under `features/` and, prefixed with
	 * `baukasten-`, the slug of the plugin it used to be.
	 *
	 * @var array<string, string>
	 */
	const FEATURES = array(
		'content-visibility'      => 'ContentVisibility',
		'login-legal-pages'       => 'LoginLegalPages',
		'consent-blocking-engine' => 'ConsentBlockingEngine',
	);

	/**
	 * Plugins that were renamed: old slug => new slug.
	 *
	 * Wishlist and Artifact Editor are missing on purpose: they keep their
	 * slugs until they move to a repository of their own.
	 *
	 * @var array<string, string>
	 */
	const RENAMED = array(
		'baukasten'                => 'ownpremises',
		'baukasten-2fa'            => 'ownpremises-2fa',
		'baukasten-business-cards' => 'ownpremises-business-cards',
		'baukasten-form-privacy'   => 'ownpremises-form-privacy',
		'baukasten-multi-domain'   => 'ownpremises-multi-domain',
		'baukasten-new-tab'        => 'ownpremises-new-tab',
	);

	/**
	 * Features that are running this request.
	 *
	 * @var string[]
	 */
	private static array $loaded = array();

	/**
	 * Old plugins whose code was loaded instead of the feature.
	 *
	 * @var string[]
	 */
	private static array $superseded = array();

	/**
	 * Includes every feature whose old plugin has not already been loaded.
	 *
	 * @return void
	 */
	public static function load(): void {
		foreach ( self::FEATURES as $slug => $ns ) {
			if ( defined( 'Baukasten\\' . $ns . '\\PLUGIN_FILE' ) ) {
				self::$superseded[] = $slug;
				continue;
			}

			require_once PLUGIN_DIR . 'features/' . $slug . '/bootstrap.php';

			self::$loaded[] = $slug;
		}

		add_action( 'admin_init', array( __CLASS__, 'retire_legacy_plugins' ), 1 );
		add_action( 'admin_notices', array( __CLASS__, 'render_legacy_notice' ) );
		add_action( 'pre_uninstall_plugin', array( __CLASS__, 'refuse_uninstall' ) );
		add_filter( 'plugin_action_links', array( __CLASS__, 'remove_delete_link' ), 10, 2 );
		add_filter( 'network_admin_plugin_action_links', array( __CLASS__, 'remove_delete_link' ), 10, 2 );
	}

	/**
	 * Whether a feature is running this request.
	 *
	 * @param string $slug Feature slug.
	 * @return bool True if loaded.
	 */
	public static function is_loaded( string $slug ): bool {
		return in_array( $slug, self::$loaded, true );
	}

	/**
	 * Whether every feature is running this request.
	 *
	 * @return bool False while an old plugin stands in for one of them.
	 */
	public static function all_loaded(): bool {
		return array() === self::$superseded;
	}

	/**
	 * Runs `install()` of every loaded feature.
	 *
	 * @return void
	 */
	public static function install(): void {
		foreach ( self::FEATURES as $slug => $ns ) {
			$callback = 'Baukasten\\' . $ns . '\\install';

			if ( self::is_loaded( $slug ) && function_exists( $callback ) ) {
				$callback();
			}
		}
	}

	/**
	 * Runs `activate()` of every loaded feature that has one.
	 *
	 * @return void
	 */
	public static function activate(): void {
		foreach ( self::FEATURES as $slug => $ns ) {
			$callback = 'Baukasten\\' . $ns . '\\activate';

			if ( self::is_loaded( $slug ) && function_exists( $callback ) ) {
				$callback();
			}
		}
	}

	/**
	 * Runs `deactivate()` of every loaded feature that has one.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		foreach ( self::FEATURES as $slug => $ns ) {
			$callback = 'Baukasten\\' . $ns . '\\deactivate';

			if ( self::is_loaded( $slug ) && function_exists( $callback ) ) {
				$callback();
			}
		}
	}

	/**
	 * Plugin file of the separate plugin a feature used to be.
	 *
	 * @param string $slug Feature slug.
	 * @return string Plugin file relative to the plugins directory.
	 */
	public static function legacy_file( string $slug ): string {
		return 'baukasten-' . $slug . '/baukasten-' . $slug . '.php';
	}

	/**
	 * Old plugins still present in the plugins directory.
	 *
	 * A renamed plugin counts only once its successor is active. Until then it
	 * is doing the work, or its data is nobody else's.
	 *
	 * @return string[] Plugin files.
	 */
	public static function legacy_installed(): array {
		$found = array();

		foreach ( array_keys( self::FEATURES ) as $slug ) {
			if ( file_exists( WP_PLUGIN_DIR . '/' . self::legacy_file( $slug ) ) ) {
				$found[] = self::legacy_file( $slug );
			}
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		foreach ( self::RENAMED as $old => $new ) {
			$file = $old . '/' . $old . '.php';

			if ( file_exists( WP_PLUGIN_DIR . '/' . $file ) && is_plugin_active( $new . '/' . $new . '.php' ) ) {
				$found[] = $file;
			}
		}

		return $found;
	}

	/**
	 * Deactivates old plugins the core has replaced.
	 *
	 * Silent, so their deactivation hooks do not run: nothing they would
	 * undo should be undone, because the feature carries on with it.
	 *
	 * @return void
	 */
	public static function retire_legacy_plugins(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$active = array_filter(
			self::legacy_installed(),
			static fn ( string $file ): bool => is_plugin_active( $file )
		);

		if ( array() === $active ) {
			return;
		}

		deactivate_plugins( $active, true );
	}

	/**
	 * Tells an administrator to remove the old plugin folders by hand.
	 *
	 * Only on the Plugins screen and on the plugin's own.
	 *
	 * @return void
	 */
	public static function render_legacy_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! Admin::is_plugin_screen() && ( null === $screen || 'plugins' !== $screen->id ) ) {
			return;
		}

		$files = self::legacy_installed();

		if ( array() === $files ) {
			return;
		}

		$names = array_map( static fn ( string $file ): string => dirname( $file ), $files );

		printf(
			'<div class="notice notice-warning"><p>%s</p><p><code>%s</code></p></div>',
			esc_html__( 'These plugins have been replaced by OwnPremises - Privacy and Business Tools and its addons. Remove their folders from wp-content/plugins by FTP or SSH. They cannot be deleted on the Plugins screen: their uninstall routine would delete the settings and data their successors use.', 'ownpremises' ),
			esc_html( implode( ', ', $names ) )
		);
	}

	/**
	 * Removes the delete link of an old plugin.
	 *
	 * @param array<string, string> $links Action links.
	 * @param string                $file  Plugin file.
	 * @return array<string, string> Links, for an old plugin without "delete".
	 */
	public static function remove_delete_link( array $links, string $file ): array {
		if ( in_array( $file, self::legacy_installed(), true ) ) {
			unset( $links['delete'] );
		}

		return $links;
	}

	/**
	 * Stops the uninstall routine of an old plugin.
	 *
	 * The bulk action on the Plugins screen and `wp plugin uninstall` do not
	 * need the delete link, and nothing brings the consent log back.
	 *
	 * @param string $file Plugin file about to be uninstalled.
	 * @return void
	 */
	public static function refuse_uninstall( string $file ): void {
		if ( ! in_array( plugin_basename( $file ), self::legacy_installed(), true ) ) {
			return;
		}

		wp_die(
			esc_html__( 'This plugin has been replaced, and its uninstall routine would delete the settings and data its successor uses. Remove its folder from wp-content/plugins by FTP or SSH instead.', 'ownpremises' ),
			'',
			array(
				'response'  => 409,
				'back_link' => true,
			)
		);
	}
}

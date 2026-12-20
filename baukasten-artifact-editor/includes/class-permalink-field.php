<?php
/**
 * The base field on Settings, Permalinks.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * Puts the artifact base where the other bases already are.
 *
 * `options-permalink.php` does not save registered settings: it posts to itself
 * and hand-handles three keys. It does print `do_settings_fields( 'permalink',
 * 'optional' )`, and `load-options-permalink.php` fires before it reads
 * `$_POST`. That is the seam this class uses.
 */
final class Permalink_Field {

	/**
	 * Settings page the field is printed on.
	 */
	const PAGE = 'permalink';

	/**
	 * Section within that page.
	 */
	const SECTION = 'optional';

	/**
	 * Name of the input, and the id of the settings field.
	 */
	const FIELD = Settings::OPTION_BASE;

	/**
	 * Registers the hooks the field needs.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'load-options-permalink.php', array( __CLASS__, 'boot_screen' ) );
	}

	/**
	 * Adds the field, and saves it when the screen was submitted.
	 *
	 * @return void
	 */
	public static function boot_screen(): void {
		add_settings_field(
			self::FIELD,
			__( 'Artifact base', 'baukasten-artifact-editor' ),
			array( __CLASS__, 'render' ),
			self::PAGE,
			self::SECTION,
			array( 'label_for' => self::FIELD )
		);

		self::maybe_save();
	}

	/**
	 * Prints the input.
	 *
	 * @return void
	 */
	public static function render(): void {
		$pretty = Settings::pretty_permalinks();

		printf(
			'<input name="%1$s" id="%1$s" type="text" value="%2$s" class="regular-text code"%3$s />',
			esc_attr( self::FIELD ),
			esc_attr( Settings::base() ),
			$pretty ? '' : ' disabled="disabled"'
		);

		if ( ! $pretty ) {
			printf(
				'<p class="description">%s</p>',
				esc_html__( 'With plain permalinks an artifact has no base. Artifacts stay reachable at ?baukasten_artifact=… until a permalink structure is chosen above.', 'baukasten-artifact-editor' )
			);

			return;
		}

		printf(
			'<p class="description">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: an example artifact URL. */
					__( 'Artifacts are served from %s. Reserved segments and segments already used by a page or another post type are rejected. Addresses already handed out stop working when the base changes.', 'baukasten-artifact-editor' ),
					home_url( '/' . Settings::base() . '/word-word-word-word-word-word' )
				)
			)
		);
	}

	/**
	 * Stores a submitted base.
	 *
	 * @return void
	 */
	private static function maybe_save(): void {
		if ( ! isset( $_POST[ self::FIELD ] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'baukasten-artifact-editor' ), 403 );
		}

		// The screen's own nonce: the form belongs to core, not to this plugin.
		check_admin_referer( 'update-permalink' );

		$base = Settings::sanitize_base( sanitize_text_field( wp_unslash( (string) $_POST[ self::FIELD ] ) ) );

		if ( '' === $base ) {
			add_settings_error(
				'general',
				'baukasten_artifact_editor_base',
				__( 'That artifact base is reserved or already in use. The previous one was kept.', 'baukasten-artifact-editor' ),
				'error'
			);

			return;
		}

		if ( Settings::base() === $base ) {
			return;
		}

		update_option( Settings::OPTION_BASE, $base, true );

		self::repoint_permastruct( $base );

		// The permastruct registered on init carried the old base.
		delete_option( Post_Types::OPTION_STAMP );
	}

	/**
	 * Rewrites the registered permastruct to the new base, so core's flush writes the new rules.
	 *
	 * @param string $base The new base segment.
	 * @return void
	 */
	private static function repoint_permastruct( string $base ): void {
		global $wp_rewrite;

		if ( ! $wp_rewrite instanceof \WP_Rewrite ) {
			return;
		}

		$wp_rewrite->add_permastruct(
			Post_Types::ARTIFACT,
			$base . '/%' . Post_Types::ARTIFACT . '%',
			array(
				'with_front' => false,
				'feeds'      => false,
				'pages'      => false,
				'ep_mask'    => EP_NONE,
			)
		);
	}
}

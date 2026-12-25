<?php
/**
 * The OwnPremises tab.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Post;

/**
 * The editor pages and their passwords, how HTML is served, the size limit.
 */
final class Settings_Tab {

	/**
	 * Tab slug.
	 */
	const TAB = 'artifact-editor';

	/**
	 * Capability the tab requires.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * `admin-post` action that saves the settings.
	 */
	const ACTION_SAVE = 'baukasten_artifact_editor_save';

	/**
	 * `admin-post` action that probes the sandbox header again.
	 */
	const ACTION_PROBE = 'baukasten_artifact_editor_probe';

	/**
	 * Nonce action for the tab's forms.
	 */
	const NONCE = 'baukasten_artifact_editor_tab';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION_SAVE, array( __CLASS__, 'save' ) );
		add_action( 'admin_post_' . self::ACTION_PROBE, array( __CLASS__, 'probe' ) );

		add_filter(
			'plugin_action_links_' . plugin_basename( PLUGIN_FILE ),
			array( __CLASS__, 'plugin_action_links' )
		);

		if ( ! class_exists( '\Baukasten\Addons' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'render_missing_core_notice' ) );

			return;
		}

		add_action( 'baukasten/register_addons', array( __CLASS__, 'register_addon' ) );
	}

	/**
	 * Registers the tab with the core plugin.
	 *
	 * @return void
	 */
	public static function register_addon(): void {
		\Baukasten\Addons::register(
			array(
				'id'          => self::TAB,
				'title'       => __( 'Artifact Editor', 'baukasten-artifact-editor' ),
				'plugin_file' => PLUGIN_FILE,
				'capability'  => self::CAPABILITY,
				'position'    => 100,
				'render'      => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Adds a link to the artifacts next to Deactivate.
	 *
	 * @param mixed $links Existing action links.
	 * @return string[] Action links.
	 */
	public static function plugin_action_links( $links ): array {
		$links = array_map( 'strval', (array) $links );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( class_exists( '\Baukasten\Admin' ) ? \Baukasten\Admin::page_url( self::TAB ) : admin_url( 'edit.php?post_type=' . Post_Types::ARTIFACT ) ),
				esc_html__( 'Settings', 'baukasten-artifact-editor' )
			)
		);

		return $links;
	}

	/**
	 * Warns that the core plugin is missing.
	 *
	 * @return void
	 */
	public static function render_missing_core_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__( 'Artifact Editor works, but its settings need the OwnPremises - Privacy and Business Tools plugin. Artifacts can still be looked after under Artifacts.', 'baukasten-artifact-editor' )
		);
	}

	/**
	 * Saves the settings.
	 *
	 * @return void
	 */
	public static function save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'baukasten-artifact-editor' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$size = isset( $_POST['max_size'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['max_size'] ) ) : '';

		update_option( Settings::OPTION_MAX_SIZE, Settings::sanitize_max_size( $size ), false );

		self::go_back( 'success', __( 'Settings saved.', 'baukasten-artifact-editor' ) );
	}

	/**
	 * Asks the server again whether the sandbox header arrives.
	 *
	 * @return void
	 */
	public static function probe(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'baukasten-artifact-editor' ), 403 );
		}

		check_admin_referer( self::NONCE );

		$delivery = Renderer::delivery( true );

		self::go_back(
			'success',
			'header' === $delivery
				? __( 'The sandbox header arrives. HTML artifacts are served as they are.', 'baukasten-artifact-editor' )
				: __( 'The sandbox header does not arrive. HTML artifacts are served inside a sandboxed frame.', 'baukasten-artifact-editor' )
		);
	}

	/**
	 * Returns to the tab with a notice, and ends the request.
	 *
	 * @param string $type    Either `success` or `error`.
	 * @param string $message Notice text.
	 * @return void
	 */
	private static function go_back( string $type, string $message ): void {
		if ( class_exists( '\Baukasten\Admin' ) ) {
			\Baukasten\Admin::redirect_to_tab( self::TAB, $type, $message );
		}

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Post_Types::ARTIFACT ) );

		exit;
	}

	/**
	 * Posts and pages with the shortcode, in any status but the trash.
	 *
	 * @return WP_Post[] Posts.
	 */
	public static function editor_pages(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- an admin overview, read on demand.
		$ids = (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type NOT IN ( 'revision', %s, %s ) AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' ) ORDER BY post_title ASC",
				'%' . $wpdb->esc_like( '[' . Editor_Page::SHORTCODE ) . '%',
				Post_Types::ARTIFACT,
				Post_Types::FOLDER
			)
		);

		$pages = array();

		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );

			if ( $post instanceof WP_Post && has_shortcode( $post->post_content, Editor_Page::SHORTCODE ) ) {
				$pages[] = $post;
			}
		}

		return $pages;
	}

	/**
	 * Prints the tab.
	 *
	 * @return void
	 */
	public static function render(): void {
		$baukasten_ae_pages = array();

		foreach ( self::editor_pages() as $page ) {
			$private = class_exists( '\Baukasten\ContentVisibility\Visibility' )
				&& \Baukasten\ContentVisibility\Visibility::is_supported( $page->post_type )
				&& \Baukasten\ContentVisibility\Visibility::is_private( $page->ID );

			$baukasten_ae_pages[] = array(
				'id'       => $page->ID,
				'title'    => get_the_title( $page ),
				'url'      => get_permalink( $page ),
				'edit'     => get_edit_post_link( $page->ID, 'raw' ),
				'status'   => $page->post_status,
				'password' => '' !== $page->post_password,
				'private'  => $private,
			);
		}

		$baukasten_ae_counts   = array(
			'artifacts' => wp_count_posts( Post_Types::ARTIFACT ),
			'folders'   => wp_count_posts( Post_Types::FOLDER ),
		);
		$baukasten_ae_size     = Settings::max_size_kb();
		$baukasten_ae_delivery = Renderer::delivery();
		$baukasten_ae_base     = Settings::base();

		require PLUGIN_DIR . 'admin/views/settings-tab.php';
	}
}

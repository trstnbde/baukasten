<?php
/**
 * The two post types.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * Artifacts and the folders they are sorted into.
 *
 * An artifact is a post: the file name is its title, the raw HTML or
 * Markdown its content, the folder its parent. A folder is a post of a
 * second, hierarchical type, so folders nest through `post_parent` too, and
 * both share WordPress's trash and, for artifacts, its revisions.
 *
 * The artifact type is not `public`, but it is `publicly_queryable` with a
 * rewrite of its own: only `WP_Post_Type::add_rewrite_rules()` fills the
 * extra permastruct `get_permalink()` reads, so a hand-written rule would
 * serve the address and have `redirect_canonical()` bounce it back to an ugly
 * one. Not public keeps it out of `?p=` lookups across types, nav menus and
 * the search; `exclude_from_search` keeps it out of `post_type=any`.
 */
final class Post_Types {

	/**
	 * Artifact post type. Twenty characters at most.
	 */
	const ARTIFACT = 'baukasten_artifact';

	/**
	 * Folder post type. Exactly twenty characters, the maximum.
	 */
	const FOLDER = 'baukasten_art_folder';

	/**
	 * Option recording which base and version the stored rewrite rules were built for.
	 */
	const OPTION_STAMP = 'baukasten_artifact_editor_rewrite_stamp';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( __CLASS__, 'register_post_types' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );

		add_filter( 'baukasten/content_visibility/post_types', array( __CLASS__, 'opt_out_of_content_visibility' ) );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'hide_from_sitemap' ) );
		add_filter( 'wp_untrash_post_status', array( __CLASS__, 'untrash_status' ), 10, 3 );
		add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'revisions_to_keep' ), 10, 2 );
	}

	/**
	 * Registers both post types.
	 *
	 * Called from `init` and again, directly, on activation.
	 *
	 * @return void
	 */
	public static function register_post_types(): void {
		register_post_type(
			self::ARTIFACT,
			array(
				'labels'              => self::artifact_labels(),
				'public'              => false,
				'publicly_queryable'  => true,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'menu_icon'           => 'dashicons-media-code',
				'menu_position'       => 26,
				'query_var'           => self::ARTIFACT,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				// Artifacts are made in the editor, which assigns a folder, a
				// type and a size check; the admin only looks after them.
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'supports'            => array( 'title', 'revisions' ),
				'rewrite'             => array(
					'slug'       => Settings::base(),
					'with_front' => false,
					'feeds'      => false,
					'pages'      => false,
					'ep_mask'    => EP_NONE,
				),
			)
		);

		register_post_type(
			self::FOLDER,
			array(
				'labels'              => array(
					'name'          => __( 'Artifact folders', 'baukasten-artifact-editor' ),
					'singular_name' => __( 'Artifact folder', 'baukasten-artifact-editor' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'hierarchical'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
			)
		);
	}

	/**
	 * The value the rewrite stamp should hold.
	 *
	 * @return string Base and version.
	 */
	public static function stamp(): string {
		return Settings::base() . '|' . VERSION;
	}

	/**
	 * Flushes the rewrite rules once, after the base or the plugin version changed.
	 *
	 * Soft, because this can run on a front end request, where a hard flush
	 * would rewrite .htaccess.
	 *
	 * @return void
	 */
	public static function maybe_flush(): void {
		if ( (string) get_option( self::OPTION_STAMP, '' ) === self::stamp() ) {
			return;
		}

		flush_rewrite_rules( false );

		update_option( self::OPTION_STAMP, self::stamp(), true );
	}

	/**
	 * Takes both types out of Content Visibility's reach.
	 *
	 * An artifact is a link to hand to someone who is not logged in; the
	 * editor page that makes them is guarded by its password.
	 *
	 * @param mixed $post_types Post types Content Visibility manages.
	 * @return string[] The list without ours.
	 */
	public static function opt_out_of_content_visibility( $post_types ): array {
		$post_types = array_map( 'strval', (array) $post_types );

		return array_values( array_diff( $post_types, array( self::ARTIFACT, self::FOLDER ) ) );
	}

	/**
	 * Keeps artifacts out of the sitemap.
	 *
	 * The type is not public, so core leaves it out already; this holds even
	 * if a filter makes it public.
	 *
	 * @param mixed $post_types Post types in the sitemap, keyed by name.
	 * @return array<string, mixed> The list without ours.
	 */
	public static function hide_from_sitemap( $post_types ): array {
		$post_types = (array) $post_types;

		unset( $post_types[ self::ARTIFACT ], $post_types[ self::FOLDER ] );

		return $post_types;
	}

	/**
	 * Restores an artifact or folder from the trash as it was, not as a draft.
	 *
	 * Since 5.6 core untrashes everything as a draft. A draft artifact would
	 * 404 at an address someone may already have been given.
	 *
	 * @param mixed $new_status      Status core picked.
	 * @param mixed $post_id         Post ID.
	 * @param mixed $previous_status Status before trashing.
	 * @return string Status to restore.
	 */
	public static function untrash_status( $new_status, $post_id, $previous_status ): string {
		$type = get_post_type( (int) $post_id );

		if ( self::ARTIFACT !== $type && self::FOLDER !== $type ) {
			return (string) $new_status;
		}

		return '' !== (string) $previous_status ? (string) $previous_status : 'publish';
	}

	/**
	 * Caps the revisions of an artifact.
	 *
	 * @param mixed $num  Revisions to keep.
	 * @param mixed $post The post.
	 * @return int Revisions to keep.
	 */
	public static function revisions_to_keep( $num, $post ): int {
		if ( $post instanceof \WP_Post && self::ARTIFACT === $post->post_type ) {
			return Settings::revisions();
		}

		return (int) $num;
	}

	/**
	 * Labels of the artifact type.
	 *
	 * @return array<string, string> Labels.
	 */
	private static function artifact_labels(): array {
		return array(
			'name'               => __( 'Artifacts', 'baukasten-artifact-editor' ),
			'singular_name'      => __( 'Artifact', 'baukasten-artifact-editor' ),
			'menu_name'          => __( 'Artifacts', 'baukasten-artifact-editor' ),
			'all_items'          => __( 'All artifacts', 'baukasten-artifact-editor' ),
			'edit_item'          => __( 'Edit artifact', 'baukasten-artifact-editor' ),
			'view_item'          => __( 'View artifact', 'baukasten-artifact-editor' ),
			'search_items'       => __( 'Search artifacts', 'baukasten-artifact-editor' ),
			'not_found'          => __( 'No artifacts found.', 'baukasten-artifact-editor' ),
			'not_found_in_trash' => __( 'No artifacts found in the trash.', 'baukasten-artifact-editor' ),
			'item_updated'       => __( 'Artifact updated.', 'baukasten-artifact-editor' ),
		);
	}
}

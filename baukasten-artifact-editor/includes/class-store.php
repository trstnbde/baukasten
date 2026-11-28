<?php
/**
 * Reading and writing artifacts and folders.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_Post;

/**
 * Every change the editor makes goes through here.
 *
 * The content is stored byte for byte. WordPress runs post content through
 * `content_save_pre` on the way in — kses for anyone without
 * `unfiltered_html`, which a visitor on the editor page never has, plus
 * `convert_invalid_entities` and, where enabled, `balanceTags` for everyone.
 * Each of them rewrites an HTML document it was never meant to see, so
 * `write()` takes the filters of that hook and of `title_save_pre` off for
 * the duration of one insert or update — revisions, which are saved from
 * inside it, included — and puts them back afterwards.
 *
 * A folder taken to the trash takes everything inside along. Each item that
 * went with it remembers whose trashing it followed, in `TRASHED_WITH`, so
 * restoring the folder brings exactly those back, and nothing that had been
 * deleted on its own before.
 */
final class Store {

	/**
	 * Meta key naming the item whose trashing this one followed.
	 */
	const TRASHED_WITH = '_baukasten_ae_trashed_with';

	/**
	 * The whole tree: folders and artifacts, trashed ones included.
	 *
	 * Read with one query of its own rather than `get_posts()`, which would
	 * load the content of every artifact — up to the size limit each — only
	 * to list their names.
	 *
	 * @return array{folders: array<int, array<string, mixed>>, artifacts: array<int, array<string, mixed>>}
	 */
	public static function tree(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a listing that must reflect the last write, and without the content column.
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_type, p.post_title, p.post_parent, p.post_status, p.post_name, p.post_modified_gmt, LENGTH( p.post_content ) AS size, m.meta_value AS trashed_with
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} m ON ( m.post_id = p.ID AND m.meta_key = %s )
				WHERE p.post_type IN ( %s, %s ) AND p.post_status IN ( 'publish', 'trash' )
				ORDER BY p.post_title ASC",
				self::TRASHED_WITH,
				Post_Types::FOLDER,
				Post_Types::ARTIFACT
			),
			ARRAY_A
		);

		$folders   = array();
		$artifacts = array();

		foreach ( $rows as $row ) {
			$row  = (array) $row;
			$item = array(
				'id'          => (int) $row['ID'],
				'name'        => (string) $row['post_title'],
				'parent'      => (int) $row['post_parent'],
				'trashed'     => 'trash' === $row['post_status'],
				'trashedWith' => (int) $row['trashed_with'],
			);

			if ( Post_Types::FOLDER === $row['post_type'] ) {
				$folders[] = $item;
				continue;
			}

			$item['type']     = Names::type( $item['name'] );
			$item['url']      = $item['trashed'] ? '' : self::url( (string) $row['post_name'] );
			$item['size']     = (int) $row['size'];
			$item['modified'] = (string) $row['post_modified_gmt'];
			$artifacts[]      = $item;
		}

		// An artifact or folder whose parent no longer exists at all —
		// deleted for good from the admin — is shown at the top level.
		$known = array_column( $folders, 'id' );

		foreach ( array( &$folders, &$artifacts ) as &$list ) {
			foreach ( $list as &$item ) {
				if ( 0 !== $item['parent'] && ! in_array( $item['parent'], $known, true ) ) {
					$item['parent'] = 0;
				}
			}
			unset( $item );
		}
		unset( $list );

		return array(
			'folders'   => $folders,
			'artifacts' => $artifacts,
		);
	}

	/**
	 * The address of an artifact with this slug.
	 *
	 * @param string $slug Post name.
	 * @return string Absolute URL.
	 */
	public static function url( string $slug ): string {
		if ( '' === $slug ) {
			return '';
		}

		if ( ! get_option( 'permalink_structure' ) ) {
			return add_query_arg( Post_Types::ARTIFACT, $slug, home_url( '/' ) );
		}

		return home_url( user_trailingslashit( Settings::base() . '/' . $slug ) );
	}

	/**
	 * One artifact with its content.
	 *
	 * @param int $id Post ID.
	 * @return array<string, mixed>|WP_Error The artifact.
	 */
	public static function artifact( int $id ) {
		$post = self::post( $id, Post_Types::ARTIFACT );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		return self::describe( $post, true );
	}

	/**
	 * Creates an artifact.
	 *
	 * @param mixed $name    File name with extension.
	 * @param mixed $parent_id  Folder ID, 0 for the top level.
	 * @param mixed $content Raw content.
	 * @return array<string, mixed>|WP_Error The new artifact.
	 */
	public static function create_artifact( $name, $parent_id, $content ) {
		$name      = self::artifact_name( $name );
		$parent_id = (int) $parent_id;
		$content   = is_string( $content ) ? $content : '';

		foreach ( array( $name, self::check_parent( $parent_id ), self::check_size( $content ) ) as $check ) {
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		$unique = self::check_unique( (string) $name, $parent_id, 0 );

		if ( is_wp_error( $unique ) ) {
			return $unique;
		}

		$id = self::write(
			array(
				'post_type'    => Post_Types::ARTIFACT,
				'post_status'  => 'publish',
				'post_title'   => $name,
				'post_parent'  => $parent_id,
				'post_content' => $content,
			)
		);

		return is_wp_error( $id ) ? $id : self::artifact( $id );
	}

	/**
	 * Changes an artifact: its name, its folder, its content, or any of them.
	 *
	 * @param int                  $id       Post ID.
	 * @param array<string, mixed> $changes  Keys `name`, `parent`, `content`.
	 * @param string               $expected `modified` the editor loaded, or empty to skip the check.
	 * @return array<string, mixed>|WP_Error The artifact as stored now.
	 */
	public static function update_artifact( int $id, array $changes, string $expected = '' ) {
		$post = self::post( $id, Post_Types::ARTIFACT );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		if ( '' !== $expected && $expected !== $post->post_modified_gmt ) {
			return new WP_Error(
				'baukasten_ae_conflict',
				__( 'Someone else saved this artifact in the meantime.', 'baukasten-artifact-editor' ),
				array(
					'status'   => 409,
					'modified' => $post->post_modified_gmt,
				)
			);
		}

		$postarr   = array( 'ID' => $id );
		$name      = $post->post_title;
		$parent_id = (int) $post->post_parent;

		if ( array_key_exists( 'name', $changes ) ) {
			$name = self::artifact_name( $changes['name'] );

			if ( is_wp_error( $name ) ) {
				return $name;
			}

			$postarr['post_title'] = $name;
		}

		if ( array_key_exists( 'parent', $changes ) ) {
			$parent_id = (int) $changes['parent'];
			$check     = self::check_parent( $parent_id );

			if ( is_wp_error( $check ) ) {
				return $check;
			}

			$postarr['post_parent'] = $parent_id;
		}

		if ( array_key_exists( 'content', $changes ) ) {
			$content = is_string( $changes['content'] ) ? $changes['content'] : '';
			$check   = self::check_size( $content );

			if ( is_wp_error( $check ) ) {
				return $check;
			}

			$postarr['post_content'] = $content;
		}

		$unique = self::check_unique( (string) $name, $parent_id, $id );

		if ( is_wp_error( $unique ) ) {
			return $unique;
		}

		$result = self::write( $postarr );

		return is_wp_error( $result ) ? $result : self::artifact( $id );
	}

	/**
	 * Creates a folder.
	 *
	 * @param mixed $name   Folder name.
	 * @param mixed $parent_id Parent folder ID, 0 for the top level.
	 * @return array<string, mixed>|WP_Error The new folder.
	 */
	public static function create_folder( $name, $parent_id ) {
		$name      = self::folder_name( $name );
		$parent_id = (int) $parent_id;

		foreach ( array( $name, self::check_parent( $parent_id ) ) as $check ) {
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		$unique = self::check_unique( (string) $name, $parent_id, 0 );

		if ( is_wp_error( $unique ) ) {
			return $unique;
		}

		$id = self::write(
			array(
				'post_type'   => Post_Types::FOLDER,
				'post_status' => 'publish',
				'post_title'  => $name,
				'post_parent' => $parent_id,
			)
		);

		return is_wp_error( $id ) ? $id : self::describe( (object) get_post( $id ), false );
	}

	/**
	 * Renames or moves a folder.
	 *
	 * @param int                  $id      Post ID.
	 * @param array<string, mixed> $changes Keys `name`, `parent`.
	 * @return array<string, mixed>|WP_Error The folder as stored now.
	 */
	public static function update_folder( int $id, array $changes ) {
		$post = self::post( $id, Post_Types::FOLDER );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$postarr   = array( 'ID' => $id );
		$name      = $post->post_title;
		$parent_id = (int) $post->post_parent;

		if ( array_key_exists( 'name', $changes ) ) {
			$name = self::folder_name( $changes['name'] );

			if ( is_wp_error( $name ) ) {
				return $name;
			}

			$postarr['post_title'] = $name;
		}

		if ( array_key_exists( 'parent', $changes ) ) {
			$parent_id = (int) $changes['parent'];
			$check     = self::check_parent( $parent_id );

			if ( is_wp_error( $check ) ) {
				return $check;
			}

			if ( $parent_id === $id || in_array( $parent_id, self::descendant_folders( $id ), true ) ) {
				return new WP_Error(
					'baukasten_ae_into_itself',
					__( 'A folder cannot be moved into itself.', 'baukasten-artifact-editor' ),
					array( 'status' => 400 )
				);
			}

			$postarr['post_parent'] = $parent_id;
		}

		$unique = self::check_unique( (string) $name, $parent_id, $id );

		if ( is_wp_error( $unique ) ) {
			return $unique;
		}

		$result = self::write( $postarr );

		return is_wp_error( $result ) ? $result : self::describe( (object) get_post( $id ), false );
	}

	/**
	 * Takes an artifact or a folder, with everything in it, to the trash.
	 *
	 * @param int $id Post ID.
	 * @return true|WP_Error True when trashed.
	 */
	public static function trash( int $id ) {
		$post = self::post( $id );

		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$followers = Post_Types::FOLDER === $post->post_type ? self::descendants( $id ) : array();

		foreach ( $followers as $follower ) {
			update_post_meta( $follower, self::TRASHED_WITH, $id );
			self::unfiltered( static fn () => wp_trash_post( $follower ) );
		}

		delete_post_meta( $id, self::TRASHED_WITH );

		if ( ! self::unfiltered( static fn () => wp_trash_post( $id ) ) ) {
			return self::failed();
		}

		return true;
	}

	/**
	 * Brings an item back from the trash, with whatever went there with it.
	 *
	 * Back into its folder when that folder is still there, to the top level
	 * when it is not.
	 *
	 * @param int $id Post ID.
	 * @return true|WP_Error True when restored.
	 */
	public static function restore( int $id ) {
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post || ! self::ours( $post ) || 'trash' !== $post->post_status ) {
			return self::not_found();
		}

		$parent_id = (int) $post->post_parent;

		if ( 0 !== $parent_id && 'publish' !== get_post_status( $parent_id ) ) {
			$parent_id = 0;
		}

		$name = self::free_name( $post->post_title, $parent_id, $id );

		if ( ! self::unfiltered( static fn () => wp_untrash_post( $id ) ) ) {
			return self::failed();
		}

		if ( $parent_id !== (int) $post->post_parent || $name !== $post->post_title ) {
			self::write(
				array(
					'ID'          => $id,
					'post_parent' => $parent_id,
					'post_title'  => $name,
				)
			);
		}

		foreach ( self::followers( $id ) as $follower ) {
			delete_post_meta( $follower, self::TRASHED_WITH );
			self::unfiltered( static fn () => wp_untrash_post( $follower ) );
		}

		return true;
	}

	/**
	 * Writes a post with the content filters off.
	 *
	 * @param array<string, mixed> $postarr Arguments for `wp_insert_post()` or, with an ID, `wp_update_post()`.
	 * @return int|WP_Error Post ID.
	 */
	private static function write( array $postarr ) {
		$postarr = wp_slash( $postarr );
		$result  = self::unfiltered(
			static fn () => isset( $postarr['ID'] ) ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true )
		);

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'baukasten_ae_write_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		return 0 < (int) $result ? (int) $result : self::failed();
	}

	/**
	 * Runs a write with the filters of `content_save_pre` and `title_save_pre` off.
	 *
	 * Trashing and restoring need it as much as saving: both go through
	 * `wp_update_post()`, which sends the stored content through the same
	 * filters again.
	 *
	 * @param callable $write The write.
	 * @return mixed What it returned.
	 */
	private static function unfiltered( callable $write ) {
		global $wp_filter;

		$saved = array();

		foreach ( array( 'content_save_pre', 'title_save_pre', 'content_filtered_save_pre' ) as $hook ) {
			if ( isset( $wp_filter[ $hook ] ) ) {
				$saved[ $hook ] = $wp_filter[ $hook ];
				unset( $wp_filter[ $hook ] );
			}
		}

		try {
			return $write();
		} finally {
			foreach ( $saved as $hook => $callbacks ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- putting back exactly what was taken off above.
				$wp_filter[ $hook ] = $callbacks;
			}
		}
	}

	/**
	 * A published or trashed item of ours.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type One post type to require, or empty for either.
	 * @return WP_Post|WP_Error The post.
	 */
	private static function post( int $id, string $type = '' ) {
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post || ! self::ours( $post ) || 'publish' !== $post->post_status ) {
			return self::not_found();
		}

		if ( '' !== $type && $type !== $post->post_type ) {
			return self::not_found();
		}

		return $post;
	}

	/**
	 * Whether a post is an artifact or a folder.
	 *
	 * @param WP_Post $post The post.
	 * @return bool True for ours.
	 */
	private static function ours( WP_Post $post ): bool {
		return in_array( $post->post_type, array( Post_Types::ARTIFACT, Post_Types::FOLDER ), true );
	}

	/**
	 * What the editor is told about an item.
	 *
	 * @param object $post         The post.
	 * @param bool   $with_content Whether to include the content.
	 * @return array<string, mixed> Description.
	 */
	private static function describe( object $post, bool $with_content ): array {
		$item = array(
			'id'      => (int) $post->ID,
			'name'    => (string) $post->post_title,
			'parent'  => (int) $post->post_parent,
			'trashed' => 'trash' === $post->post_status,
		);

		if ( Post_Types::ARTIFACT !== $post->post_type ) {
			return $item;
		}

		$item['type']     = Names::type( $item['name'] );
		$item['url']      = $item['trashed'] ? '' : self::url( (string) $post->post_name );
		$item['size']     = strlen( (string) $post->post_content );
		$item['modified'] = (string) $post->post_modified_gmt;

		if ( $with_content ) {
			$item['content'] = (string) $post->post_content;
		}

		return $item;
	}

	/**
	 * A clean artifact name, or why there is none.
	 *
	 * @param mixed $name Raw name.
	 * @return string|WP_Error Name.
	 */
	private static function artifact_name( $name ) {
		$name = Names::clean( $name );

		if ( '' === $name ) {
			return self::invalid( __( 'Please enter a file name.', 'baukasten-artifact-editor' ) );
		}

		if ( '' === Names::type( $name ) ) {
			return self::invalid( __( 'A file name has to end in .html or .md.', 'baukasten-artifact-editor' ) );
		}

		return $name;
	}

	/**
	 * A clean folder name, or why there is none.
	 *
	 * @param mixed $name Raw name.
	 * @return string|WP_Error Name.
	 */
	private static function folder_name( $name ) {
		$name = Names::clean( $name );

		return '' === $name ? self::invalid( __( 'Please enter a folder name.', 'baukasten-artifact-editor' ) ) : $name;
	}

	/**
	 * Whether an ID can be a parent: 0 or a folder that is not in the trash.
	 *
	 * @param int $parent_id Folder ID.
	 * @return true|WP_Error True when it can.
	 */
	private static function check_parent( int $parent_id ) {
		if ( 0 === $parent_id ) {
			return true;
		}

		$folder = get_post( $parent_id );

		if ( ! $folder instanceof WP_Post || Post_Types::FOLDER !== $folder->post_type || 'publish' !== $folder->post_status ) {
			return self::invalid( __( 'This folder does not exist (any more).', 'baukasten-artifact-editor' ) );
		}

		return true;
	}

	/**
	 * Whether content is within the size limit.
	 *
	 * @param string $content Raw content.
	 * @return true|WP_Error True when it is.
	 */
	private static function check_size( string $content ) {
		if ( strlen( $content ) <= Settings::max_size_bytes() ) {
			return true;
		}

		return new WP_Error(
			'baukasten_ae_too_large',
			sprintf(
				/* translators: %s: size limit, such as "2 MB". */
				__( 'The artifact is larger than the limit of %s.', 'baukasten-artifact-editor' ),
				size_format( Settings::max_size_bytes() )
			),
			array( 'status' => 413 )
		);
	}

	/**
	 * Whether a name is free among the items of a folder.
	 *
	 * @param string $name   Name.
	 * @param int    $parent_id Folder ID.
	 * @param int    $skip_id   ID of the item being renamed, 0 for a new one.
	 * @return true|WP_Error True when it is.
	 */
	private static function check_unique( string $name, int $parent_id, int $skip_id ) {
		if ( ! self::name_taken( $name, $parent_id, $skip_id ) ) {
			return true;
		}

		return new WP_Error(
			'baukasten_ae_name_taken',
			sprintf(
				/* translators: %s: file or folder name. */
				__( 'There is already something called "%s" in this folder.', 'baukasten-artifact-editor' ),
				$name
			),
			array( 'status' => 409 )
		);
	}

	/**
	 * Whether a published sibling already has this name, ignoring case.
	 *
	 * @param string $name   Name.
	 * @param int    $parent_id Folder ID.
	 * @param int    $skip_id   ID to leave out.
	 * @return bool True when taken.
	 */
	private static function name_taken( string $name, int $parent_id, int $skip_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- must see the write just made.
		$titles = (array) $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_title FROM {$wpdb->posts} WHERE post_type IN ( %s, %s ) AND post_status = 'publish' AND post_parent = %d AND ID <> %d",
				Post_Types::FOLDER,
				Post_Types::ARTIFACT,
				$parent_id,
				$skip_id
			)
		);

		$wanted = mb_strtolower( $name );

		foreach ( $titles as $title ) {
			if ( mb_strtolower( (string) $title ) === $wanted ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The name an item comes back from the trash with.
	 *
	 * Its own if that is free, otherwise "name (2).md", "name (3).md" ….
	 *
	 * @param string $name   Name it had.
	 * @param int    $parent_id Folder it goes back to.
	 * @param int    $skip_id   Its ID.
	 * @return string Free name.
	 */
	private static function free_name( string $name, int $parent_id, int $skip_id ): string {
		if ( ! self::name_taken( $name, $parent_id, $skip_id ) ) {
			return $name;
		}

		$type      = Names::type( $name );
		$base      = '' === $type ? $name : Names::base( $name );
		$extension = '' === $type ? '' : substr( $name, strlen( $base ) );

		for ( $number = 2; $number < 1000; $number++ ) {
			$candidate = $base . ' (' . $number . ')' . $extension;

			if ( ! self::name_taken( $candidate, $parent_id, $skip_id ) ) {
				return $candidate;
			}
		}

		return $base . ' (' . wp_generate_password( 6, false, false ) . ')' . $extension;
	}

	/**
	 * Published folders and artifacts inside a folder, at any depth.
	 *
	 * @param int $folder Folder ID.
	 * @return int[] IDs, deepest last.
	 */
	private static function descendants( int $folder ): array {
		$found = array();
		$queue = array( $folder );

		while ( array() !== $queue ) {
			$children = get_posts(
				array(
					'post_type'              => array( Post_Types::FOLDER, Post_Types::ARTIFACT ),
					'post_status'            => 'publish',
					'post_parent__in'        => $queue,
					'numberposts'            => -1,
					'fields'                 => 'ids',
					'suppress_filters'       => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);

			$children = array_map( 'intval', $children );
			$children = array_values( array_diff( $children, $found ) );
			$found    = array_merge( $found, $children );
			$queue    = array_values(
				array_filter(
					$children,
					static fn ( int $id ): bool => Post_Types::FOLDER === get_post_type( $id )
				)
			);
		}

		return $found;
	}

	/**
	 * Published folders inside a folder, at any depth.
	 *
	 * @param int $folder Folder ID.
	 * @return int[] IDs.
	 */
	private static function descendant_folders( int $folder ): array {
		return array_values(
			array_filter(
				self::descendants( $folder ),
				static fn ( int $id ): bool => Post_Types::FOLDER === get_post_type( $id )
			)
		);
	}

	/**
	 * Items that went to the trash with this one.
	 *
	 * @param int $id Post ID.
	 * @return int[] IDs.
	 */
	private static function followers( int $id ): array {
		$ids = get_posts(
			array(
				'post_type'              => array( Post_Types::FOLDER, Post_Types::ARTIFACT ),
				'post_status'            => 'trash',
				'numberposts'            => -1,
				'fields'                 => 'ids',
				'suppress_filters'       => true,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only ever over the trash of two small post types.
				'meta_query'             => array(
					array(
						'key'   => self::TRASHED_WITH,
						'value' => (string) $id,
					),
				),
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * A 400 with a message.
	 *
	 * @param string $message Message.
	 * @return WP_Error Error.
	 */
	private static function invalid( string $message ): WP_Error {
		return new WP_Error( 'baukasten_ae_invalid', $message, array( 'status' => 400 ) );
	}

	/**
	 * A 404.
	 *
	 * @return WP_Error Error.
	 */
	private static function not_found(): WP_Error {
		return new WP_Error(
			'baukasten_ae_not_found',
			__( 'This item does not exist (any more). Reload the tree.', 'baukasten-artifact-editor' ),
			array( 'status' => 404 )
		);
	}

	/**
	 * A 500.
	 *
	 * @return WP_Error Error.
	 */
	private static function failed(): WP_Error {
		return new WP_Error(
			'baukasten_ae_write_failed',
			__( 'The change could not be saved. Please try again.', 'baukasten-artifact-editor' ),
			array( 'status' => 500 )
		);
	}
}

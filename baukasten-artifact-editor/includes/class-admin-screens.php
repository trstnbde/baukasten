<?php
/**
 * The artifact list and edit screen in wp-admin.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Post;

/**
 * Lets the admin look after artifacts: address, type, folder, revisions.
 *
 * Artifacts are written in the editor. The admin keeps what WordPress gives
 * every post — the trash, deleting for good, and restoring an earlier
 * revision — plus the columns that tell artifacts apart.
 */
final class Admin_Screens {

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		$type = Post_Types::ARTIFACT;

		add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'add_meta_box' ) );
	}

	/**
	 * The columns of the list.
	 *
	 * @param mixed $columns Columns.
	 * @return array<string, string> Columns.
	 */
	public static function columns( $columns ): array {
		$columns = (array) $columns;
		$date    = $columns['date'] ?? __( 'Date', 'baukasten-artifact-editor' );

		unset( $columns['date'] );

		$columns['title']               = __( 'File name', 'baukasten-artifact-editor' );
		$columns['baukasten_ae_folder'] = __( 'Folder', 'baukasten-artifact-editor' );
		$columns['baukasten_ae_type']   = __( 'Type', 'baukasten-artifact-editor' );
		$columns['baukasten_ae_size']   = __( 'Size', 'baukasten-artifact-editor' );
		$columns['baukasten_ae_url']    = __( 'Address', 'baukasten-artifact-editor' );
		$columns['date']                = (string) $date;

		return $columns;
	}

	/**
	 * Prints one cell.
	 *
	 * @param mixed $column  Column key.
	 * @param mixed $post_id Post ID.
	 * @return void
	 */
	public static function column( $column, $post_id ): void {
		$post = get_post( (int) $post_id );

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		switch ( $column ) {
			case 'baukasten_ae_folder':
				echo esc_html( self::folder_path( (int) $post->post_parent ) );
				break;

			case 'baukasten_ae_type':
				echo esc_html( 'markdown' === Names::type( $post->post_title ) ? 'Markdown' : 'HTML' );
				break;

			case 'baukasten_ae_size':
				echo esc_html( size_format( strlen( $post->post_content ), 1 ) );
				break;

			case 'baukasten_ae_url':
				if ( 'publish' === $post->post_status ) {
					printf(
						'<a href="%1$s" target="_blank" rel="noopener"><code>/%2$s/%3$s/</code></a>',
						esc_url( Store::url( $post->post_name ) ),
						esc_html( Settings::base() ),
						esc_html( $post->post_name )
					);
				} else {
					echo '&mdash;';
				}
				break;
		}
	}

	/**
	 * Row actions: View opens the artifact itself.
	 *
	 * @param mixed $actions Actions.
	 * @param mixed $post    The post.
	 * @return array<string, string> Actions.
	 */
	public static function row_actions( $actions, $post ): array {
		$actions = (array) $actions;

		if ( ! $post instanceof WP_Post || Post_Types::ARTIFACT !== $post->post_type ) {
			return $actions;
		}

		// Quick Edit offers a slug and a status, and both must stay as the editor set them.
		unset( $actions['inline hide-if-no-js'] );

		if ( 'publish' === $post->post_status ) {
			$actions['view'] = sprintf(
				'<a href="%s" target="_blank" rel="noopener">%s</a>',
				esc_url( Store::url( $post->post_name ) ),
				esc_html__( 'View', 'baukasten-artifact-editor' )
			);
		}

		return $actions;
	}

	/**
	 * Adds the details box to the edit screen.
	 *
	 * @return void
	 */
	public static function add_meta_box(): void {
		add_meta_box(
			'baukasten-ae-details',
			__( 'Artifact', 'baukasten-artifact-editor' ),
			array( __CLASS__, 'render_meta_box' ),
			Post_Types::ARTIFACT,
			'normal',
			'high'
		);
	}

	/**
	 * Prints the details box.
	 *
	 * @param mixed $post The artifact.
	 * @return void
	 */
	public static function render_meta_box( $post ): void {
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$editors = Settings_Tab::editor_pages();

		echo '<table class="form-table" role="presentation"><tbody>';

		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
			esc_html__( 'Address', 'baukasten-artifact-editor' ),
			'publish' === $post->post_status
				? sprintf( '<a href="%1$s" target="_blank" rel="noopener"><code>%2$s</code></a>', esc_url( Store::url( $post->post_name ) ), esc_html( Store::url( $post->post_name ) ) )
				: '&mdash;'
		);

		printf(
			'<tr><th scope="row">%1$s</th><td>%2$s · %3$s · %4$s</td></tr>',
			esc_html__( 'File', 'baukasten-artifact-editor' ),
			esc_html( 'markdown' === Names::type( $post->post_title ) ? 'Markdown' : 'HTML' ),
			esc_html( size_format( strlen( $post->post_content ), 1 ) ),
			esc_html( self::folder_path( (int) $post->post_parent ) )
		);

		if ( array() !== $editors ) {
			$links = array();

			foreach ( $editors as $editor ) {
				$links[] = sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url( get_permalink( $editor ) . '#artifact-' . $post->ID ),
					esc_html( get_the_title( $editor ) )
				);
			}

			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html__( 'Edit in', 'baukasten-artifact-editor' ),
				wp_kses( implode( ', ', $links ), array( 'a' => array( 'href' => true ) ) )
			);
		}

		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'The content is edited in the artifact editor. Earlier versions can be restored below, under Revisions.', 'baukasten-artifact-editor' ) . '</p>';
	}

	/**
	 * The path of a folder, for display.
	 *
	 * @param int $folder Folder ID.
	 * @return string Path, or "Top level".
	 */
	public static function folder_path( int $folder ): string {
		$parts = array();
		$seen  = array();

		while ( 0 < $folder && ! in_array( $folder, $seen, true ) ) {
			$seen[] = $folder;
			$post   = get_post( $folder );

			if ( ! $post instanceof WP_Post || Post_Types::FOLDER !== $post->post_type ) {
				break;
			}

			array_unshift( $parts, $post->post_title );
			$folder = (int) $post->post_parent;
		}

		return array() === $parts ? __( 'Top level', 'baukasten-artifact-editor' ) : implode( ' / ', $parts );
	}
}

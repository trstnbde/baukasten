<?php
/**
 * The page the editor runs on.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use WP_Post;

/**
 * The shortcode, and the full-screen page it turns its page into.
 *
 * `[baukasten_artifact_editor]` marks a page as an editor page. Once its
 * password has been entered, the page is taken over and served without the
 * theme — the tree on the left, the editor on the right, the whole window.
 * Before that, the theme renders the page as usual, which for a protected
 * page means WordPress's own password form.
 *
 * The page prints no `wp_head()`: that would bring in the theme, block CSS,
 * the admin bar and whatever else hooks there. CodeMirror is taken straight
 * from wp-includes instead. There is deliberately no Content Security Policy
 * either: a preview is an `<iframe srcdoc>`, which inherits the policy of the
 * page around it, and an HTML artifact may load from anywhere.
 */
final class Editor_Page {

	/**
	 * The shortcode tag.
	 */
	const SHORTCODE = 'baukasten_artifact_editor';

	/**
	 * What the template prints, built once per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $view = null;

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		add_action( 'wp', array( __CLASS__, 'detach' ) );
		add_action( 'template_redirect', array( __CLASS__, 'take_over' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'use_template' ), 99 );
	}

	/**
	 * The editor page of this request, if it is one.
	 *
	 * @return WP_Post|null The page.
	 */
	public static function current_page(): ?WP_Post {
		if ( ! is_singular() || is_embed() || is_feed() ) {
			return null;
		}

		$post = get_queried_object();

		return $post instanceof WP_Post && Access::is_editor_page( $post ) ? $post : null;
	}

	/**
	 * Whether this request shows the editor itself, not the password form.
	 *
	 * @return bool True when unlocked.
	 */
	public static function is_open(): bool {
		$page = self::current_page();

		return null !== $page && '' === Access::refusal( $page );
	}

	/**
	 * Switches off what would otherwise attach itself to the editor.
	 *
	 * @return void
	 */
	public static function detach(): void {
		if ( ! self::is_open() ) {
			return;
		}

		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'statify__skip_tracking', '__return_true' );
	}

	/**
	 * Builds the view and sends the headers.
	 *
	 * @return void
	 */
	public static function take_over(): void {
		$page = self::current_page();

		if ( null === $page ) {
			return;
		}

		if ( ! headers_sent() ) {
			// Locked or open, an editor page is nothing for a search engine
			// or a shared cache.
			header( 'X-Robots-Tag: noindex, nofollow' );
			nocache_headers();
		}

		if ( '' !== Access::refusal( $page ) ) {
			return;
		}

		self::$view = self::build_view( $page );
	}

	/**
	 * Swaps in the editor's template.
	 *
	 * @param mixed $template Template WordPress would have loaded.
	 * @return string Template to load.
	 */
	public static function use_template( $template ): string {
		if ( null === self::$view || ! self::is_open() ) {
			return (string) $template;
		}

		$file = PLUGIN_DIR . 'templates/editor.php';

		return is_readable( $file ) ? $file : (string) $template;
	}

	/**
	 * The shortcode, where the theme renders it.
	 *
	 * On an unlocked editor page the theme never gets that far. It does
	 * where the page is shown some other way — in a query loop, or with the
	 * password required but the form filtered away — and on a page without a
	 * password, which the editor refuses to open for.
	 *
	 * @return string HTML.
	 */
	public static function shortcode(): string {
		$post = get_post();

		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$refusal = Access::refusal( $post );

		if ( 'no_password' === $refusal ) {
			return '<p class="baukasten-ae-notice">' . esc_html__( 'This editor opens once its page has a password: edit the page and set its visibility to "Password protected".', 'baukasten-artifact-editor' ) . '</p>';
		}

		if ( '' !== $refusal ) {
			return '';
		}

		return sprintf(
			'<p class="baukasten-ae-notice"><a href="%s">%s</a></p>',
			esc_url( get_permalink( $post ) ),
			esc_html__( 'Open the artifact editor', 'baukasten-artifact-editor' )
		);
	}

	/**
	 * The view the template prints.
	 *
	 * @return array<string, mixed> View.
	 */
	public static function view(): array {
		return self::$view ?? array();
	}

	/**
	 * Builds the view of the editor.
	 *
	 * @param WP_Post $page The editor page.
	 * @return array<string, mixed> View.
	 */
	public static function build_view( WP_Post $page ): array {
		// The raw title: `get_the_title()` prefixes "Protected:" on a page with
		// a password, and `the_title` filters (wp-Typography) add soft hyphens.
		$title = trim( wp_strip_all_tags( $page->post_title ) );
		$title = '' === $title ? __( 'Artifacts', 'baukasten-artifact-editor' ) : $title;

		return array(
			'title'  => $title,
			'lang'   => str_replace( '_', '-', get_locale() ),
			'icons'  => self::icons(),
			'css'    => Assets::url( 'assets/css/editor.css' ),
			'js'     => Assets::url( 'assets/js/editor.js' ),
			'hljs'   => Assets::url( 'assets/js/lib/highlight/highlight.min.js' ),
			'cm_css' => add_query_arg( 'ver', get_bloginfo( 'version' ), includes_url( 'js/codemirror/codemirror.min.css' ) ),
			'cm_js'  => add_query_arg( 'ver', get_bloginfo( 'version' ), includes_url( 'js/codemirror/codemirror.min.js' ) ),
			'config' => array(
				'pageId'    => (int) $page->ID,
				'nonce'     => wp_create_nonce( Access::nonce_action( (int) $page->ID ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'rest'      => self::relative( rest_url( REST_Controller::NAMESPACE . '/' ) ),
				'title'     => $title,
				'lang'      => str_replace( '_', '-', get_locale() ),
				'maxSize'   => Settings::max_size_bytes(),
				'markdown'  => Assets::markdown(),
				'icons'     => self::icons(),
				'strings'   => self::strings(),
			),
		);
	}

	/**
	 * Turns an absolute URL into one relative to the host.
	 *
	 * The editor asks the host it was opened on, which on a domain served by
	 * Multi-Domain is not the one WordPress would print.
	 *
	 * @param string $url Absolute URL.
	 * @return string Path and query.
	 */
	private static function relative( string $url ): string {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) ) {
			return $url;
		}

		return ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
	}

	/**
	 * The editor's icons: 24 × 24 outline paths, drawn for this plugin.
	 *
	 * @return array<string, string> SVG markup keyed by name.
	 */
	public static function icons(): array {
		$paths = array(
			'folder'      => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'folder-open' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h7a2 2 0 0 1 2 2v1"/><path d="M3 7v10a2 2 0 0 0 2 2h12.5a2 2 0 0 0 1.9-1.4L21.5 12a1.5 1.5 0 0 0-1.4-2H8.2a2 2 0 0 0-1.9 1.4L3 19"/>',
			'folder-plus' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M12 10v6M9 13h6"/>',
			'file-md'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M8.5 17v-4l1.75 2 1.75-2v4M15.5 13v4m-1.5-1.5 1.5 1.5 1.5-1.5"/>',
			'file-html'   => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="m10 12-2 2.5 2 2.5M14 12l2 2.5-2 2.5"/>',
			'file-plus'   => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M12 11v6M9 14h6"/>',
			'upload'      => '<path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
			'download'    => '<path d="M12 4v11M7.5 10.5 12 15l4.5-4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
			'save'        => '<path d="M5 4h11l3 3v12a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
			'link'        => '<path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1"/><path d="M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/>',
			'external'    => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
			'pencil'      => '<path d="M4 20h4L19 9a2.83 2.83 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
			'move'        => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 13h6m-2-2 2 2-2 2"/>',
			'trash'       => '<path d="M4 7h16M10 11v6M14 11v6"/><path d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
			'more'        => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
			'menu'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
			'close'       => '<path d="M6 6l12 12M18 6 6 18"/>',
			'home'        => '<path d="M4 11 12 4l8 7"/><path d="M6 10v9h12v-9"/>',
		);

		$icons = array();

		foreach ( $paths as $name => $path ) {
			$icons[ $name ] = '<svg viewBox="0 0 24 24" focusable="false">' . $path . '</svg>';
		}

		return $icons;
	}

	/**
	 * The script's strings, translated.
	 *
	 * @return array<string, string> Strings keyed by name.
	 */
	private static function strings(): array {
		return array(
			'files'             => __( 'Files', 'baukasten-artifact-editor' ),
			'folders'           => __( 'Folders', 'baukasten-artifact-editor' ),
			'emptyTree'         => __( 'No files yet. Create one, or drop .html and .md files here.', 'baukasten-artifact-editor' ),
			'newFile'           => __( 'New file', 'baukasten-artifact-editor' ),
			'newFolder'         => __( 'New folder', 'baukasten-artifact-editor' ),
			'newFileHere'       => __( 'New file here', 'baukasten-artifact-editor' ),
			'newFolderHere'     => __( 'New folder here', 'baukasten-artifact-editor' ),
			'importHere'        => __( 'Import files here', 'baukasten-artifact-editor' ),
			'newBadge'          => __( 'new', 'baukasten-artifact-editor' ),
			/* translators: %s: file or folder name. */
			'actionsFor'        => __( 'Actions for "%s"', 'baukasten-artifact-editor' ),
			'open'              => __( 'Open', 'baukasten-artifact-editor' ),
			'copyLink'          => __( 'Copy link', 'baukasten-artifact-editor' ),
			'linkCopied'        => __( 'Link copied.', 'baukasten-artifact-editor' ),
			'rename'            => __( 'Rename', 'baukasten-artifact-editor' ),
			'renameTitle'       => __( 'Rename', 'baukasten-artifact-editor' ),
			'renamed'           => __( 'Renamed.', 'baukasten-artifact-editor' ),
			'move'              => __( 'Move to …', 'baukasten-artifact-editor' ),
			/* translators: %s: file or folder name. */
			'moveTitle'         => __( 'Move "%s" to', 'baukasten-artifact-editor' ),
			'moveHere'          => __( 'Move here', 'baukasten-artifact-editor' ),
			'sameFolder'        => __( 'It is already in this folder.', 'baukasten-artifact-editor' ),
			/* translators: 1: file or folder name, 2: folder path. */
			'moved'             => __( '"%1$s" moved to %2$s.', 'baukasten-artifact-editor' ),
			'topLevel'          => __( 'Top level', 'baukasten-artifact-editor' ),
			'trash'             => __( 'Trash', 'baukasten-artifact-editor' ),
			'trashAction'       => __( 'Move to trash', 'baukasten-artifact-editor' ),
			'trashTitle'        => __( 'Move to the trash?', 'baukasten-artifact-editor' ),
			/* translators: %s: file name. */
			'trashFile'         => __( '"%s" goes to the trash, and its address stops working until it is restored.', 'baukasten-artifact-editor' ),
			/* translators: %s: folder name. */
			'trashFolder'       => __( 'The folder "%s" and everything in it go to the trash. Their addresses stop working until the folder is restored.', 'baukasten-artifact-editor' ),
			'trashed'           => __( 'Moved to the trash.', 'baukasten-artifact-editor' ),
			'trashNote'         => __( 'Restored items come back with the same address. The trash is emptied for good after 30 days.', 'baukasten-artifact-editor' ),
			'trashEmpty'        => __( 'The trash is empty.', 'baukasten-artifact-editor' ),
			'backToFiles'       => __( 'Back to the files', 'baukasten-artifact-editor' ),
			'restore'           => __( 'Restore', 'baukasten-artifact-editor' ),
			/* translators: %s: file or folder name. */
			'restoreItem'       => __( 'Restore "%s"', 'baukasten-artifact-editor' ),
			'restored'          => __( 'Restored.', 'baukasten-artifact-editor' ),
			/* translators: %d: number of items. */
			'itemsInside'       => __( '%d inside', 'baukasten-artifact-editor' ),
			'save'              => __( 'Save', 'baukasten-artifact-editor' ),
			'saving'            => __( 'Saving …', 'baukasten-artifact-editor' ),
			'saved'             => __( 'Saved', 'baukasten-artifact-editor' ),
			'savedToast'        => __( 'Saved.', 'baukasten-artifact-editor' ),
			'savedFirst'        => __( 'Saved. The address is fixed from now on.', 'baukasten-artifact-editor' ),
			'unsaved'           => __( 'Not saved', 'baukasten-artifact-editor' ),
			'addressOnSave'     => __( 'The address is created when you save.', 'baukasten-artifact-editor' ),
			'unsavedTitle'      => __( 'Unsaved changes', 'baukasten-artifact-editor' ),
			/* translators: %s: file name. */
			'unsavedText'       => __( '"%s" has changes that are not saved yet.', 'baukasten-artifact-editor' ),
			/* translators: %s: file name. */
			'unsavedNew'        => __( '"%s" is new and has not been saved yet.', 'baukasten-artifact-editor' ),
			'discard'           => __( 'Discard', 'baukasten-artifact-editor' ),
			'discardNew'        => __( 'Discard this new file', 'baukasten-artifact-editor' ),
			'conflictTitle'     => __( 'Changed elsewhere', 'baukasten-artifact-editor' ),
			/* translators: %s: file name. */
			'conflictText'      => __( 'Someone else saved "%s" after you opened it. Replace their version with yours?', 'baukasten-artifact-editor' ),
			'overwrite'         => __( 'Replace', 'baukasten-artifact-editor' ),
			'download'          => __( 'Download', 'baukasten-artifact-editor' ),
			'code'              => __( 'Code', 'baukasten-artifact-editor' ),
			'preview'           => __( 'Preview', 'baukasten-artifact-editor' ),
			'previewLoading'    => __( 'Rendering the preview …', 'baukasten-artifact-editor' ),
			'fileName'          => __( 'File name', 'baukasten-artifact-editor' ),
			'folderName'        => __( 'Folder name', 'baukasten-artifact-editor' ),
			'fileNameMissing'   => __( 'Please enter a file name.', 'baukasten-artifact-editor' ),
			'folderNameMissing' => __( 'Please enter a folder name.', 'baukasten-artifact-editor' ),
			/* translators: %s: file or folder name. */
			'nameTaken'         => __( 'There is already something called "%s" in this folder.', 'baukasten-artifact-editor' ),
			'type'              => __( 'Type', 'baukasten-artifact-editor' ),
			'typeMarkdown'      => __( 'Markdown (.md)', 'baukasten-artifact-editor' ),
			'typeHtml'          => __( 'HTML (.html)', 'baukasten-artifact-editor' ),
			'create'            => __( 'Create', 'baukasten-artifact-editor' ),
			'cancel'            => __( 'Cancel', 'baukasten-artifact-editor' ),
			/* translators: %s: comma-separated file names. */
			'importOnly'        => __( 'Only .html and .md files can be imported. Left out: %s', 'baukasten-artifact-editor' ),
			/* translators: 1: size limit, 2: comma-separated file names. */
			'importTooLarge'    => __( 'Larger than the limit of %1$s, left out: %2$s', 'baukasten-artifact-editor' ),
			'importedOne'       => __( 'One file imported.', 'baukasten-artifact-editor' ),
			/* translators: %d: number of files, always more than one. */
			'importedMany'      => __( '%d files imported.', 'baukasten-artifact-editor' ),
			/* translators: %s: size limit, such as "2 MB". */
			'tooLarge'          => __( 'larger than the limit of %s', 'baukasten-artifact-editor' ),
			'networkError'      => __( 'The server could not be reached. Your changes are still here; try again.', 'baukasten-artifact-editor' ),
			'error'             => __( 'Something went wrong. Please try again.', 'baukasten-artifact-editor' ),
			/* translators: %s: number of bytes. */
			'bytes'             => __( '%s bytes', 'baukasten-artifact-editor' ),
			/* translators: %s: size in kilobytes, such as "12.5". */
			'kilobytes'         => __( '%s KB', 'baukasten-artifact-editor' ),
			/* translators: %s: size in megabytes, such as "1.2". */
			'megabytes'         => __( '%s MB', 'baukasten-artifact-editor' ),
			/* translators: Decimal separator. */
			'decimal'           => _x( '.', 'decimal separator', 'baukasten-artifact-editor' ),
		);
	}
}

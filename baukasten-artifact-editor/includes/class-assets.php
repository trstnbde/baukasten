<?php
/**
 * URLs of the plugin's own files.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * Versioned URLs, for pages printed without `wp_head()`.
 *
 * The artifact pages and the editor are complete documents of their own,
 * so they print their `<link>` and `<script>` tags themselves. The version
 * in each URL follows the file, so a browser never keeps a stale copy.
 */
final class Assets {

	/**
	 * URL of a file in the plugin, versioned by its contents.
	 *
	 * Through `plugins_url()`, which Multi-Domain filters, so the file is
	 * asked for on the host the page was opened on.
	 *
	 * @param string $path Path relative to the plugin directory.
	 * @return string URL.
	 */
	public static function url( string $path ): string {
		return add_query_arg( 'ver', self::version( $path ), plugins_url( $path, PLUGIN_FILE ) );
	}

	/**
	 * The version string of a file.
	 *
	 * @param string $path Path relative to the plugin directory.
	 * @return string Version.
	 */
	public static function version( string $path ): string {
		$file = PLUGIN_DIR . $path;

		if ( ! is_readable( $file ) ) {
			return VERSION;
		}

		return VERSION . '.' . substr( md5( (string) filemtime( $file ) . ':' . (string) filesize( $file ) ), 0, 8 );
	}

	/**
	 * The files a Markdown document needs, for the page and for the preview.
	 *
	 * @return array<string, string> URLs keyed by role.
	 */
	public static function markdown(): array {
		return array(
			'css'       => self::url( 'assets/css/markdown.css' ),
			'hljsLight' => self::url( 'assets/js/lib/highlight/github.min.css' ),
			'hljsDark'  => self::url( 'assets/js/lib/highlight/github-dark.min.css' ),
			'hljs'      => self::url( 'assets/js/lib/highlight/highlight.min.js' ),
			'js'        => self::url( 'assets/js/markdown.js' ),
			// Unversioned, exactly as markdown.css asks for it: a preload under
			// another URL would be fetched a second time.
			'font'      => plugins_url( 'assets/fonts/NotoSerif-latin.woff2', PLUGIN_FILE ),
		);
	}
}

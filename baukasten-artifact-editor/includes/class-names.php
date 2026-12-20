<?php
/**
 * File and folder names.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * Cleans names and tells an artifact's type from its extension.
 *
 * A name is only a label in the tree: it never appears in an address, so it
 * may hold spaces, umlauts and capitals. What it may not hold is a slash,
 * which would look like a path, or control characters.
 */
final class Names {

	/**
	 * Longest name accepted, in characters.
	 */
	const MAX_LENGTH = 120;

	/**
	 * Extensions and the type each stands for.
	 */
	const EXTENSIONS = array(
		'html'     => 'html',
		'htm'      => 'html',
		'md'       => 'markdown',
		'markdown' => 'markdown',
	);

	/**
	 * Cleans a name.
	 *
	 * @param mixed $name Raw name.
	 * @return string Clean name, or an empty string when nothing usable is left.
	 */
	public static function clean( $name ): string {
		$name = is_scalar( $name ) ? (string) $name : '';
		$name = wp_check_invalid_utf8( $name );
		$name = (string) preg_replace( '/[\t\r\n]+/', ' ', $name );
		$name = (string) preg_replace( '/[\x00-\x1F\x7F\/\\\\]+/u', '', $name );
		$name = trim( (string) preg_replace( '/\s+/u', ' ', $name ) );

		if ( '.' === $name || '..' === $name ) {
			return '';
		}

		return mb_substr( $name, 0, self::MAX_LENGTH );
	}

	/**
	 * The type an artifact name stands for.
	 *
	 * @param string $name File name.
	 * @return string `html`, `markdown`, or an empty string for any other extension.
	 */
	public static function type( string $name ): string {
		$dot = strrpos( $name, '.' );

		if ( false === $dot || 0 === $dot ) {
			return '';
		}

		$extension = strtolower( substr( $name, $dot + 1 ) );

		return self::EXTENSIONS[ $extension ] ?? '';
	}

	/**
	 * The name without its extension.
	 *
	 * @param string $name File name.
	 * @return string Base name.
	 */
	public static function base( string $name ): string {
		$dot = strrpos( $name, '.' );

		return false === $dot || 0 === $dot ? $name : substr( $name, 0, $dot );
	}

	/**
	 * The media type an artifact is served and downloaded as.
	 *
	 * @param string $type `html` or `markdown`.
	 * @return string MIME type.
	 */
	public static function mime( string $type ): string {
		return 'markdown' === $type ? 'text/markdown' : 'text/html';
	}
}

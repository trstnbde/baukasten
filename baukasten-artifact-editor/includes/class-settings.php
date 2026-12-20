<?php
/**
 * The plugin's settings.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * The size limit, and the fixed parts that are filterable instead.
 */
final class Settings {

	/**
	 * Option holding the largest artifact accepted, in kilobytes.
	 */
	const OPTION_MAX_SIZE = 'baukasten_artifact_editor_max_size';

	/**
	 * Default size limit in kilobytes: 2 MB.
	 */
	const DEFAULT_MAX_SIZE = 2048;

	/**
	 * Smallest limit the tab accepts, in kilobytes.
	 */
	const MIN_MAX_SIZE = 16;

	/**
	 * Largest limit the tab accepts, in kilobytes.
	 *
	 * An artifact is one row in `wp_posts`, sent to MySQL in one packet, and
	 * kept again in every revision. 16 MB is the default `max_allowed_packet`
	 * of current MySQL and MariaDB.
	 */
	const MAX_MAX_SIZE = 10240;

	/**
	 * Option holding the first path segment of an artifact's address.
	 */
	const OPTION_BASE = 'baukasten_artifact_editor_base';

	/**
	 * Default first path segment of an artifact's address.
	 */
	const DEFAULT_BASE = 'artifacts';

	/**
	 * The size limit in kilobytes.
	 *
	 * @return int Kilobytes.
	 */
	public static function max_size_kb(): int {
		return self::sanitize_max_size( get_option( self::OPTION_MAX_SIZE, self::DEFAULT_MAX_SIZE ) );
	}

	/**
	 * The size limit in bytes.
	 *
	 * @return int Bytes.
	 */
	public static function max_size_bytes(): int {
		return self::max_size_kb() * 1024;
	}

	/**
	 * Clamps a size limit to the accepted range.
	 *
	 * @param mixed $value Raw value in kilobytes.
	 * @return int Kilobytes.
	 */
	public static function sanitize_max_size( $value ): int {
		$value = is_numeric( $value ) ? (int) $value : self::DEFAULT_MAX_SIZE;

		return max( self::MIN_MAX_SIZE, min( self::MAX_MAX_SIZE, $value ) );
	}

	/**
	 * The first path segment of an artifact's address.
	 *
	 * @return string A slug: the option on Settings, Permalinks, `artifacts` by default.
	 */
	public static function base(): string {
		$stored = get_option( self::OPTION_BASE, self::DEFAULT_BASE );
		$stored = is_string( $stored ) ? sanitize_title( trim( $stored, '/' ) ) : '';

		/**
		 * Filters the first path segment of an artifact's address.
		 *
		 * Addresses already handed out stop working when this changes.
		 *
		 * @since 1.0.0
		 *
		 * @param string $base Path segment without slashes, `artifacts` by default.
		 */
		$base = sanitize_title( (string) apply_filters( 'baukasten/artifact_editor/base', '' === $stored ? self::DEFAULT_BASE : $stored ) );

		return '' === $base ? self::DEFAULT_BASE : $base;
	}

	/**
	 * Whether the site serves pretty permalinks.
	 *
	 * @return bool True when a permalink structure is set.
	 */
	public static function pretty_permalinks(): bool {
		return '' !== (string) get_option( 'permalink_structure', '' );
	}

	/**
	 * Reduces a submitted base to a usable segment, or rejects it.
	 *
	 * @param string $raw What the user typed.
	 * @return string The accepted segment, or an empty string when it is taken.
	 */
	public static function sanitize_base( string $raw ): string {
		$trimmed = trim( $raw, "/ \t\n\r\0\x0B" );

		// Before `sanitize_title()`, which would turn a second segment into a dash.
		if ( str_contains( $trimmed, '/' ) ) {
			return '';
		}

		$base = sanitize_title( $trimmed );

		if ( '' === $base || in_array( $base, self::reserved(), true ) ) {
			return '';
		}

		foreach ( get_post_types( array(), 'objects' ) as $type ) {
			if ( Post_Types::ARTIFACT === $type->name ) {
				continue;
			}

			$slug = is_array( $type->rewrite ) && isset( $type->rewrite['slug'] ) ? (string) $type->rewrite['slug'] : '';

			if ( $base === $type->name || $base === $slug ) {
				return '';
			}
		}

		foreach ( get_taxonomies( array(), 'objects' ) as $taxonomy ) {
			if ( is_array( $taxonomy->rewrite ) && isset( $taxonomy->rewrite['slug'] ) && $base === (string) $taxonomy->rewrite['slug'] ) {
				return '';
			}
		}

		if ( null !== get_page_by_path( $base, OBJECT, array( 'page', 'post' ) ) ) {
			return '';
		}

		return $base;
	}

	/**
	 * Segments WordPress keeps for itself.
	 *
	 * @return string[] Lowercase segments.
	 */
	private static function reserved(): array {
		global $wp, $wp_rewrite;

		$reserved = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'embed', 'trackback', 'comments', 'index', rest_get_url_prefix() );

		if ( $wp instanceof \WP ) {
			$reserved = array_merge( $reserved, (array) $wp->public_query_vars );
		}

		if ( $wp_rewrite instanceof \WP_Rewrite ) {
			$reserved = array_merge(
				$reserved,
				(array) $wp_rewrite->feeds,
				array( $wp_rewrite->pagination_base, $wp_rewrite->author_base, $wp_rewrite->search_base, $wp_rewrite->comments_base )
			);
		}

		$category   = trim( (string) get_option( 'category_base', '' ), '/' );
		$tag        = trim( (string) get_option( 'tag_base', '' ), '/' );
		$reserved[] = '' !== $category ? $category : 'category';
		$reserved[] = '' !== $tag ? $tag : 'tag';

		return array_values( array_filter( array_map( 'strval', $reserved ) ) );
	}

	/**
	 * How many revisions an artifact keeps.
	 *
	 * @return int Revisions.
	 */
	public static function revisions(): int {
		/**
		 * Filters how many revisions an artifact keeps.
		 *
		 * Every revision is a full copy of the artifact, up to the size limit.
		 *
		 * @since 1.0.0
		 *
		 * @param int $revisions Revisions to keep, 25 by default.
		 */
		return max( 0, (int) apply_filters( 'baukasten/artifact_editor/revisions', 25 ) );
	}
}

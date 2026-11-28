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
	 * Default first path segment of an artifact's address.
	 */
	const DEFAULT_BASE = 'a';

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
	 * @return string A slug, `a` unless filtered.
	 */
	public static function base(): string {
		/**
		 * Filters the first path segment of an artifact's address.
		 *
		 * Addresses already handed out stop working when this changes.
		 *
		 * @since 1.0.0
		 *
		 * @param string $base Path segment without slashes, `a` by default.
		 */
		$base = sanitize_title( (string) apply_filters( 'baukasten/artifact_editor/base', self::DEFAULT_BASE ) );

		return '' === $base ? self::DEFAULT_BASE : $base;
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

<?php
/**
 * The random artifact slug.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

/**
 * Gives every artifact a slug of six random English words.
 *
 * The address of an artifact is all that keeps it private, so it is drawn,
 * not derived: six words from the 7,772 of the EFF large wordlist are about
 * 77 bits. Words rather than characters because such an address can be read
 * out, and because it says nothing about the file it leads to.
 *
 * The slug is assigned on the first save and never changes afterwards. Same
 * seam as Business Cards: `wp_insert_post_data` runs after
 * `wp_unique_post_slug()`, so nothing downstream appends a "-2", and the
 * words are lowercase, which is how `WP_Query` looks a slug up.
 */
final class Slug {

	/**
	 * Words in a slug.
	 */
	const WORDS = 6;

	/**
	 * How often a colliding slug is redrawn before a suffix is added.
	 */
	const ATTEMPTS = 10;

	/**
	 * The word list, loaded once.
	 *
	 * @var string[]|null
	 */
	private static ?array $words = null;

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'assign' ), 10, 2 );
	}

	/**
	 * Replaces the title-derived slug with a random one, once.
	 *
	 * @param mixed $data    Slashed and sanitised post data.
	 * @param mixed $postarr Sanitised but unmodified post data.
	 * @return array<string, mixed> Post data with an artifact slug.
	 */
	public static function assign( $data, $postarr ): array {
		$data = is_array( $data ) ? $data : array();

		if ( ! isset( $data['post_type'] ) || Post_Types::ARTIFACT !== $data['post_type'] ) {
			return $data;
		}

		// Trashing appends "__trashed" and untrashing puts the old slug back.
		if ( isset( $data['post_status'] ) && 'trash' === $data['post_status'] ) {
			return $data;
		}

		$postarr  = is_array( $postarr ) ? $postarr : array();
		$post_id  = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$existing = 0 < $post_id ? (string) get_post_field( 'post_name', $post_id, 'raw' ) : '';

		if ( str_ends_with( $existing, '__trashed' ) ) {
			return $data;
		}

		if ( '' !== $existing && self::looks_like_one( $existing ) ) {
			$data['post_name'] = $existing;

			return $data;
		}

		$data['post_name'] = self::generate();

		return $data;
	}

	/**
	 * Whether a stored slug was drawn here.
	 *
	 * A post saved before the plugin assigned one — an import, a revision
	 * restored from elsewhere — gets one now instead of keeping a slug made
	 * from its file name.
	 *
	 * @param string $slug Stored slug.
	 * @return bool True for six lowercase words.
	 */
	public static function looks_like_one( string $slug ): bool {
		return 1 === preg_match( '/^[a-z]+(?:-[a-z]+){' . ( self::WORDS - 1 ) . '}(?:-[a-z0-9]+)?$/', $slug );
	}

	/**
	 * A slug no other artifact holds.
	 *
	 * @return string Six words joined by hyphens.
	 */
	public static function generate(): string {
		for ( $attempt = 0; $attempt < self::ATTEMPTS; $attempt++ ) {
			$slug = self::random();

			if ( ! self::taken( $slug ) ) {
				return $slug;
			}
		}

		return self::random() . '-' . strtolower( wp_generate_password( 4, false, false ) );
	}

	/**
	 * Draws six words.
	 *
	 * `random_int()` per word: it rejects out-of-range draws itself, where a
	 * modulo over random bytes would be biased.
	 *
	 * @return string A candidate slug.
	 */
	private static function random(): string {
		$words = self::words();
		$last  = count( $words ) - 1;
		$slug  = array();

		for ( $index = 0; $index < self::WORDS; $index++ ) {
			$slug[] = $words[ random_int( 0, $last ) ];
		}

		return implode( '-', $slug );
	}

	/**
	 * The word list.
	 *
	 * @return string[] Lowercase words.
	 */
	public static function words(): array {
		if ( null === self::$words ) {
			$words       = require PLUGIN_DIR . 'data/wordlist.php';
			self::$words = array_values( array_map( 'strval', (array) $words ) );
		}

		return self::$words;
	}

	/**
	 * Whether an artifact already uses this slug, in the trash included.
	 *
	 * @param string $slug Candidate slug.
	 * @return bool True when it is taken.
	 */
	private static function taken( string $slug ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a uniqueness probe on a value never seen before cannot be served from a cache.
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_name IN ( %s, %s ) AND post_type = %s LIMIT 1",
				$slug,
				$slug . '__trashed',
				Post_Types::ARTIFACT
			)
		);

		return null !== $found;
	}
}

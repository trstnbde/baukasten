<?php
/**
 * One-time move of the data stored under the family's former name.
 *
 * Until 1.0.x the plugins kept "baukasten" in everything they stored: options,
 * transients, tables, post types, post meta, user meta, the capability,
 * scheduled tasks, an uploads folder, the Two Factor provider key, and the
 * theme's slug with its customizations and Site Editor templates. Since 1.1.0
 * all of it is called "ownpremises". This class moves it once per site. The
 * addons require the core, so the core moves their data as well.
 *
 * Wunschliste and wp-Artifact-Editor, which left this family, move their own
 * data; their names are left alone here. The old names below are the only
 * place where they still appear.
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

/**
 * Moves stored data from the former names.
 */
final class Rename {

	/**
	 * Option that marks the move as done, with the version that did it.
	 */
	const DONE = 'ownpremises_renamed';

	/**
	 * The former and the current word, in every spelling that was stored.
	 */
	const OLD = 'baukasten';
	const NEW = 'ownpremises';

	/**
	 * Former names that belong to plugins outside this family now, or that
	 * `Installer::remove_legacy_data()` deletes. Never renamed here.
	 */
	const SKIP = array(
		'baukasten_wishlist',
		'baukasten_wish_item',
		'baukasten_wl_',
		'baukasten_artifact',
		'baukasten_art_folder',
		'baukasten_ae_',
		'baukasten_active_modules',
		'baukasten_paused_modules',
	);

	/**
	 * Custom tables: former suffix => current suffix, and whether the table
	 * is network-wide (`base_prefix`).
	 */
	const TABLES = array(
		'baukasten_consent_log'    => array( 'ownpremises_consent_log', false ),
		'baukasten_2fa_challenges' => array( 'ownpremises_2fa_challenges', true ),
	);

	/**
	 * Scheduled tasks: former hook => current hook.
	 */
	const CRON = array(
		'baukasten/consent/purge_log'     => 'ownpremises/consent/purge_log',
		'baukasten/2fa/purge'             => 'ownpremises/2fa/purge',
		'baukasten/form_privacy/purge'    => 'ownpremises/form_privacy/purge',
		'baukasten/new_tab/refresh_icons' => 'ownpremises/new_tab/refresh_icons',
	);

	/**
	 * Capability: former => current.
	 */
	const CAPABILITY = array( 'manage_baukasten', CAPABILITY );

	/**
	 * Two Factor provider key: former => current.
	 */
	const PROVIDER = array( 'Baukasten_Two_Factor_Approve', 'OwnPremises_Two_Factor_Approve' );

	/**
	 * Theme folder: former => current.
	 */
	const THEME = array( 'baukasten-tt5-fork', 'ownpremises-tt5-fork' );

	/**
	 * Uploads folder of New Tab Page's icons: former => current.
	 */
	const UPLOADS = array( 'baukasten-new-tab', 'ownpremises-new-tab' );

	/**
	 * Business Cards' mail tags in Contact Form 7 forms: former => current.
	 * Same length, so serialized form settings stay valid.
	 */
	const MAIL_TAG = array( '[_bkbc_', '[_opbc_' );

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'wp_loaded', array( __CLASS__, 'maybe_run' ), 0 );
	}

	/**
	 * Runs the move once per site, before anything installs under the new
	 * names.
	 *
	 * @return void
	 */
	public static function maybe_run(): void {
		if ( get_option( self::DONE ) ) {
			return;
		}

		self::run();
		update_option( self::DONE, VERSION, true );
	}

	/**
	 * Moves everything. Safe to run again: each step only touches rows that
	 * still carry a former name, and a current value always wins.
	 *
	 * @return void
	 */
	public static function run(): void {
		self::move_options();
		self::drop_transients();
		self::move_tables();
		self::move_posts();
		self::move_post_meta();
		self::move_user_meta();
		self::move_capability();
		self::move_cron();
		self::move_uploads();
		self::move_theme();

		wp_cache_flush();
	}

	/**
	 * Whether a stored name belongs to someone else or is left to the installer.
	 *
	 * @param string $name Stored name.
	 * @return bool True to leave it alone.
	 */
	private static function skipped( string $name ): bool {
		foreach ( self::SKIP as $prefix ) {
			if ( str_contains( $name, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Replaces the former word in a name.
	 *
	 * @param string $name Former name.
	 * @return string Current name.
	 */
	private static function current( string $name ): string {
		return str_replace( array( self::OLD, 'Baukasten' ), array( self::NEW, 'OwnPremises' ), $name );
	}

	/**
	 * Options `baukasten_*` and the theme's `theme_mods_baukasten-tt5-fork`.
	 *
	 * @return void
	 */
	private static function move_options(): void {
		global $wpdb;

		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name = %s',
				$wpdb->options,
				$wpdb->esc_like( self::OLD . '_' ) . '%',
				'theme_mods_' . self::THEME[0]
			)
		);

		foreach ( (array) $names as $old ) {
			$old = (string) $old;

			if ( self::skipped( $old ) ) {
				continue;
			}

			$value = get_option( $old );
			$new   = self::current( $old );

			if ( false === get_option( $new ) ) {
				$autoload = $wpdb->get_var( $wpdb->prepare( 'SELECT autoload FROM %i WHERE option_name = %s', $wpdb->options, $old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				add_option( $new, $value, '', in_array( $autoload, array( 'yes', 'on', 'auto-on', 'auto' ), true ) );
			}

			delete_option( $old );
		}

		// Two Factor's site-wide allowlist of providers.
		$allowed = get_option( 'two_factor_enabled_providers' );

		if ( is_array( $allowed ) && in_array( self::PROVIDER[0], $allowed, true ) ) {
			update_option( 'two_factor_enabled_providers', self::replace_deep( $allowed, array( self::PROVIDER[0] => self::PROVIDER[1] ) ) );
		}
	}

	/**
	 * Drops the former transients; they are caches, rate-limit counters and
	 * one-off notices, rebuilt under the new names as needed.
	 *
	 * @return void
	 */
	private static function drop_transients(): void {
		global $wpdb;

		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_' . self::OLD . '_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::OLD . '_' ) . '%'
			)
		);

		foreach ( (array) $names as $name ) {
			if ( ! self::skipped( (string) $name ) ) {
				delete_option( (string) $name );
			}
		}
	}

	/**
	 * Renames the two custom tables, unless the current one exists already.
	 *
	 * @return void
	 */
	private static function move_tables(): void {
		global $wpdb;

		foreach ( self::TABLES as $old => $target ) {
			$prefix = $target[1] ? $wpdb->base_prefix : $wpdb->prefix;
			$from   = $prefix . $old;
			$to     = $prefix . $target[0];

			$has_from = $from === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $from ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$has_to   = $to === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $to ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( $has_from && ! $has_to ) {
				$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $from, $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}
	}

	/**
	 * Post type `baukasten_card`, and the theme's slug in saved content:
	 * pattern references, block bindings and Site Editor templates.
	 *
	 * @return void
	 */
	private static function move_posts(): void {
		global $wpdb;

		$wpdb->update( $wpdb->posts, array( 'post_type' => 'ownpremises_card' ), array( 'post_type' => 'baukasten_card' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$replacements = array(
			self::THEME[0]                          => self::THEME[1],
			str_replace( '-', '_', self::THEME[0] ) => str_replace( '-', '_', self::THEME[1] ),
		);

		foreach ( $replacements as $old => $new ) {
			foreach ( array( 'post_content', 'post_name' ) as $column ) {
				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->prepare(
						'UPDATE %i SET %i = REPLACE( %i, %s, %s ) WHERE %i LIKE %s',
						$wpdb->posts,
						$column,
						$column,
						$old,
						$new,
						$column,
						'%' . $wpdb->esc_like( $old ) . '%'
					)
				);
			}
		}

		// Business Cards' mail tags in Contact Form 7 forms.
		$forms = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s', $wpdb->posts, 'wpcf7_contact_form' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( array() !== (array) $forms ) {
			$ids = implode( ',', array_map( 'intval', (array) $forms ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the ids are integers.
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET post_content = REPLACE( post_content, %s, %s ) WHERE ID IN ( $ids )", $wpdb->posts, self::MAIL_TAG[0], self::MAIL_TAG[1] ) );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET meta_value = REPLACE( meta_value, %s, %s ) WHERE post_id IN ( $ids )", $wpdb->postmeta, self::MAIL_TAG[0], self::MAIL_TAG[1] ) );
			// phpcs:enable
		}

		// The theme's Site Editor templates and global styles belong to it by term.
		$term = get_term_by( 'slug', self::THEME[0], 'wp_theme' );

		if ( $term instanceof \WP_Term && ! term_exists( self::THEME[1], 'wp_theme' ) ) {
			wp_update_term(
				$term->term_id,
				'wp_theme',
				array(
					'slug' => self::THEME[1],
					'name' => self::THEME[1],
				)
			);
		}
	}

	/**
	 * Post meta `_baukasten_*`.
	 *
	 * @return void
	 */
	private static function move_post_meta(): void {
		global $wpdb;

		$keys = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT DISTINCT meta_key FROM %i WHERE meta_key LIKE %s',
				$wpdb->postmeta,
				$wpdb->esc_like( '_' . self::OLD . '_' ) . '%'
			)
		);

		foreach ( (array) $keys as $old ) {
			$old = (string) $old;

			if ( ! self::skipped( $old ) ) {
				$wpdb->update( $wpdb->postmeta, array( 'meta_key' => self::current( $old ) ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			}
		}
	}

	/**
	 * User meta: the 2FA notice, screen options of the card post type and the
	 * meta boxes (keys and values), and Two Factor's provider choice.
	 *
	 * @return void
	 */
	private static function move_user_meta(): void {
		global $wpdb;

		// Own keys anywhere; values only in screen options and Two Factor's
		// fields, never in free text such as a profile description.
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT umeta_id, user_id, meta_key, meta_value FROM %i
				WHERE meta_key LIKE %s
				OR ( meta_value LIKE %s AND ( meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key IN ( %s, %s ) ) )',
				$wpdb->usermeta,
				'%' . $wpdb->esc_like( self::OLD ) . '%',
				'%' . $wpdb->esc_like( self::OLD ) . '%',
				$wpdb->esc_like( 'metaboxhidden_' ) . '%',
				$wpdb->esc_like( 'closedpostboxes_' ) . '%',
				$wpdb->esc_like( 'meta-box-order_' ) . '%',
				'manage%' . $wpdb->esc_like( 'columnshidden' ),
				'_two_factor_enabled_providers',
				'_two_factor_provider'
			)
		);

		foreach ( (array) $rows as $row ) {
			$key = (string) $row->meta_key;

			if ( self::skipped( $key ) || self::skipped( (string) $row->meta_value ) ) {
				continue;
			}

			$map = array(
				self::OLD         => self::NEW,
				self::PROVIDER[0] => self::PROVIDER[1],
			);

			delete_metadata_by_mid( 'user', (int) $row->umeta_id );
			update_user_meta( (int) $row->user_id, strtr( $key, $map ), self::replace_deep( maybe_unserialize( (string) $row->meta_value ), $map ) );
		}
	}

	/**
	 * The capability `manage_baukasten` becomes `manage_ownpremises`, on every
	 * role that had it.
	 *
	 * @return void
	 */
	private static function move_capability(): void {
		foreach ( wp_roles()->role_objects as $role ) {
			if ( $role->has_cap( self::CAPABILITY[0] ) ) {
				$role->add_cap( self::CAPABILITY[1] );
				$role->remove_cap( self::CAPABILITY[0] );
			}
		}
	}

	/**
	 * Unschedules the former hooks; each plugin schedules its task again
	 * under the current name on the next request.
	 *
	 * @return void
	 */
	private static function move_cron(): void {
		foreach ( array_keys( self::CRON ) as $old ) {
			wp_clear_scheduled_hook( $old );
		}
	}

	/**
	 * Renames New Tab Page's icon folder in uploads.
	 *
	 * @return void
	 */
	private static function move_uploads(): void {
		$uploads = wp_upload_dir( null, false );

		if ( ! empty( $uploads['error'] ) ) {
			return;
		}

		$from = trailingslashit( $uploads['basedir'] ) . self::UPLOADS[0];
		$to   = trailingslashit( $uploads['basedir'] ) . self::UPLOADS[1];

		if ( is_dir( $from ) && ! file_exists( $to ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- a move inside uploads, no WP_Filesystem method for it.
			rename( $from, $to );
		}
	}

	/**
	 * Switches to the renamed theme folder where the former one is active and
	 * the new one is installed. Its customizations moved with the options.
	 *
	 * @return void
	 */
	private static function move_theme(): void {
		if ( get_option( 'stylesheet' ) !== self::THEME[0] && get_option( 'template' ) !== self::THEME[0] ) {
			return;
		}

		$theme = wp_get_theme( self::THEME[1] );

		if ( ! $theme->exists() ) {
			return;
		}

		foreach ( array( 'stylesheet', 'template' ) as $option ) {
			if ( get_option( $option ) === self::THEME[0] ) {
				update_option( $option, self::THEME[1] );
			}
		}

		update_option( 'current_theme', $theme->get( 'Name' ) );
	}

	/**
	 * Applies replacements to strings, also inside arrays (keys and values).
	 *
	 * @param mixed                 $value Stored value.
	 * @param array<string, string> $map   Former => current.
	 * @return mixed Value with current names.
	 */
	private static function replace_deep( $value, array $map ) {
		if ( is_string( $value ) ) {
			return strtr( $value, $map );
		}

		if ( is_array( $value ) ) {
			$out = array();

			foreach ( $value as $k => $v ) {
				$out[ is_string( $k ) ? strtr( $k, $map ) : $k ] = self::replace_deep( $v, $map );
			}

			return $out;
		}

		return $value;
	}
}

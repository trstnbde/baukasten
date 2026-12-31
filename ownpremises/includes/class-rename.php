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
	 * Transient that spaces out the check for names written again by addons
	 * that are not updated yet.
	 */
	const CHECKED = 'ownpremises_rename_checked';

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
		add_action( 'after_switch_theme', array( __CLASS__, 'take_over_theme' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'theme_notice' ) );
		add_action( 'admin_post_' . self::NOTICE_ACTION, array( __CLASS__, 'dismiss_theme_notice' ) );
	}

	/**
	 * User meta that hides the notice about the theme's new folder.
	 */
	const NOTICE_DISMISSED = 'ownpremises_theme_notice_dismissed';

	/**
	 * `admin-post.php` action and nonce action that hide the notice.
	 */
	const NOTICE_ACTION = 'ownpremises_dismiss_theme_notice';

	/**
	 * Runs the move once per site, before anything installs under the new
	 * names. The theme is never switched here: that is left to the user.
	 *
	 * @return void
	 */
	public static function maybe_run(): void {
		if ( ! get_option( self::DONE ) ) {
			self::run();
			update_option( self::DONE, VERSION, true );
			set_transient( self::CHECKED, 1, HOUR_IN_SECONDS );
		} elseif ( false === get_transient( self::CHECKED ) ) {
			// An addon updated after the core writes its former names until it
			// is updated too; those are moved here, at most once an hour.
			if ( self::leftovers() ) {
				self::run();
			}

			set_transient( self::CHECKED, 1, HOUR_IN_SECONDS );
		}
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

		wp_cache_flush();

		// A post can now carry the visibility flag twice: the one moved here and
		// a default added before the move. Leave one, private first. After the
		// flush, so the meta cache sees the rows moved by SQL above.
		if ( class_exists( ContentVisibility\Visibility::class ) ) {
			ContentVisibility\Visibility::repair_duplicates();
		}
	}

	/**
	 * Whether anything still carries a former name: options, the card post
	 * type, or a scheduled task.
	 *
	 * @return bool True when another run is needed.
	 */
	private static function leftovers(): bool {
		global $wpdb;

		foreach ( array_keys( self::CRON ) as $old ) {
			if ( wp_next_scheduled( $old ) ) {
				return true;
			}
		}

		$names = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s LIMIT 50', $wpdb->options, $wpdb->esc_like( self::OLD . '_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		foreach ( (array) $names as $name ) {
			if ( ! self::skipped( (string) $name ) ) {
				return true;
			}
		}

		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s LIMIT 1', $wpdb->posts, 'baukasten_card' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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
	 * Options `baukasten_*`. The theme's own options move when it is switched.
	 *
	 * @return void
	 */
	private static function move_options(): void {
		global $wpdb;

		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( self::OLD . '_' ) . '%'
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

			if ( $has_from && $has_to ) {
				// An empty current table next to a former one with rows was created
				// by an activation that ran before the move: the former one wins.
				// A former table that is empty, recreated by a former plugin still
				// active, is dropped.
				$rows_from = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$rows_to   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

				if ( 0 === $rows_from ) {
					$wpdb->query( $wpdb->prepare( 'DROP TABLE %i', $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
					continue;
				}

				if ( 0 === $rows_to ) {
					$wpdb->query( $wpdb->prepare( 'DROP TABLE %i', $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
					$has_to = false;
				}
			}

			if ( $has_from && ! $has_to ) {
				$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $from, $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}
		}
	}

	/**
	 * Post type `baukasten_card`, and Business Cards' mail tags in Contact Form 7.
	 *
	 * @return void
	 */
	private static function move_posts(): void {
		global $wpdb;

		$wpdb->update( $wpdb->posts, array( 'post_type' => 'ownpremises_card' ), array( 'post_type' => 'baukasten_card' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		// Business Cards' mail tags in Contact Form 7 forms.
		$forms = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s', $wpdb->posts, 'wpcf7_contact_form' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( array() !== (array) $forms ) {
			$ids = implode( ',', array_map( 'intval', (array) $forms ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the ids are integers.
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET post_content = REPLACE( post_content, %s, %s ) WHERE ID IN ( $ids )", $wpdb->posts, self::MAIL_TAG[0], self::MAIL_TAG[1] ) );
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET meta_value = REPLACE( meta_value, %s, %s ) WHERE post_id IN ( $ids )", $wpdb->postmeta, self::MAIL_TAG[0], self::MAIL_TAG[1] ) );
			// phpcs:enable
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
	 * Moves each scheduled task to its current hook, with the same next run and
	 * interval, then removes the former one. Some tasks are only scheduled on
	 * install, so dropping them would lose them.
	 *
	 * @return void
	 */
	private static function move_cron(): void {
		foreach ( self::CRON as $old => $new ) {
			$event = wp_get_scheduled_event( $old );

			if ( false !== $event && ! wp_next_scheduled( $new ) ) {
				if ( $event->schedule ) {
					wp_schedule_event( (int) $event->timestamp, (string) $event->schedule, $new );
				} else {
					wp_schedule_single_event( (int) $event->timestamp, $new );
				}
			}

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
	 * Whether the theme's former folder is active while the new one is
	 * installed, so the user has a switch to make.
	 *
	 * @return bool True when the former folder is still in use.
	 */
	public static function former_theme_active(): bool {
		if ( get_option( 'stylesheet' ) !== self::THEME[0] && get_option( 'template' ) !== self::THEME[0] ) {
			return false;
		}

		return wp_get_theme( self::THEME[1] )->exists();
	}

	/**
	 * Tells those who may switch themes that the theme has a new folder.
	 *
	 * Shown on the Themes screen and the Dashboard only, until dismissed. It
	 * links to the Themes screen; the switch itself is the user's.
	 *
	 * @return void
	 */
	public static function theme_notice(): void {
		if ( ! current_user_can( 'switch_themes' ) || ! self::former_theme_active() ) {
			return;
		}

		$screen = get_current_screen();

		if ( null === $screen || ! in_array( $screen->id, array( 'themes', 'dashboard' ), true ) ) {
			return;
		}

		if ( get_user_meta( get_current_user_id(), self::NOTICE_DISMISSED, true ) ) {
			return;
		}

		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::NOTICE_ACTION ), self::NOTICE_ACTION );

		printf(
			'<div class="notice notice-info"><p>%1$s</p><p><a class="button button-primary" href="%2$s">%3$s</a> <a class="button" href="%4$s">%5$s</a></p></div>',
			esc_html__( 'The theme "OwnPremises Theme: TT5 Fork" is installed in a new folder. To use it, activate it under Appearance > Themes. Your customizations, templates and styles are taken over when you do.', 'ownpremises' ),
			esc_url( admin_url( 'themes.php' ) ),
			esc_html__( 'Go to Themes', 'ownpremises' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'ownpremises' )
		);
	}

	/**
	 * Hides the theme notice for the current user.
	 *
	 * @return void
	 */
	public static function dismiss_theme_notice(): void {
		check_admin_referer( self::NOTICE_ACTION );

		if ( ! current_user_can( 'switch_themes' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'ownpremises' ), 403 );
		}

		update_user_meta( get_current_user_id(), self::NOTICE_DISMISSED, 1 );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Takes the former folder's data over to the new one, after the user has
	 * switched from the former theme to the new one.
	 *
	 * Moves the customizations, the Site Editor's templates and styles (tied
	 * to the folder by the `wp_theme` term) and the theme's slug in saved
	 * content (pattern references, block bindings). Never changes which theme
	 * is active.
	 *
	 * @param string          $old_name  Name of the previous theme.
	 * @param \WP_Theme|false $old_theme Previous theme, false when it no longer exists.
	 * @return void
	 */
	public static function take_over_theme( $old_name = '', $old_theme = false ): void {
		unset( $old_name );

		if ( get_stylesheet() !== self::THEME[1] ) {
			return;
		}

		// The former folder may be gone already; the stored name of the previous
		// theme is then all there is to go by.
		$was_former = $old_theme instanceof \WP_Theme
			? self::THEME[0] === $old_theme->get_stylesheet()
			: false !== get_option( 'theme_mods_' . self::THEME[0] );

		if ( ! $was_former ) {
			return;
		}

		global $wpdb;

		$mods = get_option( 'theme_mods_' . self::THEME[0] );

		if ( is_array( $mods ) ) {
			// switch_theme() creates the new folder's mods in the admin, usually
			// empty or with the menu locations only; the former ones win. The
			// widget snapshot switch_theme() leaves in the former theme's mods is
			// WordPress' own bookkeeping for switching back, not a customization.
			unset( $mods['sidebars_widgets'] );
			$current = get_option( 'theme_mods_' . self::THEME[1] );
			update_option( 'theme_mods_' . self::THEME[1], array_merge( is_array( $current ) ? $current : array(), $mods ) );
		}

		delete_option( 'theme_mods_' . self::THEME[0] );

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

		wp_cache_flush();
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

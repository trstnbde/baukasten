<?php
/**
 * Activates, deactivates and deletes addons from the overview.
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

/**
 * What the Plugins screen does with a plugin, for the addons of the catalog.
 *
 * Runs on the settings screen itself, before anything is printed, the way
 * plugins.php handles its own actions: the bulk menu of `WP_List_Table` sends
 * a field called `action`, which admin-post.php would claim for itself.
 *
 * A request names addons by their catalog id, never by a file. Whatever is not
 * a separately installed addon of the catalog is refused, so this screen can
 * never touch any other plugin.
 *
 * There is no "install" yet: it follows once every addon is in the plugin
 * directory.
 */
final class Addon_Actions {

	/**
	 * The actions, as they appear in the address and in the bulk menu.
	 *
	 * Prefixed because core fires `admin_action_{$action}` for every value.
	 */
	const ACTIVATE   = 'ownpremises-activate';
	const DEACTIVATE = 'ownpremises-deactivate';
	const DELETE     = 'ownpremises-delete';

	/**
	 * Nonce action of the bulk form. `WP_List_Table` builds it from the plural.
	 */
	const BULK_NONCE = 'bulk-' . Addons_Table::PLURAL;

	/**
	 * Query argument naming the addon whose activation ended in a fatal error.
	 */
	const ERROR_ARG = 'ownpremises_addon_error';

	/**
	 * Addons waiting for the deletion to be confirmed, keyed by id.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $to_confirm = array();

	/**
	 * Why other selected addons are not among them.
	 *
	 * @var string[]
	 */
	private static array $refused = array();

	/**
	 * Handles the action of the current request, if there is one.
	 *
	 * Hooked to the load action of the settings screen.
	 *
	 * @return void
	 */
	public static function handle(): void {
		$action = self::requested_action();

		if ( '' === $action ) {
			return;
		}

		if ( ! current_user_can( CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage OwnPremises.', 'ownpremises' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the nonce depends on the addon named here and is checked right below.
		if ( isset( $_REQUEST['addon'] ) ) {
			$ids = array( sanitize_key( wp_unslash( (string) $_REQUEST['addon'] ) ) );

			check_admin_referer( self::nonce_action( $action, $ids[0] ) );
		} else {
			check_admin_referer( self::BULK_NONCE );

			$ids = isset( $_REQUEST['checked'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_REQUEST['checked'] ) ) : array();
		}

		$confirmed = isset( $_POST['confirm'] );
		// phpcs:enable

		$addons = self::resolve( $ids );

		if ( array() === $addons ) {
			self::finish( 'error', __( 'No addon was selected.', 'ownpremises' ) );
		}

		if ( self::DELETE === $action && ! $confirmed ) {
			$refused = array();

			foreach ( $addons as $id => $addon ) {
				$reason = self::refusal( self::DELETE, $addon );

				if ( '' !== $reason ) {
					$refused[] = $reason;
					unset( $addons[ $id ] );
				}
			}

			if ( array() === $addons ) {
				self::finish( 'error', implode( ' ', $refused ) );
			}

			self::$to_confirm = $addons;
			self::$refused    = $refused;

			return;
		}

		list( $type, $message ) = self::run( $action, $addons );

		self::finish( $type, $message );
	}

	/**
	 * The addons whose deletion has to be confirmed in this request.
	 *
	 * @return array<string, array<string, mixed>> Addons keyed by id, empty when the list is to be shown.
	 */
	public static function to_confirm(): array {
		return self::$to_confirm;
	}

	/**
	 * Why addons that were selected for deletion are left out.
	 *
	 * @return string[] Translated reasons.
	 */
	public static function refused(): array {
		return self::$refused;
	}

	/**
	 * Address that carries out an action on one addon.
	 *
	 * @param string $action One of the class constants.
	 * @param string $id     Catalog id.
	 * @return string Nonced address, not escaped.
	 */
	public static function url( string $action, string $id ): string {
		return add_query_arg(
			array(
				'action'   => $action,
				'addon'    => $id,
				'_wpnonce' => wp_create_nonce( self::nonce_action( $action, $id ) ),
			),
			Admin::page_url()
		);
	}

	/**
	 * Picks the entries that are separately installed addons of the catalog.
	 *
	 * @param string[] $ids Requested ids.
	 * @return array<string, array<string, mixed>> Addons keyed by id.
	 */
	public static function resolve( array $ids ): array {
		return array_filter(
			array_intersect_key( Catalog::all(), array_flip( $ids ) ),
			static fn( array $addon ): bool => in_array( $addon['status'], array( Catalog::ACTIVE, Catalog::INACTIVE ), true )
		);
	}

	/**
	 * Why an action is not possible for an addon.
	 *
	 * @param string               $action One of the class constants.
	 * @param array<string, mixed> $addon  Addon from the catalog.
	 * @return string Translated reason, empty when nothing stands in the way.
	 */
	public static function refusal( string $action, array $addon ): string {
		$file  = (string) $addon['file'];
		$title = (string) $addon['title'];

		switch ( $action ) {
			case self::ACTIVATE:
				$allowed = current_user_can( 'activate_plugin', $file );
				break;

			case self::DEACTIVATE:
				$allowed = current_user_can( 'deactivate_plugin', $file );
				break;

			default:
				$allowed = current_user_can( 'delete_plugins' );
		}

		if ( ! $allowed ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: you are not allowed to do that.', 'ownpremises' ), $title );
		}

		if ( self::DELETE === $action && is_multisite() ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: in a network, plugins are deleted in the network administration.', 'ownpremises' ), $title );
		}

		if ( self::DELETE === $action && is_plugin_active( $file ) ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: deactivate the addon before you delete it.', 'ownpremises' ), $title );
		}

		// `Features` stops this as well, but with an error page.
		if ( self::DELETE === $action && in_array( $file, Features::legacy_installed(), true ) ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: this is the old version. Its uninstall routine would delete the data its successor uses. Remove its folder by FTP or SSH.', 'ownpremises' ), $title );
		}

		if ( self::DEACTIVATE === $action && is_plugin_active_for_network( $file ) ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: active for the whole network, and deactivated in the network administration.', 'ownpremises' ), $title );
		}

		if ( self::ACTIVATE !== $action && self::has_dependents( $file ) ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: another active plugin requires this addon.', 'ownpremises' ), $title );
		}

		return '';
	}

	/**
	 * Plugins an addon requires that are not active.
	 *
	 * Read from the plugin headers on this site; nothing is asked of
	 * wordpress.org, which is what core's own name lookup would do.
	 *
	 * @param string $file Plugin file.
	 * @return string[] Names, or slugs of plugins this site does not have.
	 */
	public static function missing_requirements( string $file ): array {
		\WP_Plugin_Dependencies::initialize();

		if ( ! \WP_Plugin_Dependencies::has_unmet_dependencies( $file ) ) {
			return array();
		}

		$names = array();

		foreach ( \WP_Plugin_Dependencies::get_dependencies( $file ) as $slug ) {
			$name   = $slug;
			$active = false;

			foreach ( get_plugins() as $plugin_file => $header ) {
				if ( dirname( $plugin_file ) === $slug ) {
					$name   = (string) $header['Name'];
					$active = $active || is_plugin_active( $plugin_file );
				}
			}

			if ( ! $active ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * Carries out an action and reports the outcome.
	 *
	 * @param string                              $action One of the class constants.
	 * @param array<string, array<string, mixed>> $addons Addons from `resolve()`.
	 * @return array{0: string, 1: string} Notice type and message.
	 */
	public static function run( string $action, array $addons ): array {
		$done     = array();
		$problems = array();

		foreach ( $addons as $id => $addon ) {
			$problem = self::refusal( $action, $addon );

			if ( '' === $problem ) {
				$problem = self::run_one( $action, (string) $id, $addon );
			}

			if ( '' === $problem ) {
				$done[] = (string) $addon['title'];
			} else {
				$problems[] = $problem;
			}
		}

		$messages = $problems;

		if ( array() !== $done ) {
			array_unshift( $messages, sprintf( self::done_label( $action ), implode( ', ', $done ) ) );
		}

		return array( array() === $problems ? 'success' : 'error', implode( ' ', $messages ) );
	}

	/**
	 * The notice for an addon whose activation ended in a fatal error.
	 *
	 * @return array{0: string, 1: string}|null Notice tuple or null.
	 */
	public static function fatal_notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a name from the catalog.
		$id    = isset( $_GET[ self::ERROR_ARG ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::ERROR_ARG ] ) ) : '';
		$addon = self::resolve( array( $id ) )[ $id ] ?? null;

		if ( null === $addon || Catalog::ACTIVE === $addon['status'] ) {
			return null;
		}

		return array(
			'error',
			/* translators: %s: addon name. */
			sprintf( __( '%s could not be activated: it triggered a fatal error.', 'ownpremises' ), (string) $addon['title'] ),
		);
	}

	/**
	 * Carries out an action on one addon.
	 *
	 * @param string               $action One of the class constants.
	 * @param string               $id     Catalog id.
	 * @param array<string, mixed> $addon  Addon from the catalog.
	 * @return string What went wrong, empty on success.
	 */
	private static function run_one( string $action, string $id, array $addon ): string {
		$file  = (string) $addon['file'];
		$title = (string) $addon['title'];

		if ( self::ACTIVATE === $action ) {
			// Core sends this redirect before it loads the plugin. If that ends
			// in a fatal error, the browser still arrives somewhere useful.
			$result = activate_plugin( $file, add_query_arg( self::ERROR_ARG, $id, Admin::page_url() ) );
		} elseif ( self::DEACTIVATE === $action ) {
			deactivate_plugins( $file );

			// The Plugins screen lists it under "Recently Active", as if it had been switched off there.
			update_option( 'recently_activated', array( $file => time() ) + (array) get_option( 'recently_activated', array() ), false );

			$result = is_plugin_active( $file ) ? false : null;
		} else {
			require_once ABSPATH . 'wp-admin/includes/file.php';

			// Without direct file access this prints core's form for the FTP details and ends the request.
			$result = true === delete_plugins( array( $file ) ) ? null : false;
		}

		if ( is_wp_error( $result ) ) {
			return $title . ': ' . wp_strip_all_tags( $result->get_error_message() );
		}

		if ( false === $result ) {
			/* translators: %s: addon name. */
			return sprintf( __( '%s: that did not work. Please try it on the Plugins screen.', 'ownpremises' ), $title );
		}

		return '';
	}

	/**
	 * Whether an active plugin requires this one.
	 *
	 * @param string $file Plugin file.
	 * @return bool True if so.
	 */
	private static function has_dependents( string $file ): bool {
		\WP_Plugin_Dependencies::initialize();

		return \WP_Plugin_Dependencies::has_active_dependents( $file );
	}

	/**
	 * Sentence that reports a finished action.
	 *
	 * @param string $action One of the class constants.
	 * @return string Translated sentence with a placeholder for the names.
	 */
	private static function done_label( string $action ): string {
		switch ( $action ) {
			case self::ACTIVATE:
				/* translators: %s: comma separated addon names. */
				return __( 'Activated: %s.', 'ownpremises' );

			case self::DEACTIVATE:
				/* translators: %s: comma separated addon names. */
				return __( 'Deactivated: %s.', 'ownpremises' );

			default:
				/* translators: %s: comma separated addon names. */
				return __( 'Deleted, together with their data: %s.', 'ownpremises' );
		}
	}

	/**
	 * The action this request asks for.
	 *
	 * The bulk menu exists twice; the lower one is called `action2`.
	 *
	 * @return string One of the class constants, or an empty string.
	 */
	private static function requested_action(): string {
		foreach ( array( 'action', 'action2' ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in `handle()`.
			$value = isset( $_REQUEST[ $field ] ) ? sanitize_key( wp_unslash( (string) $_REQUEST[ $field ] ) ) : '';

			if ( in_array( $value, array( self::ACTIVATE, self::DEACTIVATE, self::DELETE ), true ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Nonce action for one addon.
	 *
	 * @param string $action One of the class constants.
	 * @param string $id     Catalog id.
	 * @return string Nonce action.
	 */
	private static function nonce_action( string $action, string $id ): string {
		return $action . '_' . $id;
	}

	/**
	 * Returns to the overview with a notice. Ends the request.
	 *
	 * @param string $type    Either `success` or `error`.
	 * @param string $message Message text.
	 * @return void
	 */
	private static function finish( string $type, string $message ): void {
		Admin::redirect_to_tab( Admin::DEFAULT_TAB, $type, $message );
	}
}

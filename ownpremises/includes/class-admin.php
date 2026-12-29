<?php
/**
 * Admin screen.
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the settings screen and renders the tab frame.
 *
 * The screen itself owns nothing but the overview tab. Every other tab is
 * rendered by the addon that registered it; this class only decides which tab
 * is current, checks the capability and hands over.
 */
final class Admin {

	/**
	 * Menu and page slug.
	 */
	const PAGE_SLUG = 'ownpremises';

	/**
	 * Id of the tab shown when none is requested.
	 */
	const DEFAULT_TAB = 'overview';

	/**
	 * Query argument carrying the result of the last action.
	 */
	const NOTICE_ARG = 'ownpremises_notice';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( PLUGIN_FILE ),
			array( $this, 'plugin_action_links' )
		);
	}

	/**
	 * Adds the settings page.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		$hook = add_options_page(
			__( 'OwnPremises - Privacy and Business Tools', 'ownpremises' ),
			__( 'OwnPremises', 'ownpremises' ),
			CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		if ( is_string( $hook ) ) {
			$this->hook = $hook;

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			add_action( 'load-' . $hook, array( Addon_Actions::class, 'handle' ) );
		}
	}

	/**
	 * Adds a settings shortcut to the plugin list row.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[] Filtered action links.
	 */
	public function plugin_action_links( array $links ): array {
		if ( ! current_user_can( CAPABILITY ) ) {
			return $links;
		}

		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::page_url() ),
			esc_html__( 'Settings', 'ownpremises' )
		);

		array_unshift( $links, $link );

		return $links;
	}

	/**
	 * Enqueues the admin stylesheet on the settings page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook ) {
			return;
		}

		wp_enqueue_style(
			'ownpremises-admin',
			PLUGIN_URL . 'admin/css/admin.css',
			array( 'common', 'list-tables' ),
			VERSION
		);

		// Asks before the forms marked `data-ownpremises-confirm` are sent, on every tab.
		wp_enqueue_script(
			'ownpremises-admin-confirm',
			PLUGIN_URL . 'admin/js/confirm.js',
			array(),
			VERSION,
			true
		);

		// Keeps the active tab in view where the tab bar scrolls.
		wp_enqueue_script(
			'ownpremises-admin-tabs',
			PLUGIN_URL . 'admin/js/tabs.js',
			array(),
			VERSION,
			true
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage OwnPremises.', 'ownpremises' ), 403 );
		}

		$tabs    = self::tabs();
		$current = self::current_tab();
		$notice  = self::current_notice() ?? Addon_Actions::fatal_notice();

		// A bookmark to the tab of an addon that is no longer active would otherwise land on the overview without a word.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';

		if ( null === $notice && '' !== $requested && ! isset( $tabs[ $requested ] ) ) {
			$notice = array(
				'warning',
				sprintf(
					/* translators: %s: tab id from the address. */
					__( 'There is no "%s" tab: the addon that owns it is not active. The overview is shown instead.', 'ownpremises' ),
					$requested
				),
			);
		}

		require PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * Renders the overview tab.
	 *
	 * The catalog is the spine of the list, because it is the only thing that
	 * knows about an addon this site has not installed. Anything registered on
	 * top of it is appended: a third-party addon is as entitled to a row as
	 * ours, and the catalog will never hear about one.
	 *
	 * @return void
	 */
	public static function render_overview(): void {
		$addons = Addon_Actions::to_confirm();

		if ( array() !== $addons ) {
			require PLUGIN_DIR . 'admin/views/addons-delete.php';
			return;
		}

		$addons = Catalog::all();

		foreach ( Addons::all() as $ownpremises_id => $ownpremises_addon ) {
			if ( isset( $addons[ $ownpremises_id ] ) ) {
				continue;
			}

			$ownpremises_data = Addons::plugin_data( $ownpremises_addon );

			$addons[ $ownpremises_id ] = array(
				'id'          => $ownpremises_id,
				'slug'        => '',
				'file'        => '',
				'title'       => (string) $ownpremises_addon['title'],
				'description' => $ownpremises_data['description'],
				'position'    => (int) $ownpremises_addon['position'],
				'status'      => Catalog::ACTIVE,
				'version'     => $ownpremises_data['version'],
				'has_tab'     => true,
			);
		}

		$table = new Addons_Table( $addons );
		$table->prepare_items();

		require PLUGIN_DIR . 'admin/views/overview.php';
	}

	/**
	 * Returns every tab on the settings screen, the overview first.
	 *
	 * Addon tabs whose capability the current user does not have are dropped.
	 * The capability guarding the page itself has already been checked, so an
	 * addon capability can only narrow access, never widen it.
	 *
	 * @return array<string, array{title: string, render: callable}> Tabs keyed by id.
	 */
	public static function tabs(): array {
		$tabs = array(
			self::DEFAULT_TAB => array(
				'title'  => __( 'Overview', 'ownpremises' ),
				'render' => array( __CLASS__, 'render_overview' ),
			),
		);

		foreach ( Addons::all() as $id => $addon ) {
			if ( ! current_user_can( (string) $addon['capability'] ) ) {
				continue;
			}

			$tabs[ $id ] = array(
				'title'  => (string) $addon['title'],
				'render' => $addon['render'],
			);
		}

		return $tabs;
	}

	/**
	 * Returns the id of the tab to render.
	 *
	 * @return string Tab id, always one that exists.
	 */
	public static function current_tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';

		return isset( self::tabs()[ $requested ] ) ? $requested : self::DEFAULT_TAB;
	}

	/**
	 * Whether the current admin request shows the plugin's own screen.
	 *
	 * Notices ask this, so that none of them turns up all over the dashboard.
	 *
	 * @return bool True on Settings → OwnPremises.
	 */
	public static function is_plugin_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $screen && 'settings_page_' . self::PAGE_SLUG === $screen->id;
	}

	/**
	 * Returns the URL of the settings page.
	 *
	 * @param string $tab Optional. Tab to link to.
	 * @return string Settings page URL.
	 */
	public static function page_url( string $tab = '' ): string {
		$url = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );

		if ( '' !== $tab && self::DEFAULT_TAB !== $tab ) {
			$url = add_query_arg( 'tab', sanitize_key( $tab ), $url );
		}

		return $url;
	}

	/**
	 * Stores a notice for the current user, to be shown after a redirect.
	 *
	 * Addons use this from their own `admin_post_*` handlers so a saved form
	 * reports back on the tab it was submitted from.
	 *
	 * @param string $type    Either `success` or `error`.
	 * @param string $message Message text.
	 * @return void
	 */
	public static function add_notice( string $type, string $message ): void {
		set_transient(
			self::notice_key(),
			array( 'error' === $type ? 'error' : 'success', $message ),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Redirects back to a tab, optionally carrying a notice.
	 *
	 * Ends the request.
	 *
	 * @param string $tab     Tab to return to.
	 * @param string $type    Optional. Either `success` or `error`.
	 * @param string $message Optional. Message text.
	 * @return void
	 */
	public static function redirect_to_tab( string $tab, string $type = '', string $message = '' ): void {
		$url = self::page_url( $tab );

		if ( '' !== $message ) {
			self::add_notice( $type, $message );

			$url = add_query_arg( self::NOTICE_ARG, '1', $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Reads and clears the notice stored for the current user.
	 *
	 * @return array{0: string, 1: string}|null Notice tuple or null.
	 */
	private static function current_notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ self::NOTICE_ARG ] ) ) {
			return null;
		}

		$notice = get_transient( self::notice_key() );

		delete_transient( self::notice_key() );

		if ( ! is_array( $notice ) || 2 !== count( $notice ) ) {
			return null;
		}

		return array( (string) $notice[0], (string) $notice[1] );
	}

	/**
	 * Transient key for the current user's notice.
	 *
	 * @return string Transient key.
	 */
	private static function notice_key(): string {
		return 'ownpremises_notice_' . get_current_user_id();
	}
}

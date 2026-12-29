<?php
/**
 * The plugin's tab on the OwnPremises settings screen.
 *
 * @package OwnPremises\LoginLegalPages
 */

namespace OwnPremises\LoginLegalPages;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and saves the Login & Legal tab.
 *
 * Before 1.0.0 these two page pickers were injected into
 * `options-privacy.php` through `admin_notices` and moved into position with
 * JavaScript, because that screen does not use the Settings API and offers no
 * hook. Rebuilding somebody else's admin screen is exactly what the plugin
 * guidelines ask you not to do, and OwnPremises now has a tab to put them on.
 */
final class Settings_Tab {

	/**
	 * Tab id.
	 */
	const TAB = 'login-legal-pages';

	/**
	 * `admin_post` action that saves the form.
	 */
	const ACTION = 'ownpremises_login_legal_pages_save';

	/**
	 * Nonce action for the form.
	 */
	const NONCE = 'ownpremises_login_legal_pages_settings';

	/**
	 * Capability required to change these settings.
	 *
	 * The same one core requires for the privacy policy picker next door.
	 */
	const CAPABILITY = 'manage_privacy_options';

	/**
	 * Registers the tab and its form handler.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) );

		add_action( 'ownpremises/register_addons', array( __CLASS__, 'register_addon' ) );
	}

	/**
	 * Registers the tab with the OwnPremises core.
	 *
	 * @return void
	 */
	public static function register_addon(): void {
		\OwnPremises\Addons::register(
			array(
				'id'         => self::TAB,
				'title'      => __( 'Login & Legal', 'ownpremises' ),
				'capability' => self::CAPABILITY,
				'position'   => 30,
				'render'     => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Renders the tab.
	 *
	 * @return void
	 */
	public static function render(): void {
		$unreachable  = self::unreachable_pages();
		$slug         = Login_URL::slug();
		$login_url    = Login_URL::is_enabled() ? Login_URL::url() : '';
		$permalinks   = Login_URL::has_permalinks();
		$slug_taken   = '' === $slug ? '' : self::page_with_slug( $slug );
		$privacy_page = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$rate_limit   = Rate_Limit::settings();
		$postpass     = Rate_Limit::postpass_settings();

		require PLUGIN_DIR . 'admin/views/settings-tab.php';
	}

	/**
	 * Saves the form.
	 *
	 * @return void
	 */
	public static function save(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die(
				esc_html__( 'You are not allowed to change these settings.', 'ownpremises' ),
				403
			);
		}

		check_admin_referer( self::NONCE );

		foreach ( array( Legal_Pages::OPTION_TERMS, Legal_Pages::OPTION_IMPRINT ) as $option ) {
			// A field that was not submitted is left alone. Treating it as an
			// empty selection would let a partial request silently clear a
			// setting the user never touched.
			if ( ! isset( $_POST[ $option ] ) ) {
				continue;
			}

			$value = absint( wp_unslash( $_POST[ $option ] ) );

			// Only a real page may be stored; anything else clears the field.
			if ( $value > 0 && 'page' !== get_post_type( $value ) ) {
				$value = 0;
			}

			update_option( $option, $value, false );
		}

		$refused = '';

		if ( isset( $_POST[ Login_URL::OPTION_SLUG ] ) ) {
			$slug = sanitize_title( wp_unslash( (string) $_POST[ Login_URL::OPTION_SLUG ] ) );

			// A slug already in use here is only warned about on the tab: the
			// other settings of the form must stay saveable.
			if ( '' !== $slug && Login_URL::slug() !== $slug && self::is_slug_taken( $slug ) ) {
				$refused = $slug;
			} else {
				update_option( Login_URL::OPTION_SLUG, $slug, true );
			}
		}

		if ( isset( $_POST['rate_limit'] ) && is_array( $_POST['rate_limit'] ) ) {
			$rate_limit = map_deep( wp_unslash( $_POST['rate_limit'] ), 'sanitize_text_field' );

			update_option( Rate_Limit::OPTION, Rate_Limit::sanitize( (array) $rate_limit ), true );
		}

		if ( isset( $_POST['postpass_limit'] ) && is_array( $_POST['postpass_limit'] ) ) {
			$postpass = map_deep( wp_unslash( $_POST['postpass_limit'] ), 'sanitize_text_field' );

			update_option( Rate_Limit::OPTION_POSTPASS, Rate_Limit::sanitize_postpass( (array) $postpass ), true );
		}

		if ( '' !== $refused ) {
			self::redirect_back(
				sprintf(
					/* translators: %s: the address that was entered. */
					__( 'The login address was not changed: “%s” is already used by other content or by another plugin. Everything else was saved.', 'ownpremises' ),
					$refused
				),
				'error'
			);
		}

		self::redirect_back( __( 'Settings saved.', 'ownpremises' ) );
	}

	/**
	 * Returns to the tab with a notice, and ends the request.
	 *
	 * @param string $message Notice text.
	 * @param string $type    Notice type.
	 * @return void
	 */
	private static function redirect_back( string $message, string $type = 'success' ): void {
		if ( class_exists( '\\OwnPremises\\Admin' ) ) {
			\OwnPremises\Admin::redirect_to_tab( self::TAB, $type, $message );
		}

		wp_safe_redirect( admin_url() );
		exit;
	}

	/**
	 * Returns the titles of selected pages a logged-out visitor cannot open.
	 *
	 * A published page is not automatically a public one. The sibling Content
	 * Visibility addon, for instance, defaults new content to logged-in users
	 * only, which would bounce a visitor following a login footer link right
	 * back to the login form. The integration is optional and guarded: without
	 * that addon the check simply finds nothing.
	 *
	 * @return string[] Page titles.
	 */
	private static function unreachable_pages(): array {
		$pages = array(
			(int) get_option( 'wp_page_for_privacy_policy', 0 ),
			Legal_Pages::get_page_id( Legal_Pages::OPTION_TERMS ),
			Legal_Pages::get_page_id( Legal_Pages::OPTION_IMPRINT ),
		);

		$titles = array();

		foreach ( array_filter( $pages ) as $page_id ) {
			/**
			 * Filters whether a selected legal page is reachable anonymously.
			 *
			 * @since 1.0.0
			 *
			 * @param bool $reachable True when a logged-out visitor can open it.
			 * @param int  $page_id   Page ID.
			 */
			$reachable = (bool) apply_filters(
				'ownpremises/login_legal_pages/page_is_public',
				! self::is_hidden_by_content_visibility( $page_id ),
				$page_id
			);

			if ( ! $reachable ) {
				$titles[] = (string) get_the_title( $page_id );
			}
		}

		return $titles;
	}

	/**
	 * Whether the Content Visibility addon hides a page from visitors.
	 *
	 * @param int $page_id Page ID.
	 * @return bool True when that addon is active and marks the page private.
	 */
	private static function is_hidden_by_content_visibility( int $page_id ): bool {
		$helper = 'OwnPremises\\ContentVisibility\\is_private';

		if ( ! function_exists( $helper ) ) {
			return false;
		}

		return (bool) call_user_func( $helper, $page_id );
	}

	/**
	 * Whether something on this site already answers on an address.
	 *
	 * Content, a file or directory of the WordPress root (`wp-admin`), and any
	 * rewrite rule that starts with the slug, which is how other plugins
	 * register routes of their own.
	 *
	 * @param string $slug Slug to look for.
	 * @return bool True when it is taken.
	 */
	public static function is_slug_taken( string $slug ): bool {
		global $wp_rewrite;

		if ( null !== get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) ) || file_exists( ABSPATH . $slug ) ) {
			return true;
		}

		foreach ( array_keys( (array) $wp_rewrite->wp_rewrite_rules() ) as $rule ) {
			if ( preg_match( '#^\^?' . preg_quote( $slug, '#' ) . '(?![\w-])#', (string) $rule ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns the title of a published post that already uses a slug.
	 *
	 * Such a post is unreachable while the login screen answers on that path,
	 * which is worth saying out loud rather than leaving to be discovered.
	 *
	 * @param string $slug Slug to look for.
	 * @return string Post title, or an empty string.
	 */
	private static function page_with_slug( string $slug ): string {
		$post = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );

		return $post instanceof \WP_Post ? (string) get_the_title( $post ) : '';
	}
}

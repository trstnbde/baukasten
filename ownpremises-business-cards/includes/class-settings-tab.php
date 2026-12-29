<?php
/**
 * The OwnPremises tab.
 *
 * @package OwnPremises\BusinessCards
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the overview tab on the core plugin's settings screen.
 *
 * There is nothing to configure here that is not better placed elsewhere: the
 * base belongs next to the other bases on the Permalinks screen, and every
 * other setting belongs to one card. So the tab is an overview — what the base
 * is, how many cards there are, and what is and is not available on this site.
 */
final class Settings_Tab {

	/**
	 * Tab slug.
	 */
	const TAB = 'business-cards';

	/**
	 * Capability the tab requires.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * `admin-post` action that creates the card contact form.
	 */
	const ACTION_CREATE_FORM = 'ownpremises_business_cards_create_form';

	/**
	 * `admin-post` action that writes the template over the existing form.
	 */
	const ACTION_REAPPLY_FORM = 'ownpremises_business_cards_reapply_form';

	/**
	 * Nonce action for the tab's own forms.
	 */
	const NONCE = 'ownpremises_business_cards_tab';

	/**
	 * Registers the hooks the tab needs.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION_CREATE_FORM, array( __CLASS__, 'create_form' ) );
		add_action( 'admin_post_' . self::ACTION_REAPPLY_FORM, array( __CLASS__, 'reapply_form' ) );

		add_filter(
			'plugin_action_links_' . plugin_basename( PLUGIN_FILE ),
			array( __CLASS__, 'plugin_action_links' )
		);

		if ( ! class_exists( '\OwnPremises\Addons' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'render_missing_core_notice' ) );

			return;
		}

		add_action( 'ownpremises/register_addons', array( __CLASS__, 'register_addon' ) );
	}

	/**
	 * Registers the tab with the core plugin.
	 *
	 * @return void
	 */
	public static function register_addon(): void {
		\OwnPremises\Addons::register(
			array(
				'id'          => self::TAB,
				'title'       => __( 'Business Cards', 'ownpremises-business-cards' ),
				'plugin_file' => PLUGIN_FILE,
				'capability'  => self::CAPABILITY,
				'position'    => 70,
				'render'      => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Adds a link to the card list next to Deactivate.
	 *
	 * @param mixed $links Existing action links.
	 * @return string[] Action links.
	 */
	public static function plugin_action_links( $links ): array {
		$links = array_map( 'strval', (array) $links );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'edit.php?post_type=' . Post_Type::POST_TYPE ) ),
				esc_html__( 'Cards', 'ownpremises-business-cards' )
			)
		);

		return $links;
	}

	/**
	 * Warns that the core plugin is missing.
	 *
	 * Cards keep working without it — only the overview has nowhere to go.
	 *
	 * @return void
	 */
	public static function render_missing_core_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html__(
				'Business Cards is serving cards, but its overview needs the OwnPremises - Privacy and Business Tools plugin. Cards can still be edited under Business Cards.',
				'ownpremises-business-cards'
			)
		);
	}

	/**
	 * Creates the contact form a card can embed.
	 *
	 * Not on activation. A form is content: it appears in the Contact Form 7
	 * list, it carries a mail configuration pointing at the site's admin
	 * address, and it sends email. Making one behind somebody's back the moment
	 * a plugin is switched on is not a favour. This is a button, pressed once,
	 * by somebody who read what it does.
	 *
	 * @return void
	 */
	public static function create_form(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ownpremises-business-cards' ), 403 );
		}

		check_admin_referer( self::NONCE );

		if ( ! Forms::is_available() ) {
			self::go_back(
				'error',
				__( 'Contact Form 7 is not active, so there is nothing to build the form with.', 'ownpremises-business-cards' )
			);
		}

		$existing = Forms::plugin_form_id();

		if ( 0 < $existing ) {
			self::go_back(
				'success',
				__( 'The card contact form already exists — it is listed under Contact.', 'ownpremises-business-cards' )
			);
		}

		$form_id = Forms::create();

		if ( 0 >= $form_id ) {
			self::go_back(
				'error',
				__( 'The form could not be created. Contact Form 7 refused to save it.', 'ownpremises-business-cards' )
			);
		}

		self::go_back(
			'success',
			__( 'Contact form created. Choose it on a card under Contact form.', 'ownpremises-business-cards' )
		);
	}

	/**
	 * Writes the current template over the plugin's existing form.
	 *
	 * For a form created by an earlier version. The button asks first, because
	 * whatever was edited in the form by hand is replaced; an update never does
	 * this on its own for the same reason.
	 *
	 * @return void
	 */
	public static function reapply_form(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ownpremises-business-cards' ), 403 );
		}

		check_admin_referer( self::NONCE );

		if ( ! Forms::reapply() ) {
			self::go_back(
				'error',
				__( 'The template could not be applied. Is the form still there, and is Contact Form 7 active?', 'ownpremises-business-cards' )
			);
		}

		self::go_back(
			'success',
			__( 'The template was applied to the contact form again.', 'ownpremises-business-cards' )
		);
	}

	/**
	 * Returns to the tab with a notice, and ends the request.
	 *
	 * @param string $type    Either `success` or `error`.
	 * @param string $message Notice text.
	 * @return void
	 */
	private static function go_back( string $type, string $message ): void {
		if ( class_exists( '\OwnPremises\Admin' ) ) {
			\OwnPremises\Admin::redirect_to_tab( self::TAB, $type, $message );
		}

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Post_Type::POST_TYPE ) );

		exit;
	}

	/**
	 * Prints the tab.
	 *
	 * @return void
	 */
	public static function render(): void {
		$base       = Settings::base();
		$pretty     = Settings::pretty_permalinks();
		$counts     = wp_count_posts( Post_Type::POST_TYPE );
		$published  = isset( $counts->publish ) ? (int) $counts->publish : 0;
		$drafts     = isset( $counts->draft ) ? (int) $counts->draft : 0;
		$has_cf7    = Forms::is_available();
		$form_id    = Forms::plugin_form_id();
		$site_legal = Legal_Links::has_site_source();
		$skins      = Skins::choices();

		require PLUGIN_DIR . 'admin/views/settings-tab.php';
	}
}

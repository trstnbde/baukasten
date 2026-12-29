<?php
/**
 * The addon list on the overview.
 *
 * @package OwnPremises
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Built like the Plugins screen: same columns, filters, search and bulk menu.
 *
 * Core's own `WP_Plugins_List_Table` cannot be reused, because it lists every
 * plugin of the site and links back to plugins.php. The markup of a row is
 * taken from it, so core's stylesheet applies unchanged.
 */
final class Addons_Table extends \WP_List_Table {

	/**
	 * Plural name. Core derives the nonce action of the bulk form from it.
	 */
	const PLURAL = 'ownpremises-addons';

	/**
	 * Query argument of the filter links.
	 */
	const STATUS_ARG = 'addon_status';

	/**
	 * Author of the catalog's addons, for those this site does not have.
	 */
	const AUTHOR = 'Torsten B.';

	/**
	 * Every known addon, before filter and search.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $addons;

	/**
	 * Sets up the table.
	 *
	 * @param array<string, array<string, mixed>> $addons Addons with their state on this site.
	 */
	public function __construct( array $addons ) {
		$this->addons = $addons;

		parent::__construct(
			array(
				'plural' => self::PLURAL,
				'screen' => 'settings_page_' . Admin::PAGE_SLUG,
			)
		);
	}

	/**
	 * Applies filter and search.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$status = self::current_status();
		$search = self::current_search();

		$this->_column_headers = array( $this->get_columns(), array(), array(), 'name' );

		$this->items = array_filter(
			$this->addons,
			static function ( array $addon ) use ( $status, $search ): bool {
				if ( 'all' !== $status && self::group( $addon ) !== $status ) {
					return false;
				}

				return '' === $search || false !== mb_stripos( $addon['title'] . ' ' . $addon['description'], $search );
			}
		);

		$this->set_pagination_args(
			array(
				'total_items' => count( $this->items ),
				'per_page'    => max( 1, count( $this->items ) ),
			)
		);
	}

	/**
	 * Columns of the Plugins screen.
	 *
	 * @return array<string, string> Column titles keyed by id.
	 */
	public function get_columns() {
		return array(
			'cb'          => '<input type="checkbox" />',
			'name'        => __( 'Addon', 'ownpremises' ),
			'description' => __( 'Description', 'ownpremises' ),
		);
	}

	/**
	 * Shown when a search finds nothing.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No addons found.', 'ownpremises' );
	}

	/**
	 * The filter the address asks for.
	 *
	 * @return string `all`, or one of the groups.
	 */
	public static function current_status(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET[ self::STATUS_ARG ] ) ? sanitize_key( wp_unslash( (string) $_GET[ self::STATUS_ARG ] ) ) : '';

		return in_array( $status, array( Catalog::ACTIVE, Catalog::INACTIVE, Catalog::MISSING ), true ) ? $status : 'all';
	}

	/**
	 * The search term.
	 *
	 * @return string Term, empty without a search.
	 */
	public static function current_search(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) ) : '';
	}

	/**
	 * Filter links above the list. A filter without entries is left out.
	 *
	 * @return array<string, string> Links keyed by filter.
	 */
	protected function get_views() {
		$counts = array( 'all' => count( $this->addons ) ) + array_count_values( array_map( array( __CLASS__, 'group' ), $this->addons ) );
		$labels = array(
			'all'             => __( 'All', 'ownpremises' ),
			Catalog::ACTIVE   => __( 'Active', 'ownpremises' ),
			Catalog::INACTIVE => __( 'Inactive', 'ownpremises' ),
			Catalog::MISSING  => __( 'Not installed', 'ownpremises' ),
		);
		$links  = array();

		foreach ( $labels as $status => $label ) {
			if ( empty( $counts[ $status ] ) ) {
				continue;
			}

			$links[ $status ] = array(
				'url'     => 'all' === $status ? Admin::page_url() : add_query_arg( self::STATUS_ARG, $status, Admin::page_url() ),
				'label'   => sprintf( '%s <span class="count">(%s)</span>', esc_html( $label ), esc_html( number_format_i18n( $counts[ $status ] ) ) ),
				'current' => self::current_status() === $status,
			);
		}

		return $this->get_views_links( $links );
	}

	/**
	 * Bulk menu.
	 *
	 * @return array<string, string> Labels keyed by action.
	 */
	protected function get_bulk_actions() {
		$status  = self::current_status();
		$actions = array();

		if ( Catalog::MISSING === $status || ! current_user_can( 'activate_plugins' ) ) {
			return $actions;
		}

		if ( Catalog::ACTIVE !== $status ) {
			$actions[ Addon_Actions::ACTIVATE ] = __( 'Activate', 'ownpremises' );
		}

		if ( Catalog::INACTIVE !== $status ) {
			$actions[ Addon_Actions::DEACTIVATE ] = __( 'Deactivate', 'ownpremises' );
		}

		if ( Catalog::ACTIVE !== $status && ! is_multisite() && current_user_can( 'delete_plugins' ) ) {
			$actions[ Addon_Actions::DELETE ] = __( 'Delete', 'ownpremises' );
		}

		return $actions;
	}

	/**
	 * Classes that make core's stylesheet treat this as the plugin list.
	 *
	 * @return string[] Class names.
	 */
	protected function get_table_classes() {
		return array( 'widefat', 'plugins', 'ownpremises-addons' );
	}

	/**
	 * Column that stays visible on a narrow screen.
	 *
	 * @return string Column id.
	 */
	protected function get_primary_column_name() {
		return 'name';
	}

	/**
	 * Prints one addon.
	 *
	 * @param array<string, mixed> $item Addon.
	 * @return void
	 */
	public function single_row( $item ) {
		$group   = self::group( $item );
		$classes = Catalog::ACTIVE === $group ? 'active' : 'inactive';

		if ( Catalog::MISSING === $group ) {
			$classes .= ' ownpremises-addon-missing';
		}

		$title    = (string) $item['title'];
		$requires = Catalog::INACTIVE === $group ? Addon_Actions::missing_requirements( (string) $item['file'] ) : array();
		?>
		<tr class="<?php echo esc_attr( $classes ); ?>">
			<th scope="row" class="check-column"><?php $this->print_checkbox( $item ); ?></th>
			<td class="plugin-title column-primary">
				<strong><?php echo esc_html( $title ); ?></strong>
				<?php echo $this->row_actions( self::actions( $item, $requires ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped in `actions()`. ?>
			</td>
			<td class="column-description desc">
				<div class="plugin-description">
					<p><?php echo esc_html( (string) $item['description'] ); ?></p>
				</div>
				<div class="<?php echo esc_attr( $classes ); ?> second plugin-version-author-uri">
					<?php echo wp_kses( implode( ' | ', self::meta( $item ) ), array( 'a' => array( 'href' => array(), 'aria-label' => array() ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound ?>
				</div>
				<?php if ( array() !== $requires ) : ?>
					<div class="requires">
						<p>
							<?php
							/* translators: %s: comma separated plugin names. */
							echo esc_html( sprintf( __( 'Cannot be activated yet. Install and activate first: %s', 'ownpremises' ), implode( ', ', $requires ) ) );
							?>
						</p>
					</div>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Links under the name of an addon.
	 *
	 * @param array<string, mixed> $addon    Addon.
	 * @param string[]             $requires Plugins it needs that are not active.
	 * @return array<string, string> Escaped links keyed by class name.
	 */
	public static function actions( array $addon, array $requires = array() ): array {
		$id      = (string) $addon['id'];
		$title   = (string) $addon['title'];
		$status  = (string) $addon['status'];
		$actions = array();

		if ( Catalog::MISSING === $status ) {
			/* translators: %s: addon name. */
			return array( 'github' => self::link( Catalog::github_url( $addon ), __( 'View on GitHub', 'ownpremises' ), sprintf( __( 'View %s on GitHub', 'ownpremises' ), $title ) ) );
		}

		if ( $addon['has_tab'] ) {
			/* translators: %s: addon name. */
			$actions['settings'] = self::link( Admin::page_url( $id ), __( 'Settings', 'ownpremises' ), sprintf( __( 'Settings of %s', 'ownpremises' ), $title ) );
		}

		// Part of this plugin, or an addon of somebody else.
		if ( '' === $addon['file'] ) {
			return $actions;
		}

		if ( Catalog::ACTIVE === $status && '' === Addon_Actions::refusal( Addon_Actions::DEACTIVATE, $addon ) ) {
			/* translators: %s: addon name. */
			$actions['deactivate'] = self::link( Addon_Actions::url( Addon_Actions::DEACTIVATE, $id ), __( 'Deactivate', 'ownpremises' ), sprintf( __( 'Deactivate %s', 'ownpremises' ), $title ) );
		}

		if ( Catalog::INACTIVE === $status && array() === $requires && '' === Addon_Actions::refusal( Addon_Actions::ACTIVATE, $addon ) ) {
			/* translators: %s: addon name. */
			$actions['activate'] = self::link( Addon_Actions::url( Addon_Actions::ACTIVATE, $id ), __( 'Activate', 'ownpremises' ), sprintf( __( 'Activate %s', 'ownpremises' ), $title ) );
		}

		if ( Catalog::INACTIVE === $status && '' === Addon_Actions::refusal( Addon_Actions::DELETE, $addon ) ) {
			/* translators: %s: addon name. */
			$actions['delete'] = self::link( Addon_Actions::url( Addon_Actions::DELETE, $id ), __( 'Delete', 'ownpremises' ), sprintf( __( 'Delete %s', 'ownpremises' ), $title ) );
		}

		return $actions;
	}

	/**
	 * The filter an addon belongs to. What is built in counts as active.
	 *
	 * @param array<string, mixed> $addon Addon.
	 * @return string `active`, `inactive` or `missing`.
	 */
	private static function group( array $addon ): string {
		return Catalog::BUILT_IN === $addon['status'] ? Catalog::ACTIVE : (string) $addon['status'];
	}

	/**
	 * Prints the checkbox of an addon that can be switched or deleted here.
	 *
	 * @param array<string, mixed> $addon Addon.
	 * @return void
	 */
	private function print_checkbox( array $addon ): void {
		if ( '' === $addon['file'] || Catalog::MISSING === $addon['status'] || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$field = 'checkbox_' . $addon['id'];

		printf(
			'<label class="label-covers-full-cell" for="%1$s"><span class="screen-reader-text">%2$s</span></label><input type="checkbox" name="checked[]" value="%3$s" id="%1$s" />',
			esc_attr( $field ),
			/* translators: %s: addon name. */
			esc_html( sprintf( __( 'Select %s', 'ownpremises' ), (string) $addon['title'] ) ),
			esc_attr( (string) $addon['id'] )
		);
	}

	/**
	 * The line under the description: version, author, where the source is.
	 *
	 * @param array<string, mixed> $addon Addon.
	 * @return string[] Escaped parts.
	 */
	private static function meta( array $addon ): array {
		$parts = array();

		if ( '' !== (string) $addon['version'] ) {
			/* translators: %s: addon version number. */
			$parts[] = esc_html( sprintf( __( 'Version %s', 'ownpremises' ), (string) $addon['version'] ) );
		}

		if ( Catalog::BUILT_IN === $addon['status'] ) {
			$parts[] = esc_html__( 'Included', 'ownpremises' );
		} elseif ( Catalog::MISSING === $addon['status'] ) {
			$parts[] = esc_html__( 'Not installed', 'ownpremises' );
		}

		if ( '' !== (string) $addon['slug'] ) {
			/* translators: %s: author name. */
			$parts[] = esc_html( sprintf( __( 'By %s', 'ownpremises' ), self::AUTHOR ) );

			if ( Catalog::MISSING !== $addon['status'] ) {
				/* translators: %s: addon name. */
				$parts[] = self::link( Catalog::github_url( $addon ), __( 'View on GitHub', 'ownpremises' ), sprintf( __( 'View %s on GitHub', 'ownpremises' ), (string) $addon['title'] ) );
			}
		}

		return $parts;
	}

	/**
	 * Builds a link.
	 *
	 * @param string $url   Address.
	 * @param string $text  Visible text.
	 * @param string $label Text for screen readers, naming the addon.
	 * @return string Escaped markup.
	 */
	private static function link( string $url, string $text, string $label ): string {
		return sprintf( '<a href="%s" aria-label="%s">%s</a>', esc_url( $url ), esc_attr( $label ), esc_html( $text ) );
	}
}

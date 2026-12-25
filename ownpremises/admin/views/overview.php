<?php
/**
 * Overview tab.
 *
 * @package Baukasten
 *
 * @var Addons_Table $table Every known addon, with its state on this site.
 */

namespace Baukasten;

defined( 'ABSPATH' ) || exit;

$baukasten_status = Addons_Table::current_status();

?>
<p class="baukasten-intro">
	<?php
	esc_html_e(
		'Consent Blocking Engine, Content Visibility and Login Legal Pages are part of this plugin and always on; nothing that changes the whole site is on until you switch it on. The rows called Addon are separate plugins that you activate, deactivate and delete here. Those you do not have are greyed out and link to their page on GitHub.',
		'ownpremises'
	);
	?>
</p>

<?php $table->views(); ?>

<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>" class="search-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( Admin::PAGE_SLUG ); ?>" />
	<?php if ( 'all' !== $baukasten_status ) : ?>
		<input type="hidden" name="<?php echo esc_attr( Addons_Table::STATUS_ARG ); ?>" value="<?php echo esc_attr( $baukasten_status ); ?>" />
	<?php endif; ?>
	<?php $table->search_box( __( 'Search addons', 'ownpremises' ), 'baukasten-addon' ); ?>
</form>

<form method="post" action="<?php echo esc_url( Admin::page_url() ); ?>">
	<?php $table->display(); ?>
</form>

<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
	<p class="description baukasten-addons-hint">
		<?php
		echo wp_kses(
			sprintf(
				/* translators: %s: link to the installed plugins screen. */
				__( 'Updates for the addons are on the <a href="%s">Plugins</a> screen, like those of any other plugin.', 'ownpremises' ),
				esc_url( admin_url( 'plugins.php' ) )
			),
			array( 'a' => array( 'href' => array() ) )
		);
		?>
	</p>
<?php endif; ?>

<?php
/**
 * Asks before addons are deleted together with their data.
 *
 * @package OwnPremises
 *
 * @var array<string, array<string, mixed>> $addons Addons about to be deleted.
 */

namespace OwnPremises;

defined( 'ABSPATH' ) || exit;

?>
<h2><?php esc_html_e( 'Delete addons', 'ownpremises' ); ?></h2>

<p><?php esc_html_e( 'You are about to delete these addons and everything they stored: settings, tables, uploads and, where an addon has its own content type, its entries.', 'ownpremises' ); ?></p>

<ul class="ul-disc">
	<?php foreach ( $addons as $ownpremises_addon ) : ?>
		<li><strong><?php echo esc_html( (string) $ownpremises_addon['title'] ); ?></strong></li>
	<?php endforeach; ?>
</ul>

<?php if ( array() !== Addon_Actions::refused() ) : ?>
	<div class="notice notice-warning inline">
		<p><?php echo esc_html( implode( ' ', Addon_Actions::refused() ) ); ?></p>
	</div>
<?php endif; ?>

<p><?php esc_html_e( 'This cannot be undone. If you only want to switch an addon off, leave it deactivated: its data stays.', 'ownpremises' ); ?></p>

<form method="post" action="<?php echo esc_url( Admin::page_url() ); ?>">
	<input type="hidden" name="action" value="<?php echo esc_attr( Addon_Actions::DELETE ); ?>" />
	<input type="hidden" name="confirm" value="1" />
	<?php foreach ( array_keys( $addons ) as $ownpremises_id ) : ?>
		<input type="hidden" name="checked[]" value="<?php echo esc_attr( (string) $ownpremises_id ); ?>" />
	<?php endforeach; ?>
	<?php wp_nonce_field( Addon_Actions::BULK_NONCE ); ?>
	<p class="submit">
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Yes, delete addons and data', 'ownpremises' ); ?></button>
		<a class="button" href="<?php echo esc_url( Admin::page_url() ); ?>"><?php esc_html_e( 'No, back to the list', 'ownpremises' ); ?></a>
	</p>
</form>

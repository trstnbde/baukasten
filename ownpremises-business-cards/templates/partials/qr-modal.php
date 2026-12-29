<?php
/**
 * The QR dialog.
 *
 * The code itself is drawn in the browser from the bundled encoder, so that
 * looking at a card never tells a QR service that somebody did.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var \WP_Post $ownpremises_bc_post The card post.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_url = (string) get_permalink( $ownpremises_bc_post );

?>
<dialog id="opbc-qr" class="opbc-qr" aria-label="<?php esc_attr_e( 'This card as a QR code', 'ownpremises-business-cards' ); ?>">
	<div class="opbc-qr__inner">
		<button type="button" class="opbc-qr__close" data-opbc-qr-close>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
			echo Icons::get( 'close' );
			?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close', 'ownpremises-business-cards' ); ?></span>
		</button>

		<div class="opbc-qr__code" data-opbc-qr-canvas data-url="<?php echo esc_attr( $ownpremises_bc_url ); ?>"></div>

		<p class="opbc-qr__url"><?php echo esc_html( $ownpremises_bc_url ); ?></p>
	</div>
</dialog>

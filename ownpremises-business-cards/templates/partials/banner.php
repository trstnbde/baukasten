<?php
/**
 * The banner, and the two buttons that sit on it.
 *
 * The buttons live here rather than in a toolbar of their own: all three designs
 * put them in the banner's top corner, and their colours are hard-coded on
 * purpose — they sit on an arbitrary photograph, and a themed token would make
 * them vanish against a light one.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_banner = isset( $ownpremises_bc_card['banner_image_id'] )
	? wp_get_attachment_image(
		(int) $ownpremises_bc_card['banner_image_id'],
		'large',
		false,
		array(
			'class'    => 'opbc-banner__image',
			'alt'      => '',
			'loading'  => 'eager',
			'decoding' => 'sync',
		)
	)
	: '';

$ownpremises_bc_tools = Fields::has_any( $ownpremises_bc_card, array( 'show_theme_toggle', 'show_qr_modal' ) );

if ( '' === $ownpremises_bc_banner && ! $ownpremises_bc_tools ) {
	return;
}

?>
<div class="opbc-banner<?php echo '' === $ownpremises_bc_banner ? ' opbc-banner--empty' : ''; ?>">
	<?php if ( '' !== $ownpremises_bc_banner ) : ?>
		<div class="opbc-media opbc-banner__media">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output.
			echo $ownpremises_bc_banner;
			?>
		</div>
	<?php endif; ?>

	<?php if ( $ownpremises_bc_tools ) : ?>
		<div class="opbc-tools">
			<?php if ( isset( $ownpremises_bc_card['show_qr_modal'] ) ) : ?>
				<button type="button" class="opbc-tools__button" data-opbc-qr-open="opbc-qr">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
					echo Icons::get( 'qr' );
					?>
					<span class="screen-reader-text"><?php esc_html_e( 'Show this card as a QR code', 'ownpremises-business-cards' ); ?></span>
				</button>
			<?php endif; ?>

			<?php if ( isset( $ownpremises_bc_card['show_theme_toggle'] ) ) : ?>
				<button type="button" class="opbc-tools__button" data-opbc-theme-toggle aria-pressed="false">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
					echo Icons::get( 'sun' );
					?>
					<span class="screen-reader-text"><?php esc_html_e( 'Switch between light and dark', 'ownpremises-business-cards' ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

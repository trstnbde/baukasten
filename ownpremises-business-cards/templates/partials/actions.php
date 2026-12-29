<?php
/**
 * Save the contact, and put it in a wallet.
 *
 * The three ways to take the card away, in one row: a vCard every phone
 * understands, an Apple Wallet pass this site serves itself, and a Google Wallet
 * token this site turns into a save button.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var \WP_Post             $ownpremises_bc_post The card post.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_has_pass = Pass::available( $ownpremises_bc_card );

if ( ! isset( $ownpremises_bc_card['enable_vcf'] ) && ! $ownpremises_bc_has_pass && ! isset( $ownpremises_bc_card['wallet_google_jwt'] ) ) {
	return;
}

?>
<div class="opbc-actions">
	<?php if ( isset( $ownpremises_bc_card['enable_vcf'] ) ) : ?>
		<a class="opbc-button opbc-button--primary" href="<?php echo esc_url( VCard::url( $ownpremises_bc_post->ID ) ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
			echo Icons::get( 'contact' );
			?>
			<span><?php esc_html_e( 'Save contact (.vcf)', 'ownpremises-business-cards' ); ?></span>
		</a>
	<?php endif; ?>

	<?php if ( $ownpremises_bc_has_pass ) : ?>
		<a class="opbc-button opbc-button--secondary" href="<?php echo esc_url( Pass::url( $ownpremises_bc_post->ID ) ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
			echo Icons::get( 'wallet' );
			?>
			<span><?php esc_html_e( 'Apple Wallet', 'ownpremises-business-cards' ); ?></span>
		</a>
	<?php endif; ?>

	<?php if ( isset( $ownpremises_bc_card['wallet_google_jwt'] ) ) : ?>
		<?php
		/*
		 * The address is built here, from the stored token, rather than kept as
		 * a link somebody pasted. Nothing reaches Google until this is tapped:
		 * no script, no image, no button asset fetched from their servers.
		 */
		$ownpremises_bc_google = 'https://pay.google.com/gp/v/save/' . (string) $ownpremises_bc_card['wallet_google_jwt'];
		?>
		<a class="opbc-button opbc-button--secondary" href="<?php echo esc_url( $ownpremises_bc_google ); ?>" rel="noopener">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
			echo Icons::get( 'wallet' );
			?>
			<span><?php esc_html_e( 'Google Wallet', 'ownpremises-business-cards' ); ?></span>
		</a>
	<?php endif; ?>
</div>

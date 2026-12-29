<?php
/**
 * The full contact list: label on the left, value on the right.
 *
 * Addresses and numbers go through `Obfuscate`, so the page carries no literal
 * copy of either — see that class for what this does and does not achieve.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_rows = array(
	'email'           => array( __( 'Email', 'ownpremises-business-cards' ), 'mailto' ),
	'email_2'         => array( __( 'Email 2', 'ownpremises-business-cards' ), 'mailto' ),
	'phone'           => array( __( 'Phone', 'ownpremises-business-cards' ), 'tel' ),
	'mobile'          => array( __( 'Mobile', 'ownpremises-business-cards' ), 'tel' ),
	// A name, not a way to get in touch, so it is the one row without a link.
	'assistant'       => array( __( 'Assistant', 'ownpremises-business-cards' ), 'text' ),
	'assistant_phone' => array( __( 'Assistant\'s phone', 'ownpremises-business-cards' ), 'tel' ),
	'contact_website' => array( __( 'Website', 'ownpremises-business-cards' ), 'url' ),
);

$ownpremises_bc_any = Fields::has_any( $ownpremises_bc_card, array_keys( $ownpremises_bc_rows ) )
	|| Fields::has_any( $ownpremises_bc_card, array( 'contact_address', 'what3words_link' ) );

if ( ! $ownpremises_bc_any ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'contact', __( 'My details', 'ownpremises-business-cards' ) );

?>
<dl class="opbc-contact__list">
	<?php foreach ( $ownpremises_bc_rows as $ownpremises_bc_key => $ownpremises_bc_row ) : ?>
		<?php if ( isset( $ownpremises_bc_card[ $ownpremises_bc_key ] ) ) : ?>
			<?php
			$ownpremises_bc_value = (string) $ownpremises_bc_card[ $ownpremises_bc_key ];

			if ( 'text' === $ownpremises_bc_row[1] ) {
				$ownpremises_bc_href = '';
				$ownpremises_bc_text = esc_html( $ownpremises_bc_value );
			} elseif ( 'tel' === $ownpremises_bc_row[1] ) {
				$ownpremises_bc_href = Obfuscate::tel( $ownpremises_bc_value );
				$ownpremises_bc_text = Obfuscate::html( $ownpremises_bc_value );
			} elseif ( 'mailto' === $ownpremises_bc_row[1] ) {
				$ownpremises_bc_href = Obfuscate::mailto( $ownpremises_bc_value );
				$ownpremises_bc_text = Obfuscate::html( $ownpremises_bc_value );
			} else {
				$ownpremises_bc_href = esc_url( $ownpremises_bc_value );
				$ownpremises_bc_text = esc_html( $ownpremises_bc_value );
			}
			?>
			<div class="opbc-contact__row">
				<dt class="opbc-contact__label"><?php echo esc_html( (string) $ownpremises_bc_row[0] ); ?></dt>
				<dd class="opbc-contact__value">
					<?php /* Both sides are already escaped, or entity-encoded past the point of having anything to escape. */ ?>
					<?php if ( '' === $ownpremises_bc_href ) : ?>
						<?php echo $ownpremises_bc_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_html() above. ?>
					<?php else : ?>
						<a href="<?php echo $ownpremises_bc_href; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- an escaped URL, or a fully entity-encoded one; see Obfuscate. ?>">
							<?php echo $ownpremises_bc_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above. ?>
						</a>
					<?php endif; ?>
				</dd>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>

	<?php if ( isset( $ownpremises_bc_card['what3words_link'] ) ) : ?>
		<?php
		/*
		 * what3words writes an address as ///three.little.words, and the three
		 * slashes are part of how it is read — they are the mark, in their own
		 * red. The stored value is the full link, so the words are taken off the
		 * end of it; anything that does not look like an address is shown as the
		 * plain link rather than dressed up as one.
		 */
		$ownpremises_bc_w3w   = (string) $ownpremises_bc_card['what3words_link'];
		$ownpremises_bc_path  = trim( (string) wp_parse_url( $ownpremises_bc_w3w, PHP_URL_PATH ), '/' );
		$ownpremises_bc_words = preg_match( '/^[^\/]+\.[^\/]+\.[^\/]+$/u', $ownpremises_bc_path ) ? $ownpremises_bc_path : '';
		?>
		<div class="opbc-contact__row">
			<dt class="opbc-contact__label"><?php esc_html_e( 'what3words', 'ownpremises-business-cards' ); ?></dt>
			<dd class="opbc-contact__value">
				<a href="<?php echo esc_url( $ownpremises_bc_w3w ); ?>" rel="noopener">
					<?php if ( '' !== $ownpremises_bc_words ) : ?>
						<span class="opbc-w3w"><span class="opbc-w3w__mark" aria-hidden="true">///</span><?php echo esc_html( $ownpremises_bc_words ); ?></span>
					<?php else : ?>
						<?php echo esc_html( $ownpremises_bc_w3w ); ?>
					<?php endif; ?>
				</a>
			</dd>
		</div>
	<?php endif; ?>

	<?php if ( isset( $ownpremises_bc_card['contact_address'] ) ) : ?>
		<div class="opbc-contact__row">
			<dt class="opbc-contact__label"><?php esc_html_e( 'Address', 'ownpremises-business-cards' ); ?></dt>
			<dd class="opbc-contact__value">
				<address><?php echo nl2br( esc_html( (string) $ownpremises_bc_card['contact_address'] ) ); ?></address>
			</dd>
		</div>
	<?php endif; ?>
</dl>
<?php

Skins::close_section();

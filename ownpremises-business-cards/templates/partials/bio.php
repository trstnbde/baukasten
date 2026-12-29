<?php
/**
 * The biography.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

if ( ! isset( $ownpremises_bc_card['bio_text'] ) ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'bio', __( 'About', 'ownpremises-business-cards' ) );

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- run through wp_kses_post() on the way in and again on the way out.
echo wpautop( wp_kses_post( (string) $ownpremises_bc_card['bio_text'] ) );

Skins::close_section();

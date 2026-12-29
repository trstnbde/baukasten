<?php
/**
 * The contact form.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

if ( ! isset( $ownpremises_bc_card['cf7_form_id'] ) ) {
	return;
}

$ownpremises_bc_form = Forms::render( (int) $ownpremises_bc_card['cf7_form_id'] );

if ( '' === $ownpremises_bc_form ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'form', __( 'Contact me', 'ownpremises-business-cards' ) );

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output, escaped by the form plugin.
echo $ownpremises_bc_form;

/*
 * Said where it happens, and only when it does: Turnstile is held back until
 * the form is used, and that is exactly the moment a third party gets involved.
 * No widget in the form, or Turnstile not deferred, and there is nothing to say.
 */
if ( str_contains( $ownpremises_bc_form, 'cf-turnstile' ) && wp_script_is( Forms::LOADER_HANDLE, 'enqueued' ) ) {
	printf(
		'<p class="opbc-form__notice">%s</p>',
		esc_html__( 'Spam protection by Cloudflare Turnstile is only loaded once you tick the consent box.', 'ownpremises-business-cards' )
	);
}

Skins::close_section();

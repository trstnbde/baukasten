<?php
/**
 * The four primary actions, as a grid of tiles.
 *
 * These are not fields of their own. They are the contact details the card
 * already carries, promoted to buttons — the first number, the first mobile,
 * the first address, the website. Two places to type the same telephone number
 * is two places for it to go out of date, and the one that gets forgotten is
 * always the one at the top of the card.
 *
 * WhatsApp comes off the mobile number because WhatsApp is a mobile service:
 * offering it for a desk line would produce a button that goes nowhere.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

/**
 * The first of several fields that has anything in it.
 *
 * @param array<string, mixed> $card Loaded card fields.
 * @param string[]             $keys Field keys, best first.
 * @return string The value, or an empty string.
 */
$ownpremises_bc_first = static function ( array $card, array $keys ): string {
	foreach ( $keys as $key ) {
		if ( isset( $card[ $key ] ) && '' !== (string) $card[ $key ] ) {
			return (string) $card[ $key ];
		}
	}

	return '';
};

// The assistant's number is deliberately not a fallback for Call: a button
// labelled "Call" on somebody's card should ring that somebody.
$ownpremises_bc_phone   = $ownpremises_bc_first( $ownpremises_bc_card, array( 'phone', 'mobile' ) );
$ownpremises_bc_mobile  = $ownpremises_bc_first( $ownpremises_bc_card, array( 'mobile' ) );
$ownpremises_bc_email   = $ownpremises_bc_first( $ownpremises_bc_card, array( 'email', 'email_2' ) );
$ownpremises_bc_website = $ownpremises_bc_first( $ownpremises_bc_card, array( 'contact_website' ) );

$ownpremises_bc_actions = array();

if ( '' !== $ownpremises_bc_phone ) {
	$ownpremises_bc_actions[] = array(
		'href'  => Obfuscate::tel( $ownpremises_bc_phone ),
		'icon'  => 'phone',
		'label' => __( 'Call', 'ownpremises-business-cards' ),
	);
}

if ( '' !== $ownpremises_bc_email ) {
	$ownpremises_bc_actions[] = array(
		'href'  => Obfuscate::mailto( $ownpremises_bc_email ),
		'icon'  => 'mail',
		'label' => __( 'Email', 'ownpremises-business-cards' ),
	);
}

if ( '' !== $ownpremises_bc_mobile ) {
	$ownpremises_bc_actions[] = array(
		'href'  => 'https://wa.me/' . Obfuscate::html( ltrim( (string) preg_replace( '/[^0-9+]/', '', $ownpremises_bc_mobile ), '+' ) ),
		'icon'  => 'chat',
		'label' => __( 'WhatsApp', 'ownpremises-business-cards' ),
	);
}

if ( '' !== $ownpremises_bc_website ) {
	$ownpremises_bc_actions[] = array(
		'href'  => esc_url( $ownpremises_bc_website ),
		'icon'  => 'globe',
		'label' => __( 'Website', 'ownpremises-business-cards' ),
	);
}

if ( array() === $ownpremises_bc_actions ) {
	return;
}

?>
<nav class="opbc-quick" aria-label="<?php esc_attr_e( 'Quick actions', 'ownpremises-business-cards' ); ?>">
	<ul class="opbc-quick__list">
		<?php foreach ( $ownpremises_bc_actions as $ownpremises_bc_action ) : ?>
			<li class="opbc-quick__item">
				<?php
				/*
				 * The href is printed as it stands. It is either the output of
				 * esc_url(), or a string of character references with no literal
				 * character left in it to escape.
				 */
				?>
				<a class="opbc-quick__link" href="<?php echo $ownpremises_bc_action['href']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already an escaped URL or a fully entity-encoded one; see Obfuscate. ?>">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
					echo Icons::get( (string) $ownpremises_bc_action['icon'] );
					?>
					<span><?php echo esc_html( (string) $ownpremises_bc_action['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>

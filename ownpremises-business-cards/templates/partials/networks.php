<?php
/**
 * Profiles elsewhere.
 *
 * A section of its own, apart from the card's free links: a network is
 * somewhere the reader may already be, recognised by its logo, while a free
 * link is somewhere they have never been and needs its label read. Mixing the
 * two in one run of buttons made both harder to scan.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_networks = array(
	'network_linkedin'  => 'LinkedIn',
	'network_xing'      => 'Xing',
	'network_github'    => 'GitHub',
	'network_mastodon'  => 'Mastodon',
	'network_facebook'  => 'Facebook',
	'network_instagram' => 'Instagram',
	'network_threads'   => 'Threads',
	'network_discord'   => 'Discord',
	'network_signal'    => 'Signal',
);

$ownpremises_bc_links = array();

foreach ( $ownpremises_bc_networks as $ownpremises_bc_key => $ownpremises_bc_name ) {
	if ( isset( $ownpremises_bc_card[ $ownpremises_bc_key ] ) ) {
		$ownpremises_bc_links[] = array(
			'url'   => (string) $ownpremises_bc_card[ $ownpremises_bc_key ],
			'label' => $ownpremises_bc_name,
			'key'   => $ownpremises_bc_key,
		);
	}
}

if ( array() === $ownpremises_bc_links ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'networks', __( 'My networks', 'ownpremises-business-cards' ) );

?>
<ul class="opbc-networks__list">
	<?php foreach ( $ownpremises_bc_links as $ownpremises_bc_link ) : ?>
		<li>
			<a class="opbc-button opbc-button--secondary opbc-button--block" href="<?php echo esc_url( (string) $ownpremises_bc_link['url'] ); ?>" rel="me noopener">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
				echo Icons::brand( (string) $ownpremises_bc_link['key'] );
				?>
				<span><?php echo esc_html( (string) $ownpremises_bc_link['label'] ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
<?php

Skins::close_section();

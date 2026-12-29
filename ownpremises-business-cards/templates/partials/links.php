<?php
/**
 * The card's own links.
 *
 * Three free slots, each a label and an address. A slot without a label shows
 * the address's host, which is at least an honest description of where the
 * button goes.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_links = array();

foreach ( array( 1, 2, 3 ) as $ownpremises_bc_index ) {
	$ownpremises_bc_url = (string) ( $ownpremises_bc_card[ 'custom_link_' . $ownpremises_bc_index . '_url' ] ?? '' );

	if ( '' === $ownpremises_bc_url ) {
		continue;
	}

	$ownpremises_bc_label = (string) ( $ownpremises_bc_card[ 'custom_link_' . $ownpremises_bc_index . '_label' ] ?? '' );

	if ( '' === $ownpremises_bc_label ) {
		$ownpremises_bc_label = (string) wp_parse_url( $ownpremises_bc_url, PHP_URL_HOST );
	}

	$ownpremises_bc_links[] = array(
		'url'   => $ownpremises_bc_url,
		'label' => $ownpremises_bc_label,
	);
}

if ( array() === $ownpremises_bc_links ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'links', __( 'My links', 'ownpremises-business-cards' ) );

?>
<ul class="opbc-links__list">
	<?php foreach ( $ownpremises_bc_links as $ownpremises_bc_link ) : ?>
		<li>
			<a class="opbc-button opbc-button--secondary opbc-button--block" href="<?php echo esc_url( (string) $ownpremises_bc_link['url'] ); ?>" rel="me noopener">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
				echo Icons::get( 'link' );
				?>
				<span><?php echo esc_html( (string) $ownpremises_bc_link['label'] ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
<?php

Skins::close_section();

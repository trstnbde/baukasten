<?php
/**
 * Files attached to a card.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var array<string, mixed> $ownpremises_bc_skin The design being rendered.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_downloads = array();

foreach ( array( 1, 2, 3 ) as $ownpremises_bc_index ) {
	$ownpremises_bc_file_id = (int) ( $ownpremises_bc_card[ 'download_' . $ownpremises_bc_index . '_file_id' ] ?? 0 );

	if ( 0 >= $ownpremises_bc_file_id ) {
		continue;
	}

	$ownpremises_bc_url = wp_get_attachment_url( $ownpremises_bc_file_id );

	if ( ! is_string( $ownpremises_bc_url ) || '' === $ownpremises_bc_url ) {
		continue;
	}

	$ownpremises_bc_label = (string) ( $ownpremises_bc_card[ 'download_' . $ownpremises_bc_index . '_label' ] ?? '' );
	$ownpremises_bc_path  = get_attached_file( $ownpremises_bc_file_id );
	$ownpremises_bc_meta  = array();

	$ownpremises_bc_type = strtoupper( (string) pathinfo( $ownpremises_bc_url, PATHINFO_EXTENSION ) );

	if ( '' !== $ownpremises_bc_type ) {
		$ownpremises_bc_meta[] = $ownpremises_bc_type;
	}

	if ( is_string( $ownpremises_bc_path ) && is_readable( $ownpremises_bc_path ) ) {
		$ownpremises_bc_meta[] = size_format( (int) filesize( $ownpremises_bc_path ), 1 );
	}

	$ownpremises_bc_downloads[] = array(
		'url'   => $ownpremises_bc_url,
		'label' => '' !== $ownpremises_bc_label ? $ownpremises_bc_label : (string) get_the_title( $ownpremises_bc_file_id ),
		'meta'  => implode( ' · ', $ownpremises_bc_meta ),
	);
}

if ( array() === $ownpremises_bc_downloads ) {
	return;
}

Skins::open_section( $ownpremises_bc_skin, 'downloads', __( 'My downloads', 'ownpremises-business-cards' ) );

?>
<ul class="opbc-downloads__list">
	<?php foreach ( $ownpremises_bc_downloads as $ownpremises_bc_download ) : ?>
		<li>
			<a class="opbc-button opbc-button--secondary opbc-button--block opbc-button--spread" href="<?php echo esc_url( (string) $ownpremises_bc_download['url'] ); ?>" download>
				<span class="opbc-downloads__name">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from a fixed table in Icons.
					echo Icons::get( 'download' );
					?>
					<span><?php echo esc_html( (string) $ownpremises_bc_download['label'] ); ?></span>
				</span>
				<?php if ( '' !== $ownpremises_bc_download['meta'] ) : ?>
					<span class="opbc-tag"><?php echo esc_html( (string) $ownpremises_bc_download['meta'] ); ?></span>
				<?php endif; ?>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
<?php

Skins::close_section();

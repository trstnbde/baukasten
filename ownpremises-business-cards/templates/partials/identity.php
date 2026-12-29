<?php
/**
 * Who the card is for.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 * @var \WP_Post             $ownpremises_bc_post The card post.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_name = trim(
	implode(
		' ',
		array_filter(
			array(
				(string) ( $ownpremises_bc_card['salutation'] ?? '' ),
				(string) ( $ownpremises_bc_card['academic_title'] ?? '' ),
				(string) ( $ownpremises_bc_card['first_name'] ?? '' ),
				(string) ( $ownpremises_bc_card['last_name'] ?? '' ),
			)
		)
	)
);

$ownpremises_bc_avatar = isset( $ownpremises_bc_card['avatar_image_id'] )
	? wp_get_attachment_image(
		(int) $ownpremises_bc_card['avatar_image_id'],
		'medium',
		false,
		array(
			'class'    => 'opbc-avatar__image',
			'alt'      => '',
			'loading'  => 'eager',
			'decoding' => 'sync',
		)
	)
	: '';

?>
<?php if ( '' !== $ownpremises_bc_avatar ) : ?>
	<div class="opbc-avatar opbc-media">
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapes its own output.
		echo $ownpremises_bc_avatar;
		?>
	</div>
<?php endif; ?>

<header class="opbc-identity">
	<h1 class="opbc-identity__name">
		<?php echo esc_html( '' !== $ownpremises_bc_name ? $ownpremises_bc_name : (string) get_the_title( $ownpremises_bc_post ) ); ?>
	</h1>

	<?php if ( isset( $ownpremises_bc_card['position'] ) ) : ?>
		<p class="opbc-identity__position"><?php echo esc_html( (string) $ownpremises_bc_card['position'] ); ?></p>
	<?php endif; ?>

	<?php if ( isset( $ownpremises_bc_card['company'] ) ) : ?>
		<p class="opbc-identity__company"><?php echo esc_html( (string) $ownpremises_bc_card['company'] ); ?></p>
	<?php endif; ?>
</header>

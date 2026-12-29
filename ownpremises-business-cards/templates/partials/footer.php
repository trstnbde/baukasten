<?php
/**
 * The legal links at the foot of every card.
 *
 * Where they come from is Legal_Links' business, not this file's: a site running
 * Login Legal Pages has already said where its imprint is.
 *
 * @package OwnPremises\BusinessCards
 *
 * @var array<string, mixed> $ownpremises_bc_card Loaded card fields.
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_legal = Legal_Links::all( $ownpremises_bc_card );

if ( array() === $ownpremises_bc_legal ) {
	return;
}

?>
<footer class="opbc-footer">
	<nav aria-label="<?php esc_attr_e( 'Legal', 'ownpremises-business-cards' ); ?>">
		<ul class="opbc-footer__list">
			<?php foreach ( $ownpremises_bc_legal as $ownpremises_bc_item ) : ?>
				<li>
					<a href="<?php echo esc_url( (string) $ownpremises_bc_item['url'] ); ?>" target="_self">
						<?php echo esc_html( (string) $ownpremises_bc_item['label'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</footer>

<?php
/**
 * The page a password protected card shows instead of itself.
 *
 * A whole document like the card, in the card's own design, and with nothing
 * of the card in it: no name, no photo, no contact details, no QR code and none
 * of its scripts. The title is generic and the headers keep it out of search
 * engines and caches (`Renderer::lock_headers()`).
 *
 * @package OwnPremises\BusinessCards
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_post = get_queried_object();

if ( ! $ownpremises_bc_post instanceof \WP_Post ) {
	return;
}

$ownpremises_bc_meta   = Fields::load( $ownpremises_bc_post->ID );
$ownpremises_bc_skin   = Skins::get( (string) $ownpremises_bc_meta['card_layout'] );
$ownpremises_bc_scheme = (string) $ownpremises_bc_meta['card_color_scheme'];

// The footer partial wants a card; the lock page has none to give it.
$ownpremises_bc_card = array();

?>
<!doctype html>
<html
	<?php language_attributes(); ?>
	data-opbc-skin="<?php echo esc_attr( (string) $ownpremises_bc_skin['id'] ); ?>"
	data-opbc-scheme="<?php echo esc_attr( $ownpremises_bc_scheme ); ?>"
	data-opbc-default="<?php echo esc_attr( (string) $ownpremises_bc_skin['scheme'] ); ?>"
>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bkbc opbc--' . (string) $ownpremises_bc_skin['id'] . ' opbc--locked' ); ?>>
<?php wp_body_open(); ?>

<div class="opbc-stage">
	<article class="opbc-card">
		<div class="opbc-body opbc-locked">
			<h1 class="opbc-locked__title"><?php esc_html_e( 'This card is password protected', 'ownpremises-business-cards' ); ?></h1>
			<div class="opbc-locked__form">
				<?php echo get_the_password_form( $ownpremises_bc_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core's own, escaped form. ?>
			</div>
			<?php require PLUGIN_DIR . 'templates/partials/footer.php'; ?>
		</div>
	</article>
</div>

<?php wp_footer(); ?>
</body>
</html>

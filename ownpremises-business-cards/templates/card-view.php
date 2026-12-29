<?php
/**
 * The card document.
 *
 * Loaded through `template_include` instead of the theme's template. It is a
 * whole HTML document rather than a fragment, because the point of a card is
 * that it looks the same whatever theme the site is wearing.
 *
 * `wp_head()` and `wp_footer()` are still called: a contact form and its
 * captcha register themselves there, and a card that dropped them would have a
 * form nobody could submit.
 *
 * @package OwnPremises\BusinessCards
 */

namespace OwnPremises\BusinessCards;

defined( 'ABSPATH' ) || exit;

$ownpremises_bc_post = get_queried_object();

if ( ! $ownpremises_bc_post instanceof \WP_Post ) {
	return;
}

$ownpremises_bc_card   = Fields::load( $ownpremises_bc_post->ID );
$ownpremises_bc_skin   = Skins::get( (string) $ownpremises_bc_card['card_layout'] );
$ownpremises_bc_scheme = (string) $ownpremises_bc_card['card_color_scheme'];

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
<body <?php body_class( 'bkbc opbc--' . (string) $ownpremises_bc_skin['id'] ); ?>>
<?php wp_body_open(); ?>

<div class="opbc-stage">
	<article class="opbc-card">
		<?php require PLUGIN_DIR . 'templates/layouts/card.php'; ?>
	</article>
</div>

<?php
if ( isset( $ownpremises_bc_card['show_qr_modal'] ) ) {
	require PLUGIN_DIR . 'templates/partials/qr-modal.php';
}
?>

<?php wp_footer(); ?>
</body>
</html>

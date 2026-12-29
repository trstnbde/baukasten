<?php
/**
 * The page an address typed without JavaScript leads to.
 *
 * Not a redirect: `?q=<host>` forwarding to that host would make the site an
 * open redirect, the link a phishing mail wants. The visitor sees the
 * address and follows it themselves.
 *
 * @package OwnPremises\NewTab
 */

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

$ownpremises_nt_view    = Renderer::view();
$ownpremises_nt_address = Renderer::address();

Renderer::start_compression();

?><!DOCTYPE html>
<html lang="<?php echo esc_attr( (string) $ownpremises_nt_view['lang'] ); ?>" class="op-mode-off op-address">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<meta name="color-scheme" content="dark light">
<title><?php echo esc_html( (string) $ownpremises_nt_view['title'] ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( (string) $ownpremises_nt_view['css'] ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
</head>
<body>
<main class="op-main">
	<h1 class="op-greeting"><span class="op-greeting__prompt" aria-hidden="true">›</span> <span class="op-greeting__text"><?php esc_html_e( 'Open this address?', 'ownpremises-new-tab' ); ?></span></h1>
	<p class="op-address__link"><a href="<?php echo esc_url( $ownpremises_nt_address ); ?>" rel="noreferrer noopener"><?php echo esc_html( $ownpremises_nt_address ); ?></a></p>
	<p class="op-address__back"><a href="<?php echo esc_url( (string) $ownpremises_nt_view['action'] ); ?>"><?php esc_html_e( 'Back to the new tab page', 'ownpremises-new-tab' ); ?></a></p>
</main>
</body>
</html>

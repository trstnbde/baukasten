<?php
/**
 * A Markdown artifact as a reading page.
 *
 * A complete document of its own: no `wp_head()`, nothing of the theme. The
 * HTML was cleaned by `Markdown::render()`; the policy in the header and in
 * the `<meta>` tag lets only the plugin's own script run.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

$baukasten_ae_view   = Renderer::view();
$baukasten_ae_assets = (array) $baukasten_ae_view['assets'];

?><!DOCTYPE html>
<html lang="<?php echo esc_attr( (string) $baukasten_ae_view['lang'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="no-referrer">
<meta http-equiv="Content-Security-Policy" content="<?php echo esc_attr( Renderer::markdown_policy( true ) ); ?>">
<meta name="color-scheme" content="light dark">
<title><?php echo esc_html( (string) $baukasten_ae_view['title'] ); ?></title>
<link rel="preload" href="<?php echo esc_url( (string) $baukasten_ae_assets['font'] ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( (string) $baukasten_ae_assets['css'] ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
<link rel="stylesheet" href="<?php echo esc_url( (string) $baukasten_ae_assets['hljsLight'] ); ?>" media="(prefers-color-scheme: light)"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
<link rel="stylesheet" href="<?php echo esc_url( (string) $baukasten_ae_assets['hljsDark'] ); ?>" media="(prefers-color-scheme: dark)"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
<script src="<?php echo esc_url( (string) $baukasten_ae_assets['hljs'] ); ?>" defer></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
<script src="<?php echo esc_url( (string) $baukasten_ae_assets['js'] ); ?>" defer></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
</head>
<body>
<main class="bkae-doc">
<?php echo $baukasten_ae_view['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cleaned by wp_kses() in Markdown::render(). ?>
</main>
</body>
</html>

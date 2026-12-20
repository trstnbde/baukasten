<?php
/**
 * An HTML artifact inside a sandboxed frame.
 *
 * Used where the web server drops the sandbox policy PHP sends. The frame
 * fills the window and has no border, so the artifact looks as it would on
 * its own; its document is the `srcdoc`, which gives it an opaque origin
 * because `allow-same-origin` is not among the flags.
 *
 * No Content Security Policy here: a `srcdoc` document inherits the policy of
 * the page around it, and the artifact may load from anywhere.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

$baukasten_ae_view = Renderer::view();

?><!DOCTYPE html>
<html lang="<?php echo esc_attr( (string) $baukasten_ae_view['lang'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="no-referrer">
<title><?php echo esc_html( (string) $baukasten_ae_view['title'] ); ?></title>
<style>html,body{margin:0;height:100%;overflow:hidden;background:#fff}iframe{display:block;width:100%;height:100%;border:0}</style>
</head>
<body>
<iframe sandbox="<?php echo esc_attr( Renderer::SANDBOX ); ?>" allow="fullscreen; clipboard-write" referrerpolicy="no-referrer" title="<?php echo esc_attr( (string) $baukasten_ae_view['title'] ); ?>" srcdoc="<?php echo esc_attr( (string) $baukasten_ae_view['html'] ); ?>"></iframe>
</body>
</html>

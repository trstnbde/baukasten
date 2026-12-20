<?php
/**
 * An HTML artifact, as stored.
 *
 * Nothing is added and nothing is taken away: the document is the artifact.
 * `Renderer::send_headers()` has sent the sandbox policy that makes printing
 * it unescaped safe for this site.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

$baukasten_ae_view = Renderer::view();

echo (string) $baukasten_ae_view['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The artifact itself, served in a sandbox; see Renderer.

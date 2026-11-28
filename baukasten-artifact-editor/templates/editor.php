<?php
/**
 * The artifact editor.
 *
 * A complete document of its own: no `wp_head()`, nothing of the theme. The
 * script builds the tree and reads its configuration from the JSON block at
 * the end; every string in it is translated on the server.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

$baukasten_ae_view  = Editor_Page::view();
$baukasten_ae_icons = (array) $baukasten_ae_view['icons'];

/**
 * Prints an icon from the editor's set.
 *
 * @param string $name Icon name.
 * @return void
 */
$baukasten_ae_icon = static function ( string $name ) use ( $baukasten_ae_icons ): void {
	echo '<span class="bkae-icon bkae-icon--' . esc_attr( $name ) . '" aria-hidden="true">' . wp_kses(
		(string) ( $baukasten_ae_icons[ $name ] ?? '' ),
		array(
			'svg'    => array(
				'viewbox'   => true,
				'focusable' => true,
			),
			'path'   => array( 'd' => true ),
			'circle' => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
		)
	) . '</span>';
};

?><!DOCTYPE html>
<html lang="<?php echo esc_attr( (string) $baukasten_ae_view['lang'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title><?php echo esc_html( (string) $baukasten_ae_view['title'] ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( (string) $baukasten_ae_view['cm_css'] ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
<link rel="stylesheet" href="<?php echo esc_url( (string) $baukasten_ae_view['css'] ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
</head>
<body>
<div class="bkae" id="bkae" aria-busy="true">
	<aside class="bkae-side" aria-label="<?php esc_attr_e( 'Files', 'baukasten-artifact-editor' ); ?>">
		<div class="bkae-side__head">
			<h1 class="bkae-side__title"><?php echo esc_html( (string) $baukasten_ae_view['title'] ); ?></h1>
			<button type="button" class="bkae-button bkae-button--icon bkae-button--ghost" data-action="new-file" title="<?php esc_attr_e( 'New file', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'New file', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'file-plus' ); ?></button>
			<button type="button" class="bkae-button bkae-button--icon bkae-button--ghost" data-action="new-folder" title="<?php esc_attr_e( 'New folder', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'New folder', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'folder-plus' ); ?></button>
			<button type="button" class="bkae-button bkae-button--icon bkae-button--ghost" data-action="import" title="<?php esc_attr_e( 'Import files', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'Import files', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'upload' ); ?></button>
			<button type="button" class="bkae-button bkae-button--icon bkae-button--ghost bkae-side__close" data-action="close-side" aria-label="<?php esc_attr_e( 'Close the file list', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'close' ); ?></button>
		</div>
		<nav class="bkae-tree" aria-label="<?php esc_attr_e( 'Files', 'baukasten-artifact-editor' ); ?>"></nav>
		<div class="bkae-trash" hidden></div>
		<div class="bkae-side__foot">
			<button type="button" class="bkae-button bkae-button--ghost bkae-trash-toggle" data-action="toggle-trash" aria-pressed="false"><?php $baukasten_ae_icon( 'trash' ); ?><span class="bkae-trash-toggle__label"><?php esc_html_e( 'Trash', 'baukasten-artifact-editor' ); ?></span><span class="bkae-count"></span></button>
		</div>
		<input type="file" class="bkae-file-input" accept=".html,.htm,.md,.markdown,text/html,text/markdown" multiple hidden>
	</aside>

	<div class="bkae-overlay" hidden></div>

	<main class="bkae-main">
		<div class="bkae-empty">
			<div class="bkae-empty__inner">
				<button type="button" class="bkae-button bkae-bar__menu" data-action="open-side" aria-label="<?php esc_attr_e( 'Show the files', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'menu' ); ?><span><?php esc_html_e( 'Files', 'baukasten-artifact-editor' ); ?></span></button>
				<h2><?php esc_html_e( 'No file open', 'baukasten-artifact-editor' ); ?></h2>
				<p><?php esc_html_e( 'Choose a file on the left, or create a new one. Every file gets its own address when it is first saved.', 'baukasten-artifact-editor' ); ?></p>
				<div class="bkae-empty__actions">
					<button type="button" class="bkae-button bkae-button--primary" data-action="new-file"><?php $baukasten_ae_icon( 'file-plus' ); ?><?php esc_html_e( 'New file', 'baukasten-artifact-editor' ); ?></button>
					<button type="button" class="bkae-button" data-action="import"><?php $baukasten_ae_icon( 'upload' ); ?><?php esc_html_e( 'Import files', 'baukasten-artifact-editor' ); ?></button>
				</div>
			</div>
		</div>

		<div class="bkae-work" hidden>
			<header class="bkae-bar">
				<button type="button" class="bkae-button bkae-button--icon bkae-bar__menu" data-action="open-side" aria-label="<?php esc_attr_e( 'Show the files', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'menu' ); ?></button>
				<div class="bkae-file">
					<div class="bkae-file__line">
						<h2 class="bkae-file__name"></h2>
						<span class="bkae-file__type"></span>
					</div>
					<div class="bkae-file__meta">
						<span class="bkae-file__status" aria-live="polite"></span>
						<span class="bkae-file__address"></span>
					</div>
				</div>
				<div class="bkae-actions">
					<div class="bkae-views" role="group" aria-label="<?php esc_attr_e( 'View', 'baukasten-artifact-editor' ); ?>">
						<button type="button" data-view="code" aria-pressed="true"><?php esc_html_e( 'Code', 'baukasten-artifact-editor' ); ?></button>
						<button type="button" data-view="preview" aria-pressed="false"><?php esc_html_e( 'Preview', 'baukasten-artifact-editor' ); ?></button>
						<button type="button" data-view="split" aria-pressed="false"><?php echo esc_html_x( 'Both', 'code and preview side by side', 'baukasten-artifact-editor' ); ?></button>
					</div>
					<button type="button" class="bkae-button bkae-button--primary bkae-save" data-action="save" title="<?php esc_attr_e( 'Save (Ctrl+S)', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'save' ); ?><span class="bkae-label"><?php esc_html_e( 'Save', 'baukasten-artifact-editor' ); ?></span></button>
					<button type="button" class="bkae-button bkae-button--icon" data-action="copy" data-needs-url title="<?php esc_attr_e( 'Copy link', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'link' ); ?></button>
					<button type="button" class="bkae-button bkae-button--icon" data-action="open" data-needs-url title="<?php esc_attr_e( 'Open in a new tab', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'Open in a new tab', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'external' ); ?></button>
					<button type="button" class="bkae-button bkae-button--icon" data-action="download" title="<?php esc_attr_e( 'Download', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'Download', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'download' ); ?></button>
					<button type="button" class="bkae-button bkae-button--icon" data-action="file-menu" aria-haspopup="menu" aria-expanded="false" title="<?php esc_attr_e( 'More', 'baukasten-artifact-editor' ); ?>" aria-label="<?php esc_attr_e( 'More actions for this file', 'baukasten-artifact-editor' ); ?>"><?php $baukasten_ae_icon( 'more' ); ?></button>
				</div>
			</header>

			<div class="bkae-panes" data-view="code">
				<div class="bkae-code">
					<textarea aria-label="<?php esc_attr_e( 'Content', 'baukasten-artifact-editor' ); ?>" spellcheck="false" autocapitalize="off" autocomplete="off"></textarea>
				</div>
				<div class="bkae-preview">
					<iframe title="<?php esc_attr_e( 'Preview', 'baukasten-artifact-editor' ); ?>" sandbox="" referrerpolicy="no-referrer"></iframe>
					<p class="bkae-preview__note" hidden></p>
				</div>
			</div>
		</div>

		<div class="bkae-toast" role="status" aria-live="polite" hidden></div>
	</main>
</div>

<ul class="bkae-menu" id="bkae-menu" role="menu" hidden></ul>
<dialog class="bkae-dialog" id="bkae-dialog"></dialog>

<script type="application/json" id="bkae-config"><?php echo wp_json_encode( $baukasten_ae_view['config'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?></script>
<script src="<?php echo esc_url( (string) $baukasten_ae_view['cm_js'] ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
<script src="<?php echo esc_url( (string) $baukasten_ae_view['hljs'] ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
<script src="<?php echo esc_url( (string) $baukasten_ae_view['js'] ); ?>"></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
</body>
</html>

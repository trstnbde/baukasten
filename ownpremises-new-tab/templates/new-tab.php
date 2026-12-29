<?php
/**
 * The New Tab Page.
 *
 * A complete document of its own: no `wp_head()`, no `wp_footer()`, nothing
 * of the theme. Every value comes from `Renderer::view()`; the script reads
 * its configuration from the JSON block at the end, because the policy this
 * page is sent with allows no inline script.
 *
 * @package OwnPremises\NewTab
 */

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

$ownpremises_nt_view       = Renderer::view();
$ownpremises_nt_background = (array) $ownpremises_nt_view['background'];
$ownpremises_nt_media      = isset( $ownpremises_nt_background['media'] ) ? (array) $ownpremises_nt_background['media'] : array();
$ownpremises_nt_photo      = isset( $ownpremises_nt_background['photo'] ) ? (array) $ownpremises_nt_background['photo'] : array();
$ownpremises_nt_engines    = (array) $ownpremises_nt_view['engines'];
$ownpremises_nt_engine     = (string) $ownpremises_nt_view['engine'];
$ownpremises_nt_current    = $ownpremises_nt_engines[0];

foreach ( $ownpremises_nt_engines as $ownpremises_nt_candidate ) {
	if ( $ownpremises_nt_candidate['id'] === $ownpremises_nt_engine ) {
		$ownpremises_nt_current = $ownpremises_nt_candidate;
	}
}

Renderer::start_compression();

?><!DOCTYPE html>
<html lang="<?php echo esc_attr( (string) $ownpremises_nt_view['lang'] ); ?>" class="op-mode-<?php echo esc_attr( (string) $ownpremises_nt_background['mode'] ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta http-equiv="Content-Security-Policy" content="<?php echo esc_attr( Renderer::content_security_policy( $ownpremises_nt_view, true ) ); ?>">
<meta name="referrer" content="no-referrer">
<meta name="color-scheme" content="dark light">
<title><?php echo esc_html( (string) $ownpremises_nt_view['title'] ); ?></title>
<link rel="icon" href="<?php echo esc_url( (string) $ownpremises_nt_view['icon'] ); ?>">
<?php if ( '' !== (string) $ownpremises_nt_view['pwa'] ) : ?>
<link rel="manifest" href="<?php echo esc_url( (string) $ownpremises_nt_view['pwa'] ); ?>">
<meta name="theme-color" content="<?php echo esc_attr( Backgrounds::FALLBACK_COLOR ); ?>">
<?php endif; ?>
<link rel="preload" href="<?php echo esc_url( (string) $ownpremises_nt_view['font'] ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?php echo esc_url( (string) $ownpremises_nt_view['css'] ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- No wp_head() on this page, by design. ?>
<style><?php echo esc_html( (string) $ownpremises_nt_view['style'] ); ?></style>
<noscript><style><?php echo esc_html( (string) $ownpremises_nt_view['nojs_style'] ); ?></style></noscript>
<script src="<?php echo esc_url( (string) $ownpremises_nt_view['js'] ); ?>" defer></script><?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- No wp_head() on this page, by design. ?>
</head>
<body>
<div class="op-bg" aria-hidden="true">
<?php if ( array() !== $ownpremises_nt_media ) : ?>
	<img class="op-bg__img" src="<?php echo esc_url( (string) $ownpremises_nt_media['src'] ); ?>"
	<?php
	if ( '' !== $ownpremises_nt_media['srcset'] ) :
		?>
		srcset="<?php echo esc_attr( (string) $ownpremises_nt_media['srcset'] ); ?>" sizes="<?php echo esc_attr( (string) $ownpremises_nt_media['sizes'] ); ?>"<?php endif; ?> width="<?php echo esc_attr( (string) $ownpremises_nt_media['width'] ); ?>" height="<?php echo esc_attr( (string) $ownpremises_nt_media['height'] ); ?>" alt="" decoding="async" fetchpriority="high">
<?php else : ?>
	<img class="op-bg__img" alt="" decoding="async" hidden>
<?php endif; ?>
</div>

<?php if ( array() !== $ownpremises_nt_view['bar'] ) : ?>
<nav class="op-bar" aria-label="<?php esc_attr_e( 'Favourites', 'ownpremises-new-tab' ); ?>">
	<ul class="op-bar__list">
		<?php foreach ( (array) $ownpremises_nt_view['bar'] as $ownpremises_nt_entry ) : ?>
			<?php if ( 'separator' === $ownpremises_nt_entry['type'] ) : ?>
		<li class="op-bar__item op-bar__sep" role="separator" aria-orientation="vertical"></li>
			<?php elseif ( 'group' === $ownpremises_nt_entry['type'] ) : ?>
		<li class="op-bar__item op-bar__group">
				<?php
				if ( '' !== (string) $ownpremises_nt_entry['icon'] ) :
					?>
<img class="op-bar__group-icon" src="<?php echo esc_url( (string) $ownpremises_nt_entry['icon'] ); ?>" width="16" height="16" alt="" decoding="async">
					<?php
else :
	?>
		<span class="op-bar__group-icon" aria-hidden="true"></span><?php endif; ?><span class="op-bar__group-name"><?php echo esc_html( (string) $ownpremises_nt_entry['name'] ); ?></span>
			<ul class="op-bar__group-links">
				<?php foreach ( (array) $ownpremises_nt_entry['links'] as $ownpremises_nt_favorite ) : ?>
					<?php if ( 'separator' === $ownpremises_nt_favorite['type'] ) : ?>
				<li class="op-bar__sep" role="separator"></li>
						<?php continue; ?>
					<?php endif; ?>
				<li><a class="op-bar__link" href="<?php echo esc_url( (string) $ownpremises_nt_favorite['url'] ); ?>"><img src="<?php echo esc_attr( (string) $ownpremises_nt_favorite['icon'] ); ?>" width="16" height="16" alt="" decoding="async"><span><?php echo esc_html( '' !== $ownpremises_nt_favorite['title'] ? (string) $ownpremises_nt_favorite['title'] : (string) wp_parse_url( (string) $ownpremises_nt_favorite['url'], PHP_URL_HOST ) ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</li>
			<?php else : ?>
		<li class="op-bar__item"><a class="op-bar__link" href="<?php echo esc_url( (string) $ownpremises_nt_entry['url'] ); ?>"><img src="<?php echo esc_attr( (string) $ownpremises_nt_entry['icon'] ); ?>" width="16" height="16" alt="" decoding="async"><span><?php echo esc_html( '' !== $ownpremises_nt_entry['title'] ? (string) $ownpremises_nt_entry['title'] : (string) wp_parse_url( (string) $ownpremises_nt_entry['url'], PHP_URL_HOST ) ); ?></span></a></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<div class="op-bar__more" hidden>
		<button type="button" class="op-bar__more-button" aria-haspopup="true" aria-expanded="false" aria-controls="op-more" title="<?php esc_attr_e( 'More favourites', 'ownpremises-new-tab' ); ?>"><span aria-hidden="true">»</span><span class="op-sr"><?php esc_html_e( 'More favourites', 'ownpremises-new-tab' ); ?></span></button>
		<ul class="op-bar__menu" id="op-more" hidden></ul>
	</div>
</nav>
<?php endif; ?>

<main class="op-main">
	<?php if ( '' !== (string) $ownpremises_nt_view['greeting']['text'] ) : ?>
		<h1 class="op-greeting"><span class="op-greeting__prompt" aria-hidden="true">›</span> <span class="op-greeting__text"><?php echo esc_html( (string) $ownpremises_nt_view['greeting']['text'] ); ?></span><span class="op-cursor" aria-hidden="true"></span></h1>
	<?php endif; ?>

	<form class="op-search" role="search" method="get" action="<?php echo esc_url( (string) $ownpremises_nt_view['action'] ); ?>">
		<div class="op-search__box">
			<button type="button" class="op-engine" aria-haspopup="listbox" aria-expanded="false" aria-controls="op-engines" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: search engine name. */ __( 'Search engine: %s', 'ownpremises-new-tab' ), $ownpremises_nt_current['label'] ) ); ?>">
				<span class="op-badge op-badge--<?php echo esc_attr( (string) $ownpremises_nt_current['id'] ); ?>" aria-hidden="true"><?php echo esc_html( (string) $ownpremises_nt_current['badge'] ); ?></span>
				<svg class="op-engine__chevron" viewBox="0 0 12 12" width="10" height="10" aria-hidden="true" focusable="false"><path d="M2 4l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
			<ul class="op-engines" id="op-engines" role="listbox" aria-label="<?php esc_attr_e( 'Search engine', 'ownpremises-new-tab' ); ?>" tabindex="-1" hidden>
				<li class="op-engines__head" role="presentation"><?php esc_html_e( 'Search with', 'ownpremises-new-tab' ); ?></li>
				<?php foreach ( $ownpremises_nt_engines as $ownpremises_nt_candidate ) : ?>
				<li class="op-engines__option" role="option" id="op-engine-<?php echo esc_attr( (string) $ownpremises_nt_candidate['id'] ); ?>" data-engine="<?php echo esc_attr( (string) $ownpremises_nt_candidate['id'] ); ?>" aria-selected="false" aria-checked="<?php echo $ownpremises_nt_candidate['id'] === $ownpremises_nt_engine ? 'true' : 'false'; ?>"><span class="op-badge op-badge--<?php echo esc_attr( (string) $ownpremises_nt_candidate['id'] ); ?>" aria-hidden="true"><?php echo esc_html( (string) $ownpremises_nt_candidate['badge'] ); ?></span><span class="op-engines__name"><?php echo esc_html( (string) $ownpremises_nt_candidate['label'] ); ?></span>
					<?php
					if ( '' !== $ownpremises_nt_candidate['shortcut'] ) :
						?>
					<kbd>@<?php echo esc_html( (string) $ownpremises_nt_candidate['shortcut'] ); ?></kbd><?php endif; ?></li>
				<?php endforeach; ?>
			</ul>
			<label class="op-sr" for="op-q"><?php esc_html_e( 'Search or enter address', 'ownpremises-new-tab' ); ?></label>
			<input class="op-search__input" id="op-q" name="q" type="search" maxlength="<?php echo esc_attr( (string) Search::MAX_LENGTH ); ?>" placeholder="<?php echo esc_attr( sprintf( /* translators: %s: search engine name. */ __( 'Search with %s or enter address', 'ownpremises-new-tab' ), $ownpremises_nt_current['label'] ) ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="go" autofocus role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="op-suggestions">
			<input type="hidden" name="e" value="<?php echo esc_attr( $ownpremises_nt_engine ); ?>">
			<button type="submit" class="op-search__submit"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6.5 1a5.5 5.5 0 014.38 8.83l3.9 3.9-1.06 1.06-3.9-3.9A5.5 5.5 0 116.5 1zm0 1.5a4 4 0 100 8 4 4 0 000-8z" fill="currentColor"/></svg><span class="op-sr"><?php esc_html_e( 'Search', 'ownpremises-new-tab' ); ?></span></button>
		</div>
		<ul class="op-suggestions" id="op-suggestions" role="listbox" aria-label="<?php esc_attr_e( 'Suggestions', 'ownpremises-new-tab' ); ?>" hidden></ul>
	</form>
</main>

<footer class="op-footer">
	<p class="op-footer__credit">
		<?php if ( 'media' === $ownpremises_nt_background['mode'] && '' !== (string) ( $ownpremises_nt_media['caption'] ?? '' ) ) : ?>
			<span class="op-credit"><?php echo esc_html( (string) $ownpremises_nt_media['caption'] ); ?></span>
		<?php elseif ( 'unsplash' === $ownpremises_nt_background['mode'] && array() !== $ownpremises_nt_photo && '' !== (string) $ownpremises_nt_photo['name'] ) : ?>
			<span class="op-credit">
			<?php
			printf(
				/* translators: 1: photographer, linked. 2: "Unsplash", linked. */
				esc_html__( 'Photo: %1$s on %2$s', 'ownpremises-new-tab' ),
				'<a href="' . esc_url( (string) $ownpremises_nt_photo['profile'] ) . '">' . esc_html( (string) $ownpremises_nt_photo['name'] ) . '</a>',
				'<a href="' . esc_url( (string) $ownpremises_nt_photo['site'] ) . '">Unsplash</a>'
			);
			?>
			</span>
		<?php else : ?>
			<span class="op-credit"></span>
		<?php endif; ?>
	</p>
	<?php if ( array() !== $ownpremises_nt_view['legal'] ) : ?>
	<nav class="op-footer__legal" aria-label="<?php esc_attr_e( 'Legal', 'ownpremises-new-tab' ); ?>">
		<?php foreach ( (array) $ownpremises_nt_view['legal'] as $ownpremises_nt_link ) : ?>
		<a href="<?php echo esc_url( (string) $ownpremises_nt_link['url'] ); ?>"><?php echo esc_html( (string) $ownpremises_nt_link['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php endif; ?>
</footer>
<script type="application/json" id="op-config">
<?php
// JSON with every HTML-significant character escaped.
echo wp_json_encode( $ownpremises_nt_view['config'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
</script>
</body>
</html>

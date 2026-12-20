<?php
/**
 * Markdown to HTML.
 *
 * @package Baukasten\ArtifactEditor
 */

namespace Baukasten\ArtifactEditor;

defined( 'ABSPATH' ) || exit;

use Baukasten\ArtifactEditor\Lib\Parsedown;

/**
 * Renders Markdown on the server, and cleans what comes out.
 *
 * Parsedown covers CommonMark's everyday part and GitHub's tables,
 * strikethrough, fenced code and bare links. Task lists are added here
 * afterwards. Raw HTML in the Markdown is let through by Parsedown and then
 * cut down by `wp_kses()` to what a post may hold — no scripts, no event
 * handlers, no `javascript:` links — plus `<details>` and the disabled
 * checkboxes of task lists. The page that shows the result also sends a
 * Content Security Policy that runs only the plugin's own script.
 */
final class Markdown {

	/**
	 * Renders Markdown.
	 *
	 * @param string $markdown Markdown source.
	 * @return string Clean HTML.
	 */
	public static function render( string $markdown ): string {
		$parser = new Parsedown();
		$parser->setBreaksEnabled( false );
		$parser->setUrlsLinked( true );
		$parser->setMarkupEscaped( false );
		$parser->setSafeMode( false );

		// Line endings from a Windows clipboard would leave a stray \r at the
		// end of every table cell.
		$html = (string) $parser->text( str_replace( array( "\r\n", "\r" ), "\n", $markdown ) );
		$html = self::task_lists( $html );

		// kses removes a tag but keeps what is between its two halves, which for
		// a script or a style is code shown as text. Those go whole.
		$html = (string) preg_replace( '#<(script|style|template|noscript)\b[^>]*>.*?</\1\s*>#is', '', $html );

		return wp_kses( $html, self::allowed_html() );
	}

	/**
	 * The title of a rendered document: its first top-level heading.
	 *
	 * @param string $html     Rendered HTML.
	 * @param string $fallback Title when there is no heading.
	 * @return string Plain text title.
	 */
	public static function title( string $html, string $fallback ): string {
		if ( 1 === preg_match( '#<h1\b[^>]*>(.*?)</h1>#is', $html, $match ) ) {
			$title = trim( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );

			if ( '' !== $title ) {
				return $title;
			}
		}

		return $fallback;
	}

	/**
	 * Turns `[ ]` and `[x]` at the start of a list item into checkboxes.
	 *
	 * Parsedown wraps the item in a paragraph when the list is loose, so the
	 * marker can follow either `<li>` or `<li>\n<p>`.
	 *
	 * @param string $html Rendered HTML.
	 * @return string HTML with task list items.
	 */
	private static function task_lists( string $html ): string {
		return (string) preg_replace_callback(
			'#<li>(\s*<p>)?\[( |x|X)\]\s+#',
			static function ( array $found ): string {
				$checked = ' ' !== $found[2] ? ' checked' : '';

				return '<li class="task-list-item">' . ( $found[1] ?? '' ) . '<input type="checkbox" disabled' . $checked . '> ';
			},
			$html
		);
	}

	/**
	 * What may remain of the HTML.
	 *
	 * @return array<string, array<string, bool>> Tags and attributes.
	 */
	public static function allowed_html(): array {
		$allowed = wp_kses_allowed_html( 'post' );
		$global  = array(
			'class' => true,
			'id'    => true,
			'title' => true,
			'style' => true,
			'lang'  => true,
			'dir'   => true,
		);

		$allowed['details'] = array_merge( $global, array( 'open' => true ) );
		$allowed['summary'] = $global;
		$allowed['input']   = array(
			'type'     => true,
			'checked'  => true,
			'disabled' => true,
			'class'    => true,
		);

		return $allowed;
	}
}

<?php
/**
 * The Artifact Editor addon: storage, addresses, access and output.
 *
 * @package Baukasten\Tests
 */

use Baukasten\ArtifactEditor\Access;
use Baukasten\ArtifactEditor\Editor_Page;
use Baukasten\ArtifactEditor\Markdown;
use Baukasten\ArtifactEditor\Post_Types;
use Baukasten\ArtifactEditor\Renderer;
use Baukasten\ArtifactEditor\REST_Controller;
use Baukasten\ArtifactEditor\Settings;
use Baukasten\ArtifactEditor\Slug;
use Baukasten\ArtifactEditor\Store;
use Baukasten\ContentVisibility\Visibility;

/**
 * Baukasten Addon: Artifact Editor.
 */
class ArtifactEditorTest extends WP_UnitTestCase {

	/**
	 * The password of the editor page.
	 */
	const PASSWORD = 'tulip ladder';

	/**
	 * An HTML document that kses, entity conversion and tag balancing would all change.
	 */
	const HTML = "<!DOCTYPE html>\n<html><head><title>Chart &amp; table</title><script src=\"https://cdn.example.org/lib.js\"></script></head>\n<body onload=\"init()\"><div><p>&#128; unbalanced<script>window.x = 1 < 2 && 3 > 2;</script><svg viewBox=\"0 0 10 10\"><circle r=\"4\"/></svg></body></html>";

	/**
	 * The editor page, with a password.
	 *
	 * @var int
	 */
	private int $page_id;

	/**
	 * Creates the editor page and starts logged out.
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;

		$this->page_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Artefakte',
				'post_content'  => '<!-- wp:shortcode -->[baukasten_artifact_editor]<!-- /wp:shortcode -->',
				'post_password' => self::PASSWORD,
			)
		);

		Visibility::set( $this->page_id, Visibility::VISIBILITY_PUBLIC );

		// No loopback from the test container: the probe is a separate test.
		set_transient( Renderer::TRANSIENT_DELIVERY, 'header' );

		unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );
		wp_set_current_user( 0 );
	}

	/**
	 * Puts the cookie of a correctly entered password into the request.
	 *
	 * @param string $password Password the visitor typed.
	 */
	private function enter_password( string $password = self::PASSWORD ): void {
		require_once ABSPATH . WPINC . '/class-phpass.php';

		$hasher = new PasswordHash( 8, true );

		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = $hasher->HashPassword( $password );
	}

	/**
	 * A REST request as the editor sends it.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $route  Route below the namespace.
	 * @param array<string, mixed> $body   JSON body.
	 * @param int|null             $page   Editor page ID, the test page by default.
	 * @param string|null          $nonce  Nonce, a valid one by default.
	 * @return WP_REST_Response Response.
	 */
	private function request( string $method, string $route, array $body = array(), ?int $page = null, ?string $nonce = null ): WP_REST_Response {
		$page    = $page ?? $this->page_id;
		$request = new WP_REST_Request( $method, '/' . REST_Controller::NAMESPACE . '/' . $route );

		$request->set_header( Access::HEADER_PAGE, (string) $page );
		$request->set_header( Access::HEADER_NONCE, $nonce ?? wp_create_nonce( Access::nonce_action( $page ) ) );

		if ( array() !== $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Creates an artifact the way a visitor of the editor does.
	 *
	 * @param string $name    File name.
	 * @param string $content Content.
	 * @param int    $parent  Folder ID.
	 * @return array<string, mixed> The artifact.
	 */
	private function artifact( string $name, string $content = '', int $parent = 0 ): array {
		$artifact = Store::create_artifact( $name, $parent, $content );

		$this->assertIsArray( $artifact, is_wp_error( $artifact ) ? $artifact->get_error_message() : '' );

		return $artifact;
	}

	/* ---------------------------------------------------------- Addresses */

	/**
	 * A new artifact gets six lowercase words, and keeps them.
	 */
	public function test_slug_is_six_words_and_stays(): void {
		$artifact = $this->artifact( 'Bericht.md', '# Hi' );
		$slug     = get_post_field( 'post_name', $artifact['id'] );

		$this->assertMatchesRegularExpression( '/^[a-z]+(-[a-z]+){5}$/', $slug );
		$this->assertTrue( Slug::looks_like_one( $slug ) );
		$this->assertStringNotContainsString( 'bericht', $slug );

		Store::update_artifact( $artifact['id'], array( 'content' => '# Changed' ) );
		Store::update_artifact( $artifact['id'], array( 'name' => 'Anders.md' ) );

		$this->assertSame( $slug, get_post_field( 'post_name', $artifact['id'] ) );
	}

	/**
	 * Every word comes from the list, which has the expected size.
	 */
	public function test_words_come_from_the_list(): void {
		$words = Slug::words();

		$this->assertCount( 7772, $words );
		$this->assertContains( 'endurable', $words );

		foreach ( explode( '-', Slug::generate() ) as $word ) {
			$this->assertContains( $word, $words );
		}
	}

	/**
	 * The trash and back keep the address, and the artifact is published again.
	 */
	public function test_trash_and_restore_keep_the_address(): void {
		$artifact = $this->artifact( 'page.html', '<p>x</p>' );
		$slug     = get_post_field( 'post_name', $artifact['id'] );

		$this->assertTrue( Store::trash( $artifact['id'] ) );
		$this->assertSame( 'trash', get_post_status( $artifact['id'] ) );

		$this->assertTrue( Store::restore( $artifact['id'] ) );
		$this->assertSame( 'publish', get_post_status( $artifact['id'] ) );
		$this->assertSame( $slug, get_post_field( 'post_name', $artifact['id'] ) );
	}

	/* ------------------------------------------------------------ Storage */

	/**
	 * A visitor without unfiltered_html stores HTML byte for byte, through trash and restore too.
	 */
	public function test_html_is_stored_byte_for_byte(): void {
		$this->assertFalse( current_user_can( 'unfiltered_html' ) );

		$artifact = $this->artifact( 'chart.html', self::HTML );

		$this->assertSame( self::HTML, get_post_field( 'post_content', $artifact['id'], 'raw' ) );

		Store::update_artifact( $artifact['id'], array( 'content' => self::HTML . "\n" ) );
		$this->assertSame( self::HTML . "\n", get_post_field( 'post_content', $artifact['id'], 'raw' ) );

		Store::trash( $artifact['id'] );
		Store::restore( $artifact['id'] );
		$this->assertSame( self::HTML . "\n", get_post_field( 'post_content', $artifact['id'], 'raw' ) );

		// The filters are back for everything else.
		$this->assertNotFalse( has_filter( 'content_save_pre', 'wp_filter_post_kses' ) );
	}

	/**
	 * Every save of the content keeps a revision.
	 */
	public function test_saving_keeps_revisions(): void {
		$artifact = $this->artifact( 'notes.md', 'one' );

		Store::update_artifact( $artifact['id'], array( 'content' => 'two' ) );
		Store::update_artifact( $artifact['id'], array( 'content' => 'three' ) );

		$this->assertGreaterThanOrEqual( 2, count( wp_get_post_revisions( $artifact['id'] ) ) );
	}

	/**
	 * Names: an extension is required, and a name is unique in its folder whatever its case.
	 */
	public function test_names(): void {
		$this->assertWPError( Store::create_artifact( 'no-extension', 0, '' ) );
		$this->assertWPError( Store::create_artifact( 'image.png', 0, '' ) );
		$this->assertWPError( Store::create_artifact( '', 0, '' ) );

		$this->artifact( 'Readme.md' );

		$taken = Store::create_artifact( 'README.MD', 0, '' );
		$this->assertWPError( $taken );
		$this->assertSame( 'baukasten_ae_name_taken', $taken->get_error_code() );

		$folder = Store::create_folder( 'Sub', 0 );
		$this->assertIsArray( $folder );
		$this->artifact( 'Readme.md', '', $folder['id'] );

		$clean = $this->artifact( "  a/b\\c\tname.html " );
		$this->assertSame( 'abc name.html', $clean['name'] );
	}

	/**
	 * Content above the limit is refused.
	 */
	public function test_size_limit(): void {
		update_option( Settings::OPTION_MAX_SIZE, 16 );

		$this->assertIsArray( Store::create_artifact( 'small.md', 0, str_repeat( 'a', 16 * 1024 ) ) );

		$large = Store::create_artifact( 'large.md', 0, str_repeat( 'a', 16 * 1024 + 1 ) );
		$this->assertWPError( $large );
		$this->assertSame( 413, $large->get_error_data()['status'] );
	}

	/**
	 * A folder cannot be moved into itself or below itself.
	 */
	public function test_folder_cannot_move_into_itself(): void {
		$outer = Store::create_folder( 'Outer', 0 );
		$inner = Store::create_folder( 'Inner', $outer['id'] );

		$this->assertWPError( Store::update_folder( $outer['id'], array( 'parent' => $outer['id'] ) ) );
		$this->assertWPError( Store::update_folder( $outer['id'], array( 'parent' => $inner['id'] ) ) );
		$this->assertIsArray( Store::update_folder( $inner['id'], array( 'parent' => 0 ) ) );
	}

	/**
	 * A folder takes its contents to the trash and back; something trashed before stays there.
	 */
	public function test_folder_trash_takes_its_contents_along(): void {
		$folder = Store::create_folder( 'Project', 0 );
		$sub    = Store::create_folder( 'Drafts', $folder['id'] );
		$one    = $this->artifact( 'one.md', '', $folder['id'] );
		$two    = $this->artifact( 'two.html', '', $sub['id'] );
		$gone   = $this->artifact( 'gone.md', '', $folder['id'] );

		Store::trash( $gone['id'] );
		Store::trash( $folder['id'] );

		foreach ( array( $folder, $sub, $one, $two, $gone ) as $item ) {
			$this->assertSame( 'trash', get_post_status( $item['id'] ), $item['name'] );
		}

		$tree    = Store::tree();
		$visible = array_filter(
			array_merge( $tree['folders'], $tree['artifacts'] ),
			static fn ( array $item ): bool => $item['trashed'] && 0 === $item['trashedWith']
		);

		$this->assertEqualsCanonicalizing( array( 'Project', 'gone.md' ), array_column( $visible, 'name' ) );

		Store::restore( $folder['id'] );

		foreach ( array( $folder, $sub, $one, $two ) as $item ) {
			$this->assertSame( 'publish', get_post_status( $item['id'] ), $item['name'] );
		}

		$this->assertSame( 'trash', get_post_status( $gone['id'] ) );
	}

	/**
	 * An item restored into a folder that is gone lands at the top level, and a taken name gets a number.
	 */
	public function test_restore_finds_a_place(): void {
		$folder = Store::create_folder( 'Temp', 0 );
		$file   = $this->artifact( 'same.md', '', $folder['id'] );

		Store::trash( $file['id'] );
		Store::trash( $folder['id'] );
		$this->artifact( 'same.md' );

		Store::restore( $file['id'] );

		$this->assertSame( 0, (int) get_post_field( 'post_parent', $file['id'] ) );
		$this->assertSame( 'same (2).md', get_the_title( $file['id'] ) );
	}

	/**
	 * A stale editor is told someone else saved in the meantime.
	 */
	public function test_conflict(): void {
		$artifact = $this->artifact( 'shared.md', 'a' );

		$stale = Store::update_artifact( $artifact['id'], array( 'content' => 'b' ), '1999-01-01 00:00:00' );
		$this->assertWPError( $stale );
		$this->assertSame( 409, $stale->get_error_data()['status'] );

		$this->assertIsArray( Store::update_artifact( $artifact['id'], array( 'content' => 'b' ), $artifact['modified'] ) );
	}

	/* ------------------------------------------------------------- Access */

	/**
	 * Locked until the password is entered; closed for good without one.
	 */
	public function test_refusals(): void {
		$this->assertSame( 'locked', Access::refusal( $this->page_id ) );

		$this->enter_password( 'wrong' );
		$this->assertSame( 'locked', Access::refusal( $this->page_id ) );

		$this->enter_password();
		$this->assertSame( '', Access::refusal( $this->page_id ) );

		$open = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '[baukasten_artifact_editor]',
			)
		);
		$this->assertSame( 'no_password', Access::refusal( $open ) );

		$plain = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->assertSame( 'not_editor_page', Access::refusal( $plain ) );

		$draft = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'draft',
				'post_content'  => '[baukasten_artifact_editor]',
				'post_password' => self::PASSWORD,
			)
		);
		$this->assertSame( 'not_editor_page', Access::refusal( $draft ) );
	}

	/**
	 * Someone who can edit the page gets in without the password, on that page only.
	 */
	public function test_page_editors_get_past_the_password(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame( '', Access::refusal( $this->page_id ) );

		$other = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_password' => self::PASSWORD,
			)
		);
		$this->assertTrue( post_password_required( $other ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 'locked', Access::refusal( $this->page_id ) );
	}

	/**
	 * The routes need the password cookie, the page and its nonce.
	 */
	public function test_routes_are_closed_without_the_password(): void {
		$this->assertSame( 403, $this->request( 'GET', 'tree' )->get_status() );
		$this->assertSame( 403, $this->request( 'POST', 'artifacts', array( 'name' => 'x.md' ) )->get_status() );

		$this->enter_password();

		$this->assertSame( 403, $this->request( 'GET', 'tree', array(), $this->page_id, 'nonsense' )->get_status() );

		$plain = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->assertSame( 403, $this->request( 'GET', 'tree', array(), $plain )->get_status() );

		$this->assertSame( 200, $this->request( 'GET', 'tree' )->get_status() );
	}

	/**
	 * The whole round trip through the routes.
	 */
	public function test_routes_round_trip(): void {
		$this->enter_password();

		$folder = $this->request( 'POST', 'folders', array( 'name' => 'Reports' ) );
		$this->assertSame( 201, $folder->get_status() );
		$folder_id = $folder->get_data()['id'];

		$created = $this->request(
			'POST',
			'artifacts',
			array(
				'name'    => 'q3.html',
				'parent'  => $folder_id,
				'content' => self::HTML,
			)
		);
		$this->assertSame( 201, $created->get_status() );
		$artifact = $created->get_data();
		$this->assertStringContainsString( (string) get_post_field( 'post_name', $artifact['id'] ), $artifact['url'] );

		$read = $this->request( 'GET', 'artifacts/' . $artifact['id'] )->get_data();
		$this->assertSame( self::HTML, $read['content'] );

		$updated = $this->request(
			'PUT',
			'artifacts/' . $artifact['id'],
			array(
				'content'  => '',
				'modified' => $read['modified'],
			)
		);
		$this->assertSame( 200, $updated->get_status() );
		$this->assertSame( '', get_post_field( 'post_content', $artifact['id'], 'raw' ) );

		$moved = $this->request( 'PUT', 'artifacts/' . $artifact['id'], array( 'parent' => 0 ) );
		$this->assertSame( 0, $moved->get_data()['parent'] );
		$this->assertSame( '', get_post_field( 'post_content', $artifact['id'], 'raw' ), 'A move leaves the content alone.' );

		$this->assertSame( 200, $this->request( 'DELETE', 'folders/' . $folder_id )->get_status() );
		$this->assertSame( 200, $this->request( 'DELETE', 'artifacts/' . $artifact['id'] )->get_status() );
		$this->assertSame( 404, $this->request( 'GET', 'artifacts/' . $artifact['id'] )->get_status() );
		$this->assertSame( 200, $this->request( 'POST', 'restore/' . $artifact['id'] )->get_status() );

		$preview = $this->request(
			'POST',
			'preview',
			array(
				'content' => "# Title\n\n<script>alert(1)</script>",
				'name'    => 'x.md',
			)
		)->get_data();
		$this->assertSame( 'Title', $preview['title'] );
		$this->assertStringNotContainsString( '<script', $preview['html'] );
	}

	/* ------------------------------------------------------------- Output */

	/**
	 * Markdown: GitHub's extras render, anything that runs is cut out.
	 */
	public function test_markdown(): void {
		$html = Markdown::render(
			"# Plan\r\n\r\n| a | b |\r\n|---|---|\r\n| 1 | ~~2~~ |\r\n\r\n- [ ] open\r\n- [x] done\r\n\r\n"
			. "<details><summary>More</summary>text</details>\r\n\r\n"
			. "<img src=x onerror=alert(1)> [link](javascript:alert(1)) <script>alert(1)</script>\r\n\r\n"
			. "```js\r\nconst a = 1 < 2;\r\n```"
		);

		$this->assertStringContainsString( '<table>', $html );
		$this->assertStringContainsString( '<del>2</del>', $html );
		// The attribute order is the sanitiser's business; what matters is which box is checked.
		$this->assertSame( 2, preg_match_all( '/<input(?=[^>]*type="checkbox")(?=[^>]*disabled)[^>]*>/', $html ) );
		$this->assertSame( 1, preg_match_all( '/<input[^>]*checked[^>]*>/', $html ) );
		$this->assertStringContainsString( '<details><summary>More</summary>', $html );
		$this->assertStringContainsString( 'class="language-js"', $html );
		$this->assertStringContainsString( '1 &lt; 2', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'alert(1)</', $html );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
		$this->assertStringNotContainsString( "\r", $html );

		$this->assertSame( 'Plan', Markdown::title( $html, 'fallback' ) );
		$this->assertSame( 'fallback', Markdown::title( '<p>none</p>', 'fallback' ) );
	}

	/**
	 * An HTML artifact prints exactly what is stored.
	 */
	public function test_html_artifact_prints_the_document(): void {
		$artifact = $this->artifact( 'chart.html', self::HTML );

		$this->go_to( get_permalink( $artifact['id'] ) );
		$this->assertTrue( Renderer::is_artifact() );

		Renderer::take_over();

		$view = Renderer::view();
		$this->assertSame( 'html', $view['template'] );

		$file = Renderer::use_template( 'theme.php' );
		$this->assertStringEndsWith( 'templates/html.php', $file );

		ob_start();
		require $file;
		$this->assertSame( self::HTML, ob_get_clean() );
	}

	/**
	 * Without a working header the document goes into a sandboxed frame.
	 */
	public function test_html_artifact_falls_back_to_a_frame(): void {
		set_transient( Renderer::TRANSIENT_DELIVERY, 'frame' );

		$artifact = $this->artifact( 'chart.html', self::HTML );

		$this->go_to( get_permalink( $artifact['id'] ) );
		Renderer::take_over();

		$file = Renderer::use_template( 'theme.php' );
		$this->assertStringEndsWith( 'templates/frame.php', $file );

		ob_start();
		require $file;
		$html = ob_get_clean();

		$this->assertStringContainsString( '<iframe sandbox="' . Renderer::SANDBOX . '"', $html );
		$this->assertStringNotContainsString( 'allow-same-origin', $html );
		$this->assertStringContainsString( 'srcdoc="' . esc_attr( self::HTML ) . '"', $html );
		$this->assertStringContainsString( '<title>Chart &amp; table</title>', $html );
		$this->assertStringNotContainsString( '<script src="https://cdn.example.org', $html );
	}

	/**
	 * A Markdown artifact is a page of its own, without the theme.
	 */
	public function test_markdown_artifact_page(): void {
		$artifact = $this->artifact( 'notes.md', "# Notes\n\nText <script>x()</script>" );

		$this->go_to( get_permalink( $artifact['id'] ) );
		Renderer::take_over();

		ob_start();
		require Renderer::use_template( 'theme.php' );
		$html = ob_get_clean();

		$this->assertStringContainsString( '<title>Notes</title>', $html );
		$this->assertStringContainsString( 'markdown.css', $html );
		$this->assertStringContainsString( 'script-src &#039;self&#039;', $html );
		$this->assertStringNotContainsString( 'x()', $html );
		$this->assertStringNotContainsString( 'wp-block-library', $html );
	}

	/**
	 * Asked for by ID, an artifact is a 404 and gives nothing away.
	 */
	public function test_artifact_by_id_is_not_found(): void {
		$artifact = $this->artifact( 'secret.md', 'x' );

		$this->go_to( add_query_arg( array( 'post_type' => Post_Types::ARTIFACT, 'p' => $artifact['id'] ), home_url( '/' ) ) );
		Renderer::take_over();

		$this->assertTrue( is_404() );
		$this->assertSame( 'theme.php', Renderer::use_template( 'theme.php' ) );
	}

	/**
	 * Artifacts stay out of the search, the post type lists and the sitemap.
	 */
	public function test_artifacts_are_unlisted(): void {
		$this->artifact( 'findme.md', 'needle' );

		$search = new WP_Query(
			array(
				's'         => 'needle',
				'post_type' => 'any',
			)
		);
		$this->assertSame( 0, $search->found_posts );

		$this->assertArrayNotHasKey( Post_Types::ARTIFACT, get_post_types( array( 'public' => true ) ) );
		$this->assertArrayNotHasKey( Post_Types::ARTIFACT, apply_filters( 'wp_sitemaps_post_types', array( Post_Types::ARTIFACT => get_post_type_object( Post_Types::ARTIFACT ) ) ) );
		$this->assertNotContains( Post_Types::ARTIFACT, Visibility::get_post_types() );
	}

	/**
	 * The editor page opens after the password, and only then.
	 */
	public function test_editor_page(): void {
		$this->go_to( get_permalink( $this->page_id ) );

		Editor_Page::take_over();
		$this->assertFalse( Editor_Page::is_open() );
		$this->assertSame( 'theme.php', Editor_Page::use_template( 'theme.php' ) );

		$this->enter_password();
		Editor_Page::take_over();

		$this->assertTrue( Editor_Page::is_open() );
		$this->assertStringEndsWith( 'templates/editor.php', Editor_Page::use_template( 'theme.php' ) );

		ob_start();
		require Editor_Page::use_template( 'theme.php' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'id="bkae-config"', $html );
		$this->assertStringContainsString( 'codemirror.min.js', $html );
		$this->assertStringContainsString( wp_create_nonce( Access::nonce_action( $this->page_id ) ), $html );
		$this->assertStringNotContainsString( 'wp-block-library', $html );
	}

	/**
	 * The base is `artifacts` until the option on Settings, Permalinks says otherwise.
	 */
	public function test_base_comes_from_the_option(): void {
		delete_option( Settings::OPTION_BASE );
		$this->assertSame( 'artifacts', Settings::base() );

		update_option( Settings::OPTION_BASE, 'files' );
		$this->assertSame( 'files', Settings::base() );
	}

	/**
	 * A base with a slash, a reserved word or nothing at all is refused.
	 */
	public function test_base_is_validated(): void {
		$this->assertSame( '', Settings::sanitize_base( 'a/b' ) );
		$this->assertSame( '', Settings::sanitize_base( 'wp-admin' ) );
		$this->assertSame( '', Settings::sanitize_base( '' ) );
		$this->assertSame( 'my-files', Settings::sanitize_base( ' /My Files/ ' ) );
	}
}

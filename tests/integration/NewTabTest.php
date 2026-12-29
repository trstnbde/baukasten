<?php
/**
 * The New Tab Page addon: the choice of page, the takeover, the greetings and
 * what must never leak.
 *
 * @package OwnPremises\Tests
 */

use OwnPremises\ContentVisibility\Frontend_Guard;
use OwnPremises\ContentVisibility\Visibility;
use OwnPremises\NewTab\Admin_Bar;
use OwnPremises\NewTab\Backgrounds;
use OwnPremises\NewTab\Greetings;
use OwnPremises\NewTab\Holidays;
use OwnPremises\NewTab\Page_Setting;
use OwnPremises\NewTab\PWA;
use OwnPremises\NewTab\Renderer;
use OwnPremises\NewTab\REST_Controller;
use OwnPremises\NewTab\Search;
use OwnPremises\NewTab\Settings;
use OwnPremises\NewTab\Suggest;

/**
 * OwnPremises Addon: New Tab Page.
 */
class NewTabTest extends WP_UnitTestCase {

	/**
	 * A key that is easy to find in output.
	 */
	const KEY = 'TESTKEYabcdefghijklmnopqrstuvwx-_';

	/**
	 * The selected page.
	 *
	 * @var int
	 */
	private int $page_id;

	/**
	 * Creates a published page and starts from a clean state.
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;

		$this->page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'Neuer Tab',
				'post_name'   => 'start',
				'post_status' => 'publish',
			)
		);

		update_option( Settings::OPTION_PAGE, $this->page_id );
		Visibility::set( $this->page_id, Visibility::VISIBILITY_PUBLIC );
		Settings::flush();

		$this->reset_renderer();

		$_SERVER['REMOTE_ADDR'] = '192.0.2.77';
		$_GET                   = array();

		wp_set_current_user( 0 );
	}

	/**
	 * Puts the permalink structure back, which a test of the app may have changed.
	 */
	public function tear_down(): void {
		$this->set_permalink_structure( '' );

		parent::tear_down();
	}

	/**
	 * Clears the request state the renderer keeps.
	 */
	private function reset_renderer(): void {
		foreach ( array( 'view' => null, 'address' => '' ) as $property => $value ) {
			$reflection = new ReflectionProperty( Renderer::class, $property );
			$reflection->setAccessible( true );
			$reflection->setValue( null, $value );
		}
	}

	/**
	 * Any published page that is not the posts page is accepted.
	 */
	public function test_published_page_is_accepted(): void {
		$other = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->assertSame( array( $other, '' ), Page_Setting::validate( (string) $other ) );
		$this->assertSame( array( 0, '' ), Page_Setting::validate( '0' ) );
	}

	/**
	 * The posts page is refused and the old value stays.
	 */
	public function test_posts_page_is_refused(): void {
		$posts_page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		update_option( 'page_for_posts', $posts_page );

		$result = Page_Setting::validate( (string) $posts_page );

		$this->assertSame( $this->page_id, $result[0] );
		$this->assertNotSame( '', $result[1] );
	}

	/**
	 * A draft, a post and a missing page are refused.
	 */
	public function test_unpublished_and_foreign_ids_are_refused(): void {
		$draft = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
			)
		);
		$post  = self::factory()->post->create();

		foreach ( array( $draft, $post, 999999 ) as $id ) {
			$result = Page_Setting::validate( (string) $id );

			$this->assertSame( $this->page_id, $result[0] );
			$this->assertNotSame( '', $result[1] );
		}
	}

	/**
	 * The homepage may be the new tab page.
	 */
	public function test_homepage_is_allowed(): void {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->page_id );

		$this->assertSame( array( $this->page_id, '' ), Page_Setting::validate( (string) $this->page_id ) );
	}

	/**
	 * Trashing, deleting or unpublishing the page resets the option.
	 */
	public function test_option_is_reset_when_the_page_goes_away(): void {
		wp_trash_post( $this->page_id );
		$this->assertSame( 0, Settings::page_id() );

		update_option( Settings::OPTION_PAGE, $this->page_id );
		wp_untrash_post( $this->page_id );
		wp_publish_post( $this->page_id );
		update_option( Settings::OPTION_PAGE, $this->page_id );

		wp_update_post(
			array(
				'ID'          => $this->page_id,
				'post_status' => 'draft',
			)
		);
		$this->assertSame( 0, Settings::page_id() );

		$deleted = self::factory()->post->create( array( 'post_type' => 'page' ) );

		update_option( Settings::OPTION_PAGE, $deleted );
		wp_delete_post( $deleted, true );
		$this->assertSame( 0, Settings::page_id() );
	}

	/**
	 * The page list flags the new tab page and no other.
	 */
	public function test_post_state(): void {
		$states = Page_Setting::post_state( array(), get_post( $this->page_id ) );
		$other  = Page_Setting::post_state( array(), get_post( self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );

		$this->assertArrayHasKey( 'ownpremises_new_tab', $states );
		$this->assertSame( array(), $other );
	}

	/**
	 * The template is replaced on the selected page only.
	 */
	public function test_takeover_only_on_the_selected_page(): void {
		$other = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->go_to( get_permalink( $other ) );
		$this->assertFalse( Renderer::is_new_tab() );
		$this->assertSame( 'x.php', Renderer::use_template( 'x.php' ) );

		$this->go_to( get_permalink( $this->page_id ) );
		$this->assertTrue( Renderer::is_new_tab() );

		Renderer::take_over();

		$this->assertStringEndsWith( 'templates/new-tab.php', Renderer::use_template( 'x.php' ) );
	}

	/**
	 * Served as the homepage it is taken over as well.
	 */
	public function test_takeover_as_homepage(): void {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->page_id );

		$this->go_to( home_url( '/' ) );

		$this->assertTrue( Renderer::is_new_tab() );
	}

	/**
	 * Content Visibility's guard runs before the addon does anything.
	 */
	public function test_content_visibility_runs_first(): void {
		$guard    = has_action( 'template_redirect', array( Frontend_Guard::class, 'guard_singular' ) );
		$renderer = has_action( 'template_redirect', array( Renderer::class, 'take_over' ) );

		$this->assertSame( 0, $guard );
		$this->assertGreaterThan( $guard, $renderer );

		Visibility::set( $this->page_id, Visibility::VISIBILITY_PRIVATE );

		$this->assertTrue( Frontend_Guard::is_blocked( $this->page_id ) );
		$this->assertWPError( REST_Controller::may_read() );
	}

	/**
	 * An address typed without JavaScript is shown, not forwarded.
	 */
	public function test_no_open_redirect(): void {
		$redirected = array();

		add_filter(
			'wp_redirect',
			static function ( $location ) use ( &$redirected ) {
				$redirected[] = $location;

				throw new RuntimeException( 'redirect' );
			}
		);

		foreach ( array( 'evil.example.com', 'https://evil.example.com/login', 'localhost:8080', '192.0.2.1' ) as $entry ) {
			$this->reset_renderer();

			$this->go_to( get_permalink( $this->page_id ) . '&q=' . rawurlencode( $entry ) );

			Renderer::take_over();

			$this->assertNotSame( '', Renderer::address(), $entry );
			$this->assertStringEndsWith( 'templates/address.php', Renderer::use_template( 'x.php' ), $entry );
		}

		$this->assertSame( array(), $redirected );
	}

	/**
	 * A search is forwarded, and only to an engine's host.
	 */
	public function test_search_goes_to_the_engine(): void {
		$target = '';

		add_filter(
			'wp_redirect',
			static function ( $location ) use ( &$target ) {
				$target = $location;

				throw new RuntimeException( 'redirect' );
			}
		);

		$this->go_to( get_permalink( $this->page_id ) . '&q=Mondlandung+1969&e=brave' );

		try {
			Renderer::take_over();
		} catch ( Throwable $exception ) {
			$this->assertSame( 'redirect', $exception->getMessage() );
		}

		$this->assertSame( 'search.brave.com', wp_parse_url( $target, PHP_URL_HOST ) );
		$this->assertStringContainsString( 'q=Mondlandung%201969', $target );
	}

	/**
	 * The at-shortcuts, and what counts as an address.
	 */
	public function test_search_parsing(): void {
		$this->assertSame( 'brave', Search::parse( '@b linux', 'startpage' )['engine'] );
		$this->assertSame( 'linux', Search::parse( '@b linux', 'startpage' )['terms'] );
		$this->assertSame( 'startpage', Search::parse( '@zz linux', 'startpage' )['engine'] );

		$this->assertSame( 'https://heise.de', Search::address( 'heise.de' ) );
		$this->assertSame( 'http://localhost:8080', Search::address( 'localhost:8080' ) );
		$this->assertSame( 'http://192.168.0.1', Search::address( '192.168.0.1' ) );
		$this->assertSame( '', Search::address( 'app.js' ) );
		$this->assertSame( '', Search::address( 'two words.de' ) );
		$this->assertSame( '', Search::address( 'javascript:alert(1)' ) );
		$this->assertSame( '', Search::address( '3.14' ) );
	}

	/**
	 * Easter against known dates.
	 *
	 * @dataProvider easter_dates
	 *
	 * @param int    $year Year.
	 * @param string $date Easter Sunday.
	 */
	public function test_easter( int $year, string $date ): void {
		$this->assertSame( $date, Holidays::easter( $year )->format( 'Y-m-d' ) );
	}

	/**
	 * Known Easter Sundays.
	 *
	 * @return array<string, array{int, string}> Cases.
	 */
	public static function easter_dates(): array {
		return array(
			'2024' => array( 2024, '2024-03-31' ),
			'2025' => array( 2025, '2025-04-20' ),
			'2026' => array( 2026, '2026-04-05' ),
			'2027' => array( 2027, '2027-03-28' ),
			'2028' => array( 2028, '2028-04-16' ),
			'2038' => array( 2038, '2038-04-25' ),
		);
	}

	/**
	 * Every anchor of 2026 to 2028 finds its own holiday in its own week,
	 * except where two share a week.
	 */
	public function test_every_anchor_has_its_week(): void {
		foreach ( array( 2026, 2027, 2028 ) as $year ) {
			foreach ( Holidays::anchors( $year ) as $anchor ) {
				$found = Holidays::for_week( $anchor['date'] );

				$this->assertNotNull( $found, $anchor['key'] . ' ' . $year );
				$this->assertSame( $anchor['key'], $found['key'], $anchor['key'] . ' ' . $year );
			}
		}
	}

	/**
	 * Two anchors in one week: the nearer wins.
	 */
	public function test_the_nearer_anchor_wins_in_a_shared_week(): void {
		$timezone = wp_timezone();

		$monday    = Holidays::for_week( new DateTimeImmutable( '2027-09-27', $timezone ) );
		$saturday  = Holidays::for_week( new DateTimeImmutable( '2027-10-02', $timezone ) );
		$sunday    = Holidays::for_week( new DateTimeImmutable( '2027-10-03', $timezone ) );
		$next_week = Holidays::for_week( new DateTimeImmutable( '2027-10-04', $timezone ) );

		$this->assertSame( 'rosh_hashanah', $monday['key'] );
		$this->assertSame( 'rosh_hashanah', $saturday['key'] );
		$this->assertSame( 'german_unity', $sunday['key'] );
		$this->assertNull( $next_week );
	}

	/**
	 * New Year's Eve can reach into the next year's week 1.
	 */
	public function test_new_years_eve_reaches_into_january(): void {
		$found = Holidays::for_week( new DateTimeImmutable( '2027-01-01', wp_timezone() ) );

		$this->assertSame( 'new_years_eve', $found['key'] );
		$this->assertStringContainsString( '2027', Greetings::for_day( new DateTimeImmutable( '2027-01-01', wp_timezone() ) )['text'] );
	}

	/**
	 * Both tables reach at least two years ahead.
	 */
	public function test_tables_reach_two_years_ahead(): void {
		$limit = ( (int) gmdate( 'Y' ) + 2 ) . '-01-01';

		foreach ( array( 'islamic', 'jewish' ) as $table ) {
			foreach ( Holidays::table( $table ) as $key => $dates ) {
				$this->assertNotSame( array(), $dates, $key );
				$this->assertGreaterThanOrEqual( $limit, max( $dates ), $table . ' ' . $key );
			}
		}
	}

	/**
	 * The Jewish table agrees with the calendar extension.
	 */
	public function test_jewish_table_matches_the_calendar(): void {
		if ( ! function_exists( 'jewishtojd' ) ) {
			$this->markTestSkipped( 'ext-calendar is not loaded.' );
		}

		foreach ( range( 2026, 2040 ) as $year ) {
			foreach ( Holidays::anchors( $year ) as $anchor ) {
				if ( ! in_array( $anchor['key'], array( 'rosh_hashanah', 'yom_kippur' ), true ) ) {
					continue;
				}

				$this->assertContains( $anchor['date']->format( 'Y-m-d' ), Holidays::table( 'jewish' )[ $anchor['key'] ], $anchor['key'] . ' ' . $year );
			}
		}
	}

	/**
	 * Without the extension the table gives the same dates.
	 */
	public function test_jewish_dates_without_the_extension(): void {
		$with = array();

		foreach ( Holidays::anchors( 2027 ) as $anchor ) {
			$with[ $anchor['key'] ][] = $anchor['date']->format( 'Y-m-d' );
		}

		add_filter( 'ownpremises/new_tab/compute_jewish_dates', '__return_false' );

		$without = array();

		foreach ( Holidays::anchors( 2027 ) as $anchor ) {
			$without[ $anchor['key'] ][] = $anchor['date']->format( 'Y-m-d' );
		}

		$this->assertSame( $with['rosh_hashanah'], $without['rosh_hashanah'] );
		$this->assertSame( array( '2027-10-02' ), $without['rosh_hashanah'] );
		$this->assertSame( array( '2027-10-11' ), $without['yom_kippur'] );
	}

	/**
	 * The random pool: 52 greetings, no duplicates, none with a weekday.
	 */
	public function test_random_pool(): void {
		$pool = Greetings::pool()['random'];

		$this->assertCount( 52, $pool );
		$this->assertSame( $pool, array_values( array_unique( $pool ) ) );
		$this->assertCount( 10, Greetings::pool()['holidays'] );

		foreach ( $pool as $line ) {
			$this->assertDoesNotMatchRegularExpression( '/\b(Montag|Dienstag|Mittwoch|Donnerstag|Freitag|Samstag|Sonntag|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday)\b/', $line );
		}
	}

	/**
	 * A holiday week shows the holiday's greeting with its placeholders filled.
	 */
	public function test_holiday_greeting(): void {
		$greeting = Greetings::for_day( new DateTimeImmutable( '2027-10-02', wp_timezone() ) );

		$this->assertSame( 'rosh_hashanah', $greeting['holiday'] );
		$this->assertStringContainsString( '5788', $greeting['text'] );
		$this->assertStringNotContainsString( '{', $greeting['text'] );
	}

	/**
	 * The override date only works for administrators.
	 */
	public function test_date_override_needs_manage_options(): void {
		$_GET['op_date'] = '2027-10-02';

		$this->assertSame( '', \OwnPremises\NewTab\Clock::override() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertSame( '2027-10-02', \OwnPremises\NewTab\Clock::override() );
		$this->assertSame( '2027-10-02', \OwnPremises\NewTab\Clock::now()->format( 'Y-m-d' ) );
	}

	/**
	 * The Unsplash access key is in no page and no REST answer.
	 */
	public function test_access_key_is_never_printed(): void {
		update_option( Settings::OPTION_KEY, self::KEY );

		$settings               = Settings::all();
		$settings['background'] = 'unsplash';

		Settings::save( $settings );

		$this->seed_pool();

		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		ob_start();
		require \OwnPremises\NewTab\PLUGIN_DIR . 'templates/new-tab.php';
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'id="op-config"', $html );
		$this->assertStringContainsString( 'images.unsplash.com', $html );
		$this->assertStringNotContainsString( self::KEY, $html );
		$this->assertStringNotContainsString( self::KEY, (string) wp_json_encode( Renderer::view() ) );

		$server = rest_get_server();

		add_filter(
			'pre_http_request',
			static fn() => array(
				'response' => array( 'code' => 200 ),
				'body'     => '["abc",["abcd"]]',
				'headers'  => array(),
			)
		);

		foreach ( array( '/ownpremises-new-tab/v1/backgrounds', '/ownpremises-new-tab/v1/suggest' ) as $route ) {
			$request = new WP_REST_Request( 'GET', $route );
			$request->set_query_params( array( 'q' => 'abc' ) );

			$response = $server->dispatch( $request );

			$this->assertSame( 200, $response->get_status(), $route );
			$this->assertStringNotContainsString( self::KEY, (string) wp_json_encode( $response->get_data() ), $route );
		}
	}

	/**
	 * Puts one photo into the Unsplash pool.
	 */
	private function seed_pool(): void {
		update_option(
			\OwnPremises\NewTab\Unsplash::OPTION_POOL,
			array(
				'fetched' => time(),
				'query'   => 'wallpapers,nature|landscape',
				'photos'  => array(
					array(
						'id'      => 'abc',
						'raw'     => 'https://images.unsplash.com/photo-1?ixid=x',
						'width'   => 100,
						'height'  => 100,
						'color'   => '#336699',
						'alt'     => '',
						'name'    => 'Ada',
						'profile' => 'https://unsplash.com/@ada',
						'link'    => 'https://unsplash.com/photos/abc',
					),
				),
			)
		);
	}

	/**
	 * Unsplash is only allowed by the policy, and only fetched, in its own mode.
	 */
	public function test_unsplash_only_in_its_mode(): void {
		update_option( Settings::OPTION_KEY, self::KEY );
		$this->seed_pool();

		$settings               = Settings::all();
		$settings['background'] = 'unsplash';

		Settings::save( $settings );

		$background = Backgrounds::initial();

		$this->assertSame( 'unsplash', $background['mode'] );
		$this->assertNotNull( $background['photo'] );
		$this->assertCount( 1, Backgrounds::for_rest()['items'] );

		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$view = Renderer::view();

		$this->assertStringContainsString( 'images.unsplash.com', Renderer::content_security_policy( $view ) );
		$this->assertStringNotContainsString( 'images.unsplash.com', Renderer::content_security_policy( array_merge( $view, array( 'background' => array( 'mode' => 'media' ) ) ) ) );
	}

	/**
	 * The greeting can be switched off, and its holidays separately.
	 */
	public function test_greeting_settings(): void {
		$day      = new DateTimeImmutable( '2027-10-02', wp_timezone() );
		$settings = Settings::all();

		$this->assertSame( 'rosh_hashanah', Greetings::for_day( $day )['holiday'] );

		$settings['greeting_holidays'] = false;
		Settings::save( $settings );

		$this->assertSame( '', Greetings::for_day( $day )['holiday'] );
		$this->assertNotSame( '', Greetings::for_day( $day )['text'] );

		$settings['greeting'] = false;
		Settings::save( $settings );

		$this->assertSame( '', Greetings::for_day( $day )['text'] );
	}

	/**
	 * Own greetings replace the built-in pool, but not the holidays.
	 */
	public function test_custom_greetings(): void {
		$settings                    = Settings::all();
		$settings['greeting_custom'] = "Eins\n\n  Zwei  \nEins";

		Settings::save( $settings );

		$this->assertSame( array( 'Eins', 'Zwei' ), Greetings::pool()['random'] );
		$this->assertContains( Greetings::for_day( new DateTimeImmutable( '2027-06-15', wp_timezone() ) )['text'], array( 'Eins', 'Zwei' ) );
		$this->assertSame( 'rosh_hashanah', Greetings::for_day( new DateTimeImmutable( '2027-10-02', wp_timezone() ) )['holiday'] );
	}

	/**
	 * A holiday greeting can be edited; an empty text restores the preset.
	 */
	public function test_edited_holiday_greeting(): void {
		$settings                           = Settings::all();
		$settings['greeting_holiday_texts'] = array( 'rosh_hashanah' => 'Eigener Gruß {hebrew_year}' );

		Settings::save( $settings );

		$this->assertSame( 'Eigener Gruß 5788', Greetings::for_day( new DateTimeImmutable( '2027-10-02', wp_timezone() ) )['text'] );
		$this->assertSame( Greetings::preset()['holidays']['easter'], Greetings::pool()['holidays']['easter'] );
	}

	/**
	 * Startpage's shortcut is s.
	 */
	public function test_startpage_shortcut(): void {
		$this->assertSame( 'startpage', Search::parse( '@s linux', 'brave' )['engine'] );
	}

	/**
	 * Suggestions always come from Startpage.
	 */
	public function test_suggestions_come_from_startpage(): void {
		$this->assertSame( 'www.startpage.com', wp_parse_url( Suggest::provider_url( 'linux' ), PHP_URL_HOST ) );
		$this->assertStringContainsString( 'q=linux', Suggest::provider_url( 'linux' ) );
	}

	/**
	 * The page's icon is the site's, or WordPress's own.
	 */
	public function test_icon_is_the_site_icon(): void {
		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$this->assertStringEndsWith( '/favicon.ico', Renderer::view()['icon'] );
	}

	/**
	 * The content policy has no unsafe-inline and hashes the inline styles.
	 */
	public function test_content_security_policy(): void {
		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$policy = Renderer::content_security_policy( Renderer::view() );

		$this->assertStringNotContainsString( 'unsafe-inline', $policy );
		$this->assertStringContainsString( "frame-ancestors 'none'", $policy );
		$this->assertStringContainsString( "base-uri 'none'", $policy );
		$this->assertStringContainsString( "script-src 'self'", $policy );
		$this->assertStringContainsString( Renderer::hash( Renderer::view()['style'] ), $policy );
	}

	/**
	 * A flat list from before groups becomes a bar: links with the same group name make one entry, where the first of them is.
	 */
	public function test_bar_is_built_from_a_flat_list(): void {
		$link = static fn( string $title, string $group ): array => array(
			'title' => $title,
			'url'   => 'https://example.com/' . $title,
			'icon'  => '',
			'group' => $group,
		);

		$bar = Settings::bar_from_favorites(
			array(
				$link( 'a', '' ),
				$link( 'b', 'Work' ),
				$link( 'c', '' ),
				$link( 'd', 'work' ),
				$link( 'e', 'Play' ),
			)
		);

		$this->assertSame( array( 'link', 'group', 'link', 'group' ), array_column( $bar, 'type' ) );
		$this->assertSame( 'Work', $bar[1]['name'] );
		$this->assertSame( array( 'b', 'd' ), array_column( $bar[1]['links'], 'title' ) );
		$this->assertSame( 'Play', $bar[3]['name'] );
		$this->assertSame( 0, $bar[1]['icon'] );
		$this->assertSame( $bar[1]['id'], Settings::bar_from_favorites( array( $link( 'x', 'WORK' ) ) )[0]['id'], 'The id follows the name.' );
		$this->assertCount( 5, Settings::links( $bar ) );
	}

	/**
	 * Settings saved before the bar existed still show their favourites.
	 */
	public function test_old_favorites_are_still_shown(): void {
		update_option(
			Settings::OPTION,
			array(
				'favorites' => array(
					array(
						'title' => 'Old',
						'url'   => 'https://example.com/',
						'icon'  => '',
					),
					array(
						'title' => 'Grouped',
						'url'   => 'https://example.org/',
						'icon'  => '',
						'group' => 'Work',
					),
				),
			)
		);
		Settings::flush();

		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$bar = Renderer::view()['bar'];

		$this->assertSame( array( 'link', 'group' ), array_column( $bar, 'type' ) );
		$this->assertSame( 'Work', $bar[1]['name'] );
		$this->assertSame( '', $bar[1]['icon'] );
	}

	/**
	 * The posted bar is cleaned, limited, and keeps what has an address.
	 */
	public function test_clean_bar(): void {
		$errors = array();

		$bar = Settings::clean_bar(
			array(
				array(
					'type'  => 'link',
					'title' => ' <b>Home</b> ',
					'url'   => 'example.com',
					'icon'  => '',
				),
				array(
					'type'  => 'link',
					'title' => '',
					'url'   => '',
				),
				array(
					'type'  => 'link',
					'title' => 'Bad',
					'url'   => 'javascript:alert(1)',
				),
				array(
					'type'       => 'group',
					'id'         => 'g0a1b2c',
					'name'       => '  Work  ',
					'group_icon' => '0',
					'links'      => array(
						array(
							'title' => 'One',
							'url'   => 'https://example.org/1',
						),
						array(
							'title' => '',
							'url'   => '',
						),
					),
				),
				array(
					'type'  => 'group',
					'name'  => '',
					'links' => array(),
				),
			),
			$errors
		);

		$this->assertSame( array( 'link', 'group' ), array_column( $bar, 'type' ), 'Empty rows and the spare group are dropped.' );
		$this->assertSame( 'Home', $bar[0]['title'] );
		$this->assertSame( 'https://example.com', $bar[0]['url'] );
		$this->assertSame( 'g0a1b2c', $bar[1]['id'], 'A known id stays.' );
		$this->assertSame( 'Work', $bar[1]['name'] );
		$this->assertCount( 1, $bar[1]['links'] );
		$this->assertCount( 1, $errors, 'Only the bad address is reported.' );
	}

	/**
	 * A group without a name is called "Group", gets an id, and an image that is no image is dropped.
	 */
	public function test_clean_bar_group_defaults(): void {
		$errors = array();

		$bar = Settings::clean_bar(
			array(
				array(
					'type'       => 'group',
					'id'         => 'nonsense',
					'name'       => '',
					'group_icon' => '999999',
					'links'      => array(
						array(
							'title' => 'A',
							'url'   => 'https://example.com',
						),
					),
				),
			),
			$errors
		);

		$this->assertSame( 'Group', $bar[0]['name'] );
		$this->assertMatchesRegularExpression( '/^g[0-9a-f]{6}$/', $bar[0]['id'] );
		$this->assertSame( 0, $bar[0]['icon'] );
		$this->assertCount( 1, $errors );
	}

	/**
	 * Over the limits, links and groups are cut, and a surplus group gives its links to the bar.
	 */
	public function test_clean_bar_limits(): void {
		$errors = array();
		$posted = array();

		for ( $i = 0; $i < Settings::MAX_GROUPS + 2; $i++ ) {
			$posted[] = array(
				'type'  => 'group',
				'name'  => 'G' . $i,
				'links' => array(
					array(
						'title' => 'L' . $i,
						'url'   => 'https://example.com/' . $i,
					),
				),
			);
		}

		$bar = Settings::clean_bar( $posted, $errors );

		$this->assertCount( Settings::MAX_GROUPS, array_filter( $bar, static fn( $entry ) => 'group' === $entry['type'] ) );
		$this->assertCount( Settings::MAX_GROUPS + 2, Settings::links( $bar ), 'No link is lost with a surplus group.' );

		$errors = array();
		$posted = array();

		for ( $i = 0; $i < Settings::MAX_FAVORITES + 5; $i++ ) {
			$posted[] = array(
				'type'  => 'link',
				'title' => 'L' . $i,
				'url'   => 'https://example.com/' . $i,
			);
		}

		$this->assertCount( Settings::MAX_FAVORITES, Settings::links( Settings::clean_bar( $posted, $errors ) ) );
		$this->assertCount( 1, $errors );
	}

	/**
	 * A group shows its own image when it has one, the standard symbol when not.
	 */
	public function test_group_icon_on_the_page(): void {
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		$settings        = Settings::all();
		$settings['bar'] = array(
			array(
				'type'  => 'group',
				'id'    => 'g000001',
				'name'  => 'Plain',
				'icon'  => 0,
				'links' => array(
					array(
						'title' => 'A',
						'url'   => 'https://example.com/a',
						'icon'  => '',
					),
				),
			),
			array(
				'type'  => 'group',
				'id'    => 'g000002',
				'name'  => 'Pictured',
				'icon'  => $image,
				'links' => array(
					array(
						'title' => 'B',
						'url'   => 'https://example.com/b',
						'icon'  => '',
					),
				),
			),
			array(
				'type'  => 'group',
				'id'    => 'g000003',
				'name'  => 'Empty',
				'icon'  => 0,
				'links' => array(),
			),
		);
		Settings::save( $settings );

		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$bar = Renderer::view()['bar'];

		$this->assertCount( 2, $bar, 'A group without links is not shown.' );
		$this->assertSame( '', $bar[0]['icon'] );
		$this->assertStringContainsString( 'canola', $bar[1]['icon'] );

		ob_start();
		require \OwnPremises\NewTab\PLUGIN_DIR . 'templates/new-tab.php';
		$html = ob_get_clean();

		$this->assertSame( 1, substr_count( $html, '<img class="op-bar__group-icon"' ) );
		$this->assertSame( 1, substr_count( $html, '<span class="op-bar__group-icon"' ) );
	}

	/**
	 * Separators at the edges and doubled ones are dropped, the rest stays, and they are no links.
	 */
	public function test_clean_bar_separators(): void {
		$errors = array();
		$link   = static fn( string $n ): array => array(
			'type'  => 'link',
			'title' => $n,
			'url'   => 'https://example.com/' . $n,
		);
		$line   = array( 'type' => 'separator' );

		$bar = Settings::clean_bar(
			array(
				$line,
				$link( 'a' ),
				$line,
				$line,
				$link( 'b' ),
				array(
					'type'  => 'group',
					'name'  => 'G',
					'links' => array( $line, $link( 'c' ), $line, $link( 'd' ), $line ),
				),
				$line,
			),
			$errors
		);

		$this->assertSame( array( 'link', 'separator', 'link', 'group' ), array_column( $bar, 'type' ) );
		$this->assertSame( array( 'link', 'separator', 'link' ), array_column( $bar[3]['links'], 'type' ), 'A group too.' );
		$this->assertCount( 4, Settings::links( $bar ), 'Separators are no links.' );
		$this->assertSame( array(), $errors );
	}

	/**
	 * There is a limit for separators, reported once, that leaves the links alone.
	 */
	public function test_clean_bar_separator_limit(): void {
		$errors = array();
		$posted = array();

		for ( $i = 0; $i < Settings::MAX_SEPARATORS + 5; $i++ ) {
			$posted[] = array(
				'type'  => 'link',
				'title' => 'L' . $i,
				'url'   => 'https://example.com/' . $i,
			);
			$posted[] = array( 'type' => 'separator' );
		}

		$bar = Settings::clean_bar( $posted, $errors );

		$this->assertCount( Settings::MAX_SEPARATORS, array_filter( $bar, static fn( $entry ) => 'separator' === $entry['type'] ) );
		$this->assertCount( Settings::MAX_SEPARATORS + 5, Settings::links( $bar ) );
		$this->assertCount( 1, $errors );
	}

	/**
	 * A link has a title and an address; an icon address that comes along is not kept, and does not change the icon.
	 */
	public function test_link_has_no_icon_of_its_own(): void {
		$errors = array();
		$bar    = Settings::clean_bar(
			array(
				array(
					'type'  => 'link',
					'title' => 'A',
					'url'   => 'https://example.com/',
					'icon'  => 'https://cdn.example.net/own.png',
				),
			),
			$errors
		);

		$this->assertSame( array( 'type', 'title', 'url' ), array_keys( $bar[0] ) );

		$plain = array(
			'title' => 'A',
			'url'   => 'https://example.com/',
		);

		$this->assertSame( \OwnPremises\NewTab\Favicons::src( $plain ), \OwnPremises\NewTab\Favicons::src( $plain + array( 'icon' => 'https://cdn.example.net/own.png' ) ) );
	}

	/**
	 * The page prints separators in the bar and in a group, and not at an edge.
	 */
	public function test_separators_on_the_page(): void {
		$link = static fn( string $n ): array => array(
			'type'  => 'link',
			'title' => $n,
			'url'   => 'https://example.com/' . $n,
		);
		$line = array( 'type' => 'separator' );

		$settings        = Settings::all();
		$settings['bar'] = array(
			$line,
			$link( 'a' ),
			$line,
			array(
				'type'  => 'group',
				'id'    => 'g000001',
				'name'  => 'G',
				'icon'  => 0,
				'links' => array( $link( 'b' ), $line, $link( 'c' ) ),
			),
			$link( 'd' ),
			$line,
		);
		Settings::save( $settings );

		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$bar = Renderer::view()['bar'];

		$this->assertSame( array( 'link', 'separator', 'group', 'link' ), array_column( $bar, 'type' ) );

		ob_start();
		require \OwnPremises\NewTab\PLUGIN_DIR . 'templates/new-tab.php';
		$html = ob_get_clean();

		$this->assertSame( 1, substr_count( $html, 'class="op-bar__item op-bar__sep"' ), 'One line in the bar: the ones at the edges are gone.' );
		$this->assertSame( 1, substr_count( $html, '<li class="op-bar__sep" role="separator">' ), 'One line in the group.' );
	}

	/**
	 * The manager starts from the bar, with the icons the page shows and the limits.
	 */
	public function test_manager_data(): void {
		$data = \OwnPremises\NewTab\Settings_Tab::manager_data(
			array(
				array(
					'type'  => 'link',
					'title' => 'A',
					'url'   => 'https://example.com/',
				),
				array( 'type' => 'separator' ),
				array(
					'type'  => 'group',
					'id'    => 'g000001',
					'name'  => 'G',
					'icon'  => 0,
					'links' => array(
						array(
							'type'  => 'link',
							'title' => 'B',
							'url'   => 'https://example.org/',
						),
					),
				),
			)
		);

		$this->assertSame( array( 'link', 'separator', 'group' ), array_column( $data['bar'], 'type' ) );
		$this->assertStringStartsWith( 'data:image/svg+xml', $data['bar'][0]['favicon'], 'A letter until the icon is fetched.' );
		$this->assertSame( '', $data['bar'][2]['iconUrl'] );
		$this->assertSame( Settings::MAX_FAVORITES, $data['limits']['links'] );
		$this->assertSame( Settings::MAX_SEPARATORS, $data['limits']['separators'] );
		$this->assertNotEmpty( $data['i18n']['status'] );
	}

	/**
	 * A page title is fetched for a link without one, and only from an HTML answer.
	 */
	public function test_page_title(): void {
		$answer = array( 'body' => '<html><head><title> Hello &amp; welcome </title></head></html>', 'type' => 'text/html; charset=utf-8' );

		add_filter(
			'pre_http_request',
			static function () use ( &$answer ) {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => $answer['body'],
					'headers'  => array( 'content-type' => $answer['type'] ),
				);
			}
		);

		$this->assertSame( 'Hello & welcome', \OwnPremises\NewTab\Favicons::page_title( 'https://example.com/' ) );

		$answer = array( 'body' => '<title>Not a page</title>', 'type' => 'application/json' );
		$this->assertSame( '', \OwnPremises\NewTab\Favicons::page_title( 'https://example.com/' ) );

		$answer = array( 'body' => '<title>' . str_repeat( 'x', 200 ) . '</title>', 'type' => 'text/html' );
		$this->assertSame( 60, mb_strlen( \OwnPremises\NewTab\Favicons::page_title( 'https://example.com/' ) ) );

		$this->assertSame( '', \OwnPremises\NewTab\Favicons::page_title( 'ftp://example.com/' ) );
	}

	/**
	 * A public page is an app; a private or protected one is not.
	 */
	public function test_pwa_only_for_a_public_page(): void {
		$this->set_permalink_structure( '/%postname%/' );

		$this->assertTrue( PWA::enabled() );
		$this->assertSame( '/start/', PWA::scope() );

		wp_update_post(
			array(
				'ID'            => $this->page_id,
				'post_password' => 'secret',
			)
		);
		$this->assertFalse( PWA::enabled() );

		wp_update_post(
			array(
				'ID'            => $this->page_id,
				'post_password' => '',
			)
		);
		Visibility::set( $this->page_id, Visibility::VISIBILITY_PRIVATE );
		$this->assertFalse( PWA::enabled() );
	}

	/**
	 * Without a pretty address there is no path to be the scope of a worker.
	 */
	public function test_pwa_needs_a_pretty_permalink(): void {
		$this->set_permalink_structure( '' );

		$this->assertFalse( PWA::enabled() );
	}

	/**
	 * The manifest is named after the site and starts at the page.
	 */
	public function test_manifest(): void {
		$this->set_permalink_structure( '/%postname%/' );

		$manifest = PWA::manifest();

		$this->assertSame( '/start/', $manifest['start_url'] );
		$this->assertSame( '/start/', $manifest['scope'] );
		$this->assertSame( 'standalone', $manifest['display'] );
		$this->assertSame( get_bloginfo( 'name' ), $manifest['name'] );
		$this->assertStringNotContainsString( 'Neuer Tab', (string) wp_json_encode( $manifest ) );
	}

	/**
	 * The worker has its names filled in, and keeps only what the server marks.
	 */
	public function test_worker_is_filled_in(): void {
		$this->set_permalink_structure( '/%postname%/' );

		$worker = PWA::worker();

		$this->assertStringNotContainsString( '__CACHE__', $worker );
		$this->assertStringNotContainsString( '__PAGE__', $worker );
		$this->assertStringContainsString( '"/start/"', $worker );
		$this->assertStringContainsString( '"' . PWA::HEADER . '"', $worker );
		$this->assertStringContainsString( 'new-tab.js?ver=', $worker );
	}

	/**
	 * A page the browser may keep carries no nonce; one it may not, does.
	 */
	public function test_cacheable_page_has_no_nonce(): void {
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$view = Renderer::view();

		$this->assertTrue( $view['config']['pwa']['enabled'] );
		$this->assertSame( '', $view['config']['rest']['nonce'] );
		$this->assertNotSame( '', $view['pwa'] );

		$this->reset_renderer();
		wp_update_post(
			array(
				'ID'            => $this->page_id,
				'post_password' => 'secret',
			)
		);
		wp_set_current_user( self::factory()->user->create() );
		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$view = Renderer::view();

		$this->assertFalse( $view['config']['pwa']['enabled'] );
		$this->assertNotSame( '', $view['config']['rest']['nonce'] );
		$this->assertSame( '', $view['pwa'] );
	}

	/**
	 * The policy names the worker and the manifest.
	 */
	public function test_content_security_policy_covers_the_app(): void {
		$this->go_to( get_permalink( $this->page_id ) );
		Renderer::take_over();

		$policy = Renderer::content_security_policy( Renderer::view() );

		$this->assertStringContainsString( "worker-src 'self'", $policy );
		$this->assertStringContainsString( "manifest-src 'self'", $policy );
	}

	/**
	 * The suggestion route is limited, and talks to nobody in the test.
	 */
	public function test_suggest_rate_limit(): void {
		$calls = 0;

		add_filter(
			'pre_http_request',
			static function () use ( &$calls ) {
				++$calls;

				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '["q",["one","two"]]',
					'headers'  => array(),
				);
			}
		);

		$last = null;

		for ( $i = 0; $i <= Suggest::RATE_LIMIT; $i++ ) {
			$request = new WP_REST_Request( 'GET', '/ownpremises-new-tab/v1/suggest' );
			$request->set_query_params( array( 'q' => 'query' . $i ) );

			$last = rest_get_server()->dispatch( $request );
		}

		$this->assertSame( 429, $last->get_status() );
		$this->assertSame( Suggest::RATE_LIMIT, $calls );
	}

	/**
	 * A cached answer does not ask the provider again.
	 */
	public function test_suggest_is_cached(): void {
		$calls = 0;

		add_filter(
			'pre_http_request',
			static function () use ( &$calls ) {
				++$calls;

				return array(
					'response' => array( 'code' => 200 ),
					'body'     => '["linux",["linux mint","linux kernel"]]',
					'headers'  => array(),
				);
			}
		);

		$this->assertSame( array( 'linux mint', 'linux kernel' ), Suggest::lookup( 'linux' ) );
		$this->assertSame( array( 'linux mint', 'linux kernel' ), Suggest::lookup( 'linux' ) );
		$this->assertSame( 1, $calls );
	}

	/**
	 * Over-long and empty queries get nothing.
	 */
	public function test_suggest_input_is_bounded(): void {
		add_filter(
			'pre_http_request',
			static fn() => array(
				'response' => array( 'code' => 200 ),
				'body'     => '["q",[]]',
				'headers'  => array(),
			)
		);

		$request = new WP_REST_Request( 'GET', '/ownpremises-new-tab/v1/suggest' );
		$request->set_query_params( array( 'q' => str_repeat( 'a', 500 ) ) );

		$response = rest_get_server()->dispatch( $request );

		// Either refused outright or cut to the limit; never passed on whole.
		if ( 200 === $response->get_status() ) {
			$this->assertLessThanOrEqual( Search::MAX_LENGTH, mb_strlen( (string) $response->get_data()[0] ) );
		} else {
			$this->assertSame( 400, $response->get_status() );
		}
	}

	/**
	 * Icons accept raster formats only.
	 */
	public function test_icons_refuse_svg(): void {
		$this->assertSame( 'png', \OwnPremises\NewTab\Favicons::sniff( "\x89PNG\r\n\x1a\n...." ) );
		$this->assertSame( 'ico', \OwnPremises\NewTab\Favicons::sniff( "\x00\x00\x01\x00...." ) );
		$this->assertSame( '', \OwnPremises\NewTab\Favicons::sniff( '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' ) );
		$this->assertSame( '', \OwnPremises\NewTab\Favicons::sniff( '<?xml version="1.0"?><svg/>' ) );
	}

	/**
	 * Search templates need https and the placeholder.
	 */
	public function test_template_validation(): void {
		$this->assertTrue( Settings::is_valid_template( 'https://example.com/?q={q}' ) );
		$this->assertFalse( Settings::is_valid_template( 'http://example.com/?q={q}' ) );
		$this->assertFalse( Settings::is_valid_template( 'https://example.com/' ) );
		$this->assertFalse( Settings::is_valid_template( 'javascript:alert({q})' ) );
		$this->assertSame( '', Settings::clean_url( 'javascript:alert(1)' ) );
		$this->assertSame( 'https://example.com', Settings::clean_url( 'example.com' ) );
	}

	/**
	 * The admin bar button is named like the page it opens.
	 */
	public function test_admin_bar_button_uses_the_page_title(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		wp_update_post(
			array(
				'ID'         => $this->page_id,
				'post_title' => 'Mein Start',
			)
		);

		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';

		$bar = new WP_Admin_Bar();
		Admin_Bar::add_node( $bar );

		$node = $bar->get_node( 'ownpremises-new-tab' );
		$this->assertNotNull( $node );
		$this->assertStringContainsString( 'Mein Start', $node->title );
	}
}

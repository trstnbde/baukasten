<?php
/**
 * Stored settings.
 *
 * @package OwnPremises\NewTab
 */

namespace OwnPremises\NewTab;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, completes and validates the addon's options.
 *
 * Three options, kept apart on purpose:
 *
 * - `ownpremises_new_tab_page`: which page it is. Registered in the `reading`
 *   group by `Page_Setting`, next to the homepage and the posts page.
 * - `ownpremises_new_tab_settings`: everything else, autoloaded, because the
 *   page reads it on every request.
 * - `ownpremises_new_tab_unsplash_key`: the Unsplash access key, not autoloaded,
 *   so it is not in memory on every request of the site and is only ever read
 *   by the one request that talks to Unsplash.
 */
final class Settings {

	/**
	 * Option holding the page ID.
	 */
	const OPTION_PAGE = 'ownpremises_new_tab_page';

	/**
	 * Option holding everything else.
	 */
	const OPTION = 'ownpremises_new_tab_settings';

	/**
	 * Option holding the Unsplash access key.
	 */
	const OPTION_KEY = 'ownpremises_new_tab_unsplash_key';

	/**
	 * Background modes.
	 */
	const BACKGROUNDS = array( 'media', 'unsplash', 'off' );

	/**
	 * Orientations the Unsplash API accepts, plus `any`.
	 */
	const ORIENTATIONS = array( 'landscape', 'portrait', 'squarish', 'any' );

	/**
	 * The format of an Unsplash access key.
	 */
	const KEY_PATTERN = '/^[A-Za-z0-9_-]{20,100}$/';

	/**
	 * Most favourites the bar takes.
	 */
	const MAX_FAVORITES = 40;

	/**
	 * Most groups the bar takes.
	 */
	const MAX_GROUPS = 10;

	/**
	 * Most separator lines the bar takes.
	 */
	const MAX_SEPARATORS = 20;

	/**
	 * Longest group name, in characters.
	 */
	const MAX_GROUP_NAME = 30;

	/**
	 * Settings of this request, completed with the defaults.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * The engines that ship, in the order of the menu.
	 *
	 * `{q}` stands for the search terms. Each was checked on 24 October 2026
	 * for whether its language parameter actually changes the interface; see
	 * the plugin README.
	 *
	 * @return array<string, array{badge: string, label: string, shortcut: string, template: string, enabled: bool}> Engines keyed by id.
	 */
	public static function default_engines(): array {
		return array(
			'startpage'  => array(
				'badge'    => 'S',
				'label'    => 'Startpage',
				'shortcut' => 's',
				'template' => 'https://www.startpage.com/sp/search?query={q}&cat=web&language=deutsch&lui=deutsch',
				'enabled'  => true,
			),
			'brave'      => array(
				'badge'    => 'B',
				'label'    => 'Brave',
				'shortcut' => 'b',
				'template' => 'https://search.brave.com/search?q={q}&source=web&lang=de&country=de',
				'enabled'  => true,
			),
			'google_ai'  => array(
				'badge'    => 'G',
				'label'    => 'Google KI-Modus',
				'shortcut' => 'g',
				'template' => 'https://www.google.com/search?q={q}&udm=50&hl=de&gl=de',
				'enabled'  => true,
			),
			'perplexity' => array(
				'badge'    => 'P',
				'label'    => 'Perplexity',
				'shortcut' => 'p',
				'template' => 'https://www.perplexity.ai/search?q={q}',
				'enabled'  => true,
			),
			'yandex'     => array(
				'badge'    => 'Y',
				'label'    => 'Yandex',
				'shortcut' => 'y',
				'template' => 'https://yandex.com/search/?text={q}&lang=de',
				'enabled'  => true,
			),
		);
	}

	/**
	 * Defaults for the settings option.
	 *
	 * @return array<string, mixed> Defaults.
	 */
	public static function defaults(): array {
		return array(
			'default_engine'         => 'startpage',
			'engines'                => self::default_engines(),
			'background'             => 'media',
			'media_ids'              => array(),
			'unsplash_query'         => 'wallpapers,nature',
			'unsplash_orientation'   => 'landscape',
			'unsplash_app_name'      => '',
			'interval'               => 10,
			'bar'                    => array(),
			// Before groups there was only this flat list; read for migration, never written again.
			'favorites'              => array(),
			'greeting'               => true,
			'greeting_holidays'      => true,
			'greeting_custom'        => '',
			'greeting_holiday_texts' => array(),
		);
	}

	/**
	 * All settings, completed with the defaults.
	 *
	 * @return array<string, mixed> Settings.
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );
			$stored = is_array( $stored ) ? $stored : array();

			$settings            = array_merge( self::defaults(), array_intersect_key( $stored, self::defaults() ) );
			$settings['engines'] = self::complete_engines( is_array( $settings['engines'] ) ? $settings['engines'] : array() );
			$settings['bar']     = self::complete_bar( $settings );

			self::$cache = $settings;
		}

		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed Value, or null for an unknown name.
	 */
	public static function get( string $key ) {
		$all = self::all();

		return $all[ $key ] ?? null;
	}

	/**
	 * Stores the settings.
	 *
	 * @param array<string, mixed> $settings Validated settings.
	 * @return void
	 */
	public static function save( array $settings ): void {
		update_option( self::OPTION, array_intersect_key( $settings, self::defaults() ), true );

		self::$cache = null;
	}

	/**
	 * Forgets what this request has read, after something else wrote the option.
	 *
	 * @return void
	 */
	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * The selected page.
	 *
	 * @return int Page ID, or 0.
	 */
	public static function page_id(): int {
		return absint( get_option( self::OPTION_PAGE, 0 ) );
	}

	/**
	 * The Unsplash access key.
	 *
	 * @return string Key, or an empty string.
	 */
	public static function unsplash_key(): string {
		$key = get_option( self::OPTION_KEY, '' );

		return is_string( $key ) ? $key : '';
	}

	/**
	 * The engines that are switched on, in menu order.
	 *
	 * @return array<string, array{badge: string, label: string, shortcut: string, template: string, enabled: bool}> Engines keyed by id.
	 */
	public static function active_engines(): array {
		$active = array_filter(
			(array) self::get( 'engines' ),
			static fn( $engine ): bool => ! empty( $engine['enabled'] )
		);

		if ( array() === $active ) {
			// Nothing switched on is a misconfiguration, not a wish for a
			// search box that cannot search.
			$defaults = self::default_engines();

			return array( 'startpage' => $defaults['startpage'] );
		}

		return $active;
	}

	/**
	 * The engine a search goes to when nothing else is chosen.
	 *
	 * @return string Engine id.
	 */
	public static function default_engine(): string {
		$active = self::active_engines();
		$chosen = (string) self::get( 'default_engine' );

		return isset( $active[ $chosen ] ) ? $chosen : (string) array_key_first( $active );
	}

	/**
	 * Puts every shipped engine into a stored list, keeping what was edited.
	 *
	 * Engines are edited, never added or removed, so the list always has the
	 * same ids in the same order.
	 *
	 * @param array<string, mixed> $stored Stored engines.
	 * @return array<string, array{badge: string, label: string, shortcut: string, template: string, enabled: bool}> Complete list.
	 */
	private static function complete_engines( array $stored ): array {
		$engines = array();

		foreach ( self::default_engines() as $id => $default ) {
			$engine = isset( $stored[ $id ] ) && is_array( $stored[ $id ] ) ? $stored[ $id ] : array();

			$engines[ $id ] = array(
				'badge'    => $default['badge'],
				'label'    => isset( $engine['label'] ) && '' !== $engine['label'] ? (string) $engine['label'] : $default['label'],
				'shortcut' => isset( $engine['shortcut'] ) ? (string) $engine['shortcut'] : $default['shortcut'],
				'template' => isset( $engine['template'] ) && '' !== $engine['template'] ? (string) $engine['template'] : $default['template'],
				'enabled'  => isset( $engine['enabled'] ) ? (bool) $engine['enabled'] : $default['enabled'],
			);
		}

		return $engines;
	}

	/**
	 * Whether a search template is acceptable.
	 *
	 * HTTPS only, and the placeholder has to be there: a template without
	 * `{q}` sends every search to the same page.
	 *
	 * @param string $template Template.
	 * @return bool True when it can be used.
	 */
	public static function is_valid_template( string $template ): bool {
		if ( ! str_contains( $template, '{q}' ) ) {
			return false;
		}

		$probe = str_replace( '{q}', 'probe', $template );

		return 'https' === wp_parse_url( $probe, PHP_URL_SCHEME )
			&& '' !== (string) wp_parse_url( $probe, PHP_URL_HOST )
			&& esc_url_raw( $probe, array( 'https' ) ) === $probe;
	}

	/**
	 * The favourites bar of a settings array.
	 *
	 * Settings saved before the bar had groups hold a flat `favorites` list;
	 * until the tab saves them again, the bar is built from it, so nothing has
	 * to be migrated and nothing is lost.
	 *
	 * @param array<string, mixed> $settings Settings with the defaults merged in.
	 * @return array<int, array<string, mixed>> Bar entries.
	 */
	private static function complete_bar( array $settings ): array {
		$bar = is_array( $settings['bar'] ) ? array_values( $settings['bar'] ) : array();

		if ( array() === $bar && ! empty( $settings['favorites'] ) && is_array( $settings['favorites'] ) ) {
			return self::bar_from_favorites( $settings['favorites'] );
		}

		return $bar;
	}

	/**
	 * Builds bar entries from a flat list of favourites.
	 *
	 * A link without a group is an entry of its own. A group is one entry too,
	 * placed where its first link is, holding all of its links in list order.
	 * Names match without regard to case. The id is derived from the name, so
	 * the same list always gives the same ids.
	 *
	 * @param array<int, array<string, mixed>> $favorites Favourites in list order, each with an optional `group` name.
	 * @return array<int, array<string, mixed>> Bar entries.
	 */
	public static function bar_from_favorites( array $favorites ): array {
		$bar     = array();
		$indexes = array();

		foreach ( $favorites as $favorite ) {
			if ( ! is_array( $favorite ) ) {
				continue;
			}

			$link = array(
				'title' => (string) ( $favorite['title'] ?? '' ),
				'url'   => (string) ( $favorite['url'] ?? '' ),
			);
			$name = self::clean_group( (string) ( $favorite['group'] ?? '' ) );

			if ( '' === $name ) {
				$bar[] = array( 'type' => 'link' ) + $link;

				continue;
			}

			$key = mb_strtolower( $name );

			if ( ! isset( $indexes[ $key ] ) ) {
				$indexes[ $key ] = count( $bar );
				$bar[]           = array(
					'type'  => 'group',
					'id'    => 'g' . substr( md5( $key ), 0, 6 ),
					'name'  => $name,
					'icon'  => 0,
					'links' => array(),
				);
			}

			$bar[ $indexes[ $key ] ]['links'][] = $link;
		}

		return $bar;
	}

	/**
	 * Every link of a bar, groups flattened, in bar order.
	 *
	 * @param array<int, array<string, mixed>> $bar Bar entries.
	 * @return array<int, array{title: string, url: string}> Links.
	 */
	public static function links( array $bar ): array {
		$links = array();

		foreach ( $bar as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$members = 'group' === ( $entry['type'] ?? '' ) ? (array) ( $entry['links'] ?? array() ) : array( $entry );

			foreach ( $members as $member ) {
				if ( is_array( $member ) && ! empty( $member['url'] ) ) {
					$links[] = array(
						'title' => (string) ( $member['title'] ?? '' ),
						'url'   => (string) $member['url'],
					);
				}
			}
		}

		return $links;
	}

	/**
	 * Validates the bar as the settings tab posts it.
	 *
	 * Entries are `{type: link, title, url}`, `{type: separator}` or `{type:
	 * group, id, name, group_icon, links: [...]}`; the links of a group may be
	 * separators too. A link without an address is dropped with a message, one
	 * without anything silently. Over the limits, the rest is left out; a group
	 * over the limit gives its links to the bar instead of losing them.
	 * Separators at the start or end of a list, and doubled ones, are dropped.
	 *
	 * @param array<int|string, mixed> $posted Posted entries, already unslashed.
	 * @param string[]                 $errors Messages, appended to.
	 * @return array<int, array<string, mixed>> Bar entries.
	 */
	public static function clean_bar( array $posted, array &$errors ): array {
		$bar        = array();
		$ids        = array();
		$groups     = 0;
		$count      = 0;
		$separators = 0;
		$link_limit = false;
		$group_hit  = false;
		$line_limit = false;

		$take = static function ( $row ) use ( &$count, &$separators, &$link_limit, &$line_limit, &$errors ): ?array {
			if ( ! is_array( $row ) ) {
				return null;
			}

			if ( 'separator' === ( $row['type'] ?? '' ) ) {
				if ( $separators >= self::MAX_SEPARATORS ) {
					if ( ! $line_limit ) {
						/* translators: %d: maximum number of separator lines. */
						$errors[]   = sprintf( __( 'Only the first %d separator lines were kept.', 'ownpremises-new-tab' ), self::MAX_SEPARATORS );
						$line_limit = true;
					}

					return null;
				}

				++$separators;

				return array( 'type' => 'separator' );
			}

			$link = self::clean_link( $row, $errors );

			if ( null === $link ) {
				return null;
			}

			if ( $count >= self::MAX_FAVORITES ) {
				if ( ! $link_limit ) {
					/* translators: %d: maximum number of links. */
					$errors[]   = sprintf( __( 'Only the first %d links were kept.', 'ownpremises-new-tab' ), self::MAX_FAVORITES );
					$link_limit = true;
				}

				return null;
			}

			++$count;

			return array( 'type' => 'link' ) + $link;
		};

		foreach ( $posted as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			if ( 'group' !== ( $entry['type'] ?? '' ) ) {
				$item = $take( $entry );

				if ( null !== $item ) {
					$bar[] = $item;
				}

				continue;
			}

			$members = array();

			foreach ( is_array( $entry['links'] ?? null ) ? $entry['links'] : array() as $row ) {
				$item = $take( $row );

				if ( null !== $item ) {
					$members[] = $item;
				}
			}

			$members = self::trim_separators( $members );
			$name    = self::clean_group( (string) ( $entry['name'] ?? '' ) );

			if ( '' === $name && array() === $members ) {
				continue; // A spare group nobody filled in.
			}

			if ( $groups >= self::MAX_GROUPS ) {
				if ( ! $group_hit ) {
					/* translators: %d: maximum number of groups. */
					$errors[]  = sprintf( __( 'Only the first %d groups were kept; the links of the others are now in the bar.', 'ownpremises-new-tab' ), self::MAX_GROUPS );
					$group_hit = true;
				}

				foreach ( $members as $member ) {
					$bar[] = $member;
				}

				continue;
			}

			$id = (string) ( $entry['id'] ?? '' );

			if ( ! preg_match( '/^g[0-9a-f]{6}$/', $id ) || isset( $ids[ $id ] ) ) {
				$id = 'g' . bin2hex( random_bytes( 3 ) );
			}

			$icon = absint( $entry['group_icon'] ?? 0 );

			if ( 0 < $icon && ! wp_attachment_is_image( $icon ) ) {
				$errors[] = sprintf(
					/* translators: %s: group name. */
					__( 'The image chosen for the group "%s" is gone; the standard icon is used.', 'ownpremises-new-tab' ),
					'' !== $name ? $name : __( 'Group', 'ownpremises-new-tab' )
				);
				$icon = 0;
			}

			$ids[ $id ] = true;
			++$groups;

			$bar[] = array(
				'type'  => 'group',
				'id'    => $id,
				'name'  => '' !== $name ? $name : __( 'Group', 'ownpremises-new-tab' ),
				'icon'  => $icon,
				'links' => $members,
			);
		}

		return self::trim_separators( $bar );
	}

	/**
	 * Drops separators at the start and end of a list, and doubled ones.
	 *
	 * A line with nothing on one side is no line.
	 *
	 * @param array<int, array<string, mixed>> $entries Bar entries, or the links of a group.
	 * @return array<int, array<string, mixed>> The entries without them.
	 */
	public static function trim_separators( array $entries ): array {
		$out        = array();
		$after_line = true; // True at the start: nothing before a first separator.

		foreach ( $entries as $entry ) {
			$is_line = 'separator' === ( $entry['type'] ?? '' );

			if ( $is_line && $after_line ) {
				continue;
			}

			$out[]      = $entry;
			$after_line = $is_line;
		}

		$last = array_pop( $out );

		if ( null !== $last && 'separator' !== ( $last['type'] ?? '' ) ) {
			$out[] = $last;
		}

		return $out;
	}

	/**
	 * Validates one posted link.
	 *
	 * Only a title and an address: the icon of a link is always the one of its
	 * site (or a letter), never one typed in.
	 *
	 * @param array<string, mixed> $row    Posted title and address.
	 * @param string[]             $errors Messages, appended to.
	 * @return array{title: string, url: string}|null The link, or null when it is empty or unusable.
	 */
	private static function clean_link( array $row, array &$errors ): ?array {
		$title = mb_substr( sanitize_text_field( (string) ( $row['title'] ?? '' ) ), 0, 60 );
		$raw   = trim( (string) ( $row['url'] ?? '' ) );
		$url   = self::clean_url( $raw );

		if ( '' === $raw && '' === $title ) {
			return null;
		}

		if ( '' === $url ) {
			/* translators: %s: the address as entered. */
			$errors[] = sprintf( __( 'The favourite "%s" was left out: only http and https addresses work.', 'ownpremises-new-tab' ), '' !== $title ? $title : sanitize_text_field( $raw ) );

			return null;
		}

		return array(
			'title' => $title,
			'url'   => $url,
		);
	}

	/**
	 * Cleans the name of a favourites group.
	 *
	 * @param string $name Name as entered.
	 * @return string Name, or an empty string for no group.
	 */
	public static function clean_group( string $name ): string {
		return mb_substr( sanitize_text_field( $name ), 0, self::MAX_GROUP_NAME );
	}

	/**
	 * Cleans an address for the favourites bar.
	 *
	 * @param string $url Address as entered.
	 * @return string Address, or an empty string when it is not http(s).
	 */
	public static function clean_url( string $url ): string {
		$url = trim( $url );

		if ( '' === $url ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}

		$clean = esc_url_raw( $url, array( 'http', 'https' ) );

		return '' !== (string) wp_parse_url( $clean, PHP_URL_HOST ) ? $clean : '';
	}
}

<?php
/**
 * Checks every plugin (and the theme) against what a release has to satisfy.
 *
 * Usage: php -d extension=zip bin/check-release.php [slug ...] [--zips]
 *
 * Without slugs every `ownpremises*` and `ownpremises*` directory is checked. With `--zips` the
 * archive in build/ is checked as well (size, one top folder, no development
 * files). Exits 1 when anything fails, so CI and `bin/build.php` users can rely
 * on it.
 *
 * What it covers: the plugin header (licence, author, text domain, no `Update
 * URI`, which WordPress.org does not accept), `readme.txt` (stable tag, short
 * description length, tags, sections, an "External services" section when the
 * code makes outgoing requests), both READMEs (README.md German, README.en.md English), and the
 * translations (a German .po and .mo that cover every string of the .pot).
 *
 * @package OwnPremises
 */

$repo  = dirname( __DIR__ );
$args  = array_slice( $argv, 1 );
$zips  = in_array( '--zips', $args, true );
$slugs = array_values( array_filter( $args, static fn( $a ) => '--' !== substr( $a, 0, 2 ) ) );

if ( array() === $slugs ) {
	foreach ( scandir( $repo ) as $entry ) {
		if ( 1 === preg_match( '/^(?:ownpremises|ownpremises)(?:-|$)/', $entry ) && is_dir( $repo . '/' . $entry ) ) {
			$slugs[] = $entry;
		}
	}
}

$failures = 0;

foreach ( $slugs as $slug ) {
	$errors = check( $repo, $slug, $zips );

	printf( "%-30s %s\n", $slug, array() === $errors ? 'ok' : 'FAILED' );

	foreach ( $errors as $error ) {
		echo "    - $error\n";
	}

	$failures += count( $errors );
}

exit( $failures > 0 ? 1 : 0 );

/**
 * Reads the header fields of a plugin file or theme stylesheet.
 *
 * @param string $file Path.
 * @return array<string, string> Fields.
 */
function header_fields( string $file ): array {
	$head   = substr( (string) file_get_contents( $file ), 0, 8192 );
	$fields = array();

	if ( preg_match_all( '/^[ \t\/*#@]*([A-Za-z][A-Za-z ]+?):[ \t]*(.+?)[ \t]*$/m', $head, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $m ) {
			if ( ! isset( $fields[ $m[1] ] ) ) {
				$fields[ $m[1] ] = $m[2];
			}
		}
	}

	return $fields;
}

/**
 * Parses a .po or .pot file into entries.
 *
 * @param string $file Path.
 * @return array<int, array{id: string, str: string, fuzzy: bool}> Entries without the header.
 */
function parse_po( string $file ): array {
	$entries = array();
	$current = null;
	$field   = '';

	$flush = static function () use ( &$entries, &$current ): void {
		if ( null !== $current && '' !== $current['id'] ) {
			$entries[] = $current;
		}

		$current = null;
	};

	foreach ( preg_split( '/\R/', (string) file_get_contents( $file ) ) as $line ) {
		if ( '' === trim( $line ) ) {
			$flush();
			$field = '';

			continue;
		}

		if ( preg_match( '/^#,.*\bfuzzy\b/', $line ) ) {
			$current          = $current ?? array( 'id' => '', 'str' => '', 'fuzzy' => false );
			$current['fuzzy'] = true;

			continue;
		}

		if ( '#' === $line[0] ) {
			continue;
		}

		if ( preg_match( '/^msgid "(.*)"$/', $line, $m ) ) {
			$current = $current ?? array( 'id' => '', 'str' => '', 'fuzzy' => false );
			$field   = 'id';
			$current['id'] .= stripcslashes( $m[1] );
		} elseif ( preg_match( '/^msgstr(?:\[0\])? "(.*)"$/', $line, $m ) ) {
			$field = 'str';
			$current['str'] .= stripcslashes( $m[1] );
		} elseif ( preg_match( '/^msgstr\[\d+\]/', $line ) || preg_match( '/^msgid_plural/', $line ) || preg_match( '/^msgctxt/', $line ) ) {
			$field = '';
		} elseif ( preg_match( '/^"(.*)"$/', $line, $m ) && '' !== $field && null !== $current ) {
			$current[ $field ] .= stripcslashes( $m[1] );
		}
	}

	$flush();

	return $entries;
}

/**
 * Runs every check for one slug.
 *
 * @param string $repo Repository root.
 * @param string $slug Directory name.
 * @param bool   $zips Whether to check the archive too.
 * @return string[] Problems.
 */
function check( string $repo, string $slug, bool $zips ): array {
	$dir    = $repo . '/' . $slug;
	$theme  = is_file( $dir . '/style.css' ) && ! is_file( $dir . '/' . $slug . '.php' );
	$main   = $theme ? $dir . '/style.css' : $dir . '/' . $slug . '.php';
	$errors = array();

	if ( ! is_file( $main ) ) {
		return array( "no main file ($main)" );
	}

	$h = header_fields( $main );

	foreach ( $theme ? array( 'Theme Name', 'Version', 'License', 'License URI', 'Author', 'Author URI', 'Text Domain', 'Description' ) : array( 'Plugin Name', 'Version', 'License', 'License URI', 'Author', 'Author URI', 'Text Domain', 'Description', 'Requires PHP', 'Requires at least' ) as $key ) {
		if ( empty( $h[ $key ] ) ) {
			$errors[] = "header: $key missing";
		}
	}

	if ( ! $theme && isset( $h['Tested up to'] ) ) {
		$errors[] = 'header: Tested up to belongs in readme.txt only (WordPress.org does not allow it in the plugin header)';
	}

	if ( isset( $h['Update URI'] ) ) {
		$errors[] = 'header: Update URI is present (WordPress.org does not accept it)';
	}

	if ( isset( $h['License'] ) && ! preg_match( '/^(GPL ?v?2|GNU General Public License v2) or later$/i', $h['License'] ) ) {
		$errors[] = 'header: License is not "GPLv2 or later" (' . $h['License'] . ')';
	}

	if ( isset( $h['License URI'] ) && 'https://www.gnu.org/licenses/gpl-2.0.html' !== $h['License URI'] ) {
		$errors[] = 'header: License URI is ' . $h['License URI'];
	}

	if ( isset( $h['Author'] ) && 'Torsten B.' !== $h['Author'] ) {
		$errors[] = 'header: Author is ' . $h['Author'];
	}

	if ( isset( $h['Author URI'] ) && 'https://github.com/trstnbde' !== $h['Author URI'] ) {
		$errors[] = 'header: Author URI is ' . $h['Author URI'];
	}

	if ( isset( $h['Text Domain'] ) && $slug !== $h['Text Domain'] ) {
		$errors[] = 'header: Text Domain is ' . $h['Text Domain'] . ', not the slug';
	}

	if ( isset( $h['Version'] ) && ! preg_match( '/^\d+\.\d+\.\d+$/', $h['Version'] ) ) {
		$errors[] = 'header: Version is not x.y.z';
	}

	if ( ! $theme && isset( $h['Requires PHP'] ) && version_compare( $h['Requires PHP'], '8.1', '<' ) ) {
		$errors[] = 'header: Requires PHP below 8.1';
	}

	if ( ! is_file( $dir . '/LICENSE' ) || false === strpos( (string) file_get_contents( $dir . '/LICENSE' ), 'GNU GENERAL PUBLIC LICENSE' ) ) {
		$errors[] = 'LICENSE missing or not the GPL';
	}

	// readme.txt.
	$readme = $dir . '/readme.txt';

	if ( ! is_file( $readme ) ) {
		$errors[] = 'readme.txt missing';
	} else {
		$text = (string) file_get_contents( $readme );

		if ( ! preg_match( '/^Stable tag:\s*(.+)$/mi', $text, $m ) || trim( $m[1] ) !== ( $h['Version'] ?? '' ) ) {
			$errors[] = 'readme.txt: Stable tag differs from the version';
		}

		if ( ! $theme && ! preg_match( '/^Tested up to:\s*\d+\.\d+/mi', $text ) ) {
			$errors[] = 'readme.txt: Tested up to missing';
		}

		$tags = preg_match( '/^Tags:\s*(.+)$/mi', $text, $m ) ? array_filter( array_map( 'trim', explode( ',', $m[1] ) ) ) : array();

		if ( count( $tags ) > 5 ) {
			$errors[] = 'readme.txt: more than 5 tags';
		}

		// The short description is the first paragraph after the header block.
		if ( preg_match( '/^License URI:[^\n]*\r?\n\s*\r?\n(.+?)\r?\n\s*\r?\n/ms', $text, $m ) ) {
			$length = mb_strlen( trim( $m[1] ) );

			if ( $length > 150 ) {
				$errors[] = "readme.txt: short description has $length characters (150 at most)";
			}
		} elseif ( ! $theme ) {
			$errors[] = 'readme.txt: short description not found';
		}

		foreach ( array( 'Description', 'Changelog' ) as $section ) {
			if ( false === strpos( $text, "== $section ==" ) ) {
				$errors[] = "readme.txt: section $section missing";
			}
		}

		if ( ! $theme ) {
			foreach ( array( 'Installation', 'Frequently Asked Questions', 'Upgrade Notice' ) as $section ) {
				if ( false === strpos( $text, "== $section ==" ) ) {
					$errors[] = "readme.txt: section $section missing";
				}
			}

			if ( outgoing_requests( $dir ) && false === strpos( $text, '== External services ==' ) ) {
				$errors[] = 'readme.txt: the code makes outgoing requests, but there is no External services section';
			}
		}

		if ( preg_match( '/^Contributors:\s*(.+)$/mi', $text ) && ! $theme && ! preg_match( '/^Contributors:\s*\S+/mi', $text ) ) {
			$errors[] = 'readme.txt: Contributors empty';
		}
	}

	// READMEs in both languages.
	foreach ( array( 'README.md' => 'German', 'README.en.md' => 'English' ) as $file => $language ) {
		if ( ! is_file( $dir . '/' . $file ) ) {
			$errors[] = "$file ($language) missing";
		}
	}

	// Translations.
	$pot = $dir . '/languages/' . $slug . '.pot';
	$po  = $dir . '/languages/' . ( $theme ? '' : $slug . '-' ) . 'de_DE.po';
	$mo  = preg_replace( '/\.po$/', '.mo', $po );

	if ( ! is_file( $pot ) ) {
		$errors[] = 'languages: .pot missing';
	} elseif ( ! is_file( $po ) ) {
		$errors[] = 'languages: ' . basename( $po ) . ' missing';
	} elseif ( ! is_file( $mo ) ) {
		$errors[] = 'languages: ' . basename( $mo ) . ' missing';
	} else {
		$template   = array_column( parse_po( $pot ), 'id' );
		$german     = parse_po( $po );
		$translated = array();
		$missing    = 0;
		$fuzzy      = 0;

		foreach ( $german as $entry ) {
			$translated[ $entry['id'] ] = true;
			$missing                   += '' === $entry['str'] ? 1 : 0;
			$fuzzy                     += $entry['fuzzy'] ? 1 : 0;
		}

		$absent = count( array_filter( $template, static fn( $id ) => ! isset( $translated[ $id ] ) ) );

		if ( $absent > 0 ) {
			$errors[] = "languages: $absent strings of the .pot are not in the German .po";
		}

		if ( $missing > 0 ) {
			$errors[] = "languages: $missing untranslated German strings";
		}

		if ( $fuzzy > 0 ) {
			$errors[] = "languages: $fuzzy fuzzy German strings";
		}

		if ( filemtime( $mo ) + 5 < filemtime( $po ) ) {
			$errors[] = 'languages: the .mo is older than the .po (rebuild it)';
		}
	}

	if ( $zips ) {
		$errors = array_merge( $errors, check_zip( $repo, $slug, $h['Version'] ?? '' ) );
	}

	return $errors;
}

/**
 * Whether the plugin's own PHP or JS makes outgoing HTTP requests.
 *
 * @param string $dir Plugin directory.
 * @return bool True when it does.
 */
function outgoing_requests( string $dir ): bool {
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );

	foreach ( $iterator as $file ) {
		$path = str_replace( '\\', '/', $file->getPathname() );

		if ( ! preg_match( '/\.php$/', $path ) || preg_match( '#/(vendor|lib|node_modules|tests)/#', $path ) ) {
			continue;
		}

		if ( preg_match( '/\bwp_(safe_)?remote_(get|post|request|head)\s*\(|\bcurl_init\s*\(/', (string) file_get_contents( $path ) ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Checks the built archive.
 *
 * @param string $repo    Repository root.
 * @param string $slug    Directory name.
 * @param string $version Plugin version.
 * @return string[] Problems.
 */
function check_zip( string $repo, string $slug, string $version ): array {
	$path = $repo . '/build/' . $slug . '-' . $version . '.zip';

	if ( ! is_file( $path ) ) {
		return array( "build/$slug-$version.zip not found (run bin/build.php first)" );
	}

	$errors = array();

	if ( filesize( $path ) > 10 * 1024 * 1024 ) {
		$errors[] = 'zip: larger than 10 MB';
	}

	$zip = new ZipArchive();

	if ( true !== $zip->open( $path ) ) {
		return array( 'zip: cannot be opened' );
	}

	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$name = (string) $zip->getNameIndex( $i );

		if ( 0 !== strpos( $name, $slug . '/' ) ) {
			$errors[] = "zip: $name is outside the $slug/ folder";
		}

		if ( preg_match( '#(^|/)(vendor|node_modules|tests|\.github|\.git)(/|$)|(^|/)(composer\.(json|lock)|phpcs\.xml\.dist|\.distignore|\.editorconfig)$|\.(zip|tar|gz)$#', $name ) ) {
			$errors[] = "zip: $name does not belong in a release";
		}
	}

	$zip->close();

	return $errors;
}

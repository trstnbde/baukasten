# Plugin Check results

Plugin Check 2.2.0 (the plugin from WordPress.org), run on the live site against the installed release archives of 20 December 2026, with `wp plugin check <slug>`: once with the static checks and once with the runtime checks (`--require=…/plugin-check/cli.php`, after a database snapshot). Both runs give the same result. The plugins were still called OwnPremises then; the table uses the names they have now, and Plugin Check has not been run since the rename.

| Plugin | Errors | Warnings |
|---|---|---|
| `ownpremises` | 0 | 2 |
| `ownpremises-2fa` | 0 | 2 |
| `ownpremises-artifact-editor` | 0 | 3 (GitHub only) |
| `ownpremises-business-cards` | 0 | 3 |
| `ownpremises-form-privacy` | 0 | 2 |
| `ownpremises-multi-domain` | 0 | 2 |
| `ownpremises-new-tab` | 0 | 3 |
| `ownpremises-wishlist` | 0 | 2 |

## What is left, and why

| Warning | Where | Why it stays |
|---|---|---|
| `plugin_header_requires_plugins_not_in_directory` | every addon | The addons require `ownpremises`, which is submitted first. The warning goes away when the core is in the directory. |
| `load_plugin_textdomain()` discouraged | every addon | WordPress.org loads translations from translate.wordpress.org automatically. The plugins also ship a complete German translation (`languages/`), and that is only used when it is loaded from the plugin; the call keeps the plugins bilingual when they are installed from a ZIP, and costs nothing where a language pack exists. |
| `WordPress.NamingConventions.PrefixAllGlobals.InvalidPrefixPassed` | `ownpremises-new-tab`, `-artifact-editor`, `-business-cards` | The tool derives the prefix `ownpremises/new`, `ownpremises/artifact`, `ownpremises/business` from slugs of three words; nothing in the code is unprefixed (PHPCS with the project's own prefixes is clean). |

## What was fixed after the first run

`Tested up to` removed from the plugin headers (readme only) and set to 7.2, the version the integration tests run on; `suppress_filters` no longer set in ten queries; table names in SQL use `%i`; a hidden `.htaccess` removed from New Tab; the host of the emoji script no longer written out as an address; the READMEs stay in the repository and out of the archives.

After the WordPress.org review of 25 December 2026 the core lost both its warnings' causes: the `load_plugin_textdomain()` call and the setting that forced automatic updates. Plugin Check has not been run again since.

Raw output (with server paths) is kept out of the repository.

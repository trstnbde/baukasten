# Plugin Check results

Plugin Check 2.2.0 (the plugin from WordPress.org), run on the live site against the installed release archives of 20 December 2026, with `wp plugin check <slug>`: once with the static checks and once with the runtime checks (`--require=…/plugin-check/cli.php`, after a database snapshot). Both runs give the same result.

| Plugin | Errors | Warnings |
|---|---|---|
| `baukasten` | 0 | 2 |
| `baukasten-2fa` | 0 | 2 |
| `baukasten-artifact-editor` | 0 | 3 (GitHub only) |
| `baukasten-business-cards` | 0 | 3 |
| `baukasten-form-privacy` | 0 | 2 |
| `baukasten-multi-domain` | 0 | 2 |
| `baukasten-new-tab` | 0 | 3 |
| `baukasten-wishlist` | 0 | 2 |

## What is left, and why

| Warning | Where | Why it stays |
|---|---|---|
| `plugin_header_requires_plugins_not_in_directory` | every addon | The addons require `baukasten`, which is submitted first. The warning goes away when the core is in the directory. |
| `load_plugin_textdomain()` discouraged | every plugin | WordPress.org loads translations from translate.wordpress.org automatically. The plugins also ship a complete German translation (`languages/`), and that is only used when it is loaded from the plugin; the call keeps the plugins bilingual when they are installed from a ZIP, and costs nothing where a language pack exists. |
| `update_modification_detected` | `baukasten` (Consent Blocking Engine) | The setting "Update every plugin and theme automatically" returns `true` from `auto_update_plugin` and `auto_update_theme`. It is off by default; the administrator switches it on. It installs nothing from anywhere but WordPress.org. |
| `WordPress.NamingConventions.PrefixAllGlobals.InvalidPrefixPassed` | `baukasten-new-tab`, `-artifact-editor`, `-business-cards` | The tool derives the prefix `baukasten/new`, `baukasten/artifact`, `baukasten/business` from slugs of three words; nothing in the code is unprefixed (PHPCS with the project's own prefixes is clean). |

## What was fixed after the first run

`Tested up to` removed from the plugin headers (readme only) and set to 7.2, the version the integration tests run on; `suppress_filters` no longer set in ten queries; table names in SQL use `%i`; a hidden `.htaccess` removed from New Tab; the host of the emoji script no longer written out as an address; the READMEs stay in the repository and out of the archives.

Raw output (with server paths) is kept out of the repository.

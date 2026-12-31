# Plugin Check results

## 1.1.1

Plugin Check 2.2.0, run on 31 December 2026 the same way as below, against `ownpremises-1.1.1` and `ownpremises-2fa-1.1.1` from `bin/build.php --wporg`, on a site updated from 1.0.0 to 1.1.1 by the upgrade probe.

| Plugin | Errors | Warnings |
|---|---|---|
| `ownpremises` | 0 | 0 (also with `--include-low-severity-errors --include-low-severity-warnings`) |
| `ownpremises-2fa` | 0 | 1 (`plugin_header_requires_plugins_not_in_directory`, see below) |

Run `wp plugin check <slug>` from a directory that has no folder of that name: given a relative path that exists, Plugin Check checks that folder instead of the installed plugin, and from the repository root it reports the source tree's `.gitignore`, `phpcs.xml.dist` and READMEs.

## 1.1.0

Plugin Check 2.2.0, run on 29 December 2026 on a fresh local WordPress 7.2 site with PHP 8.5, against the archives for WordPress.org (`bin/build.php --wporg`, without `.po`/`.mo`), with `wp plugin check <slug>` and the runtime checks (`--require=…/plugin-check/cli.php`). The site had first run 1.0.x and was then updated to 1.1.0 (`tools/upgrade-probe.ps1` in the private workspace).

| Plugin | Errors | Warnings |
|---|---|---|
| `ownpremises` | 0 | 0 |
| `ownpremises-2fa` | 0 | 1 |
| `ownpremises-business-cards` | 0 | 2 |
| `ownpremises-form-privacy` | 0 | 1 |
| `ownpremises-multi-domain` | 0 | 1 |
| `ownpremises-new-tab` | 0 | 2 |

Wunschliste, split off in 1.1.0, has 0 errors and 0 warnings as well; wp-Artifact-Editor is not checked, it is distributed through GitHub only.
## What is left, and why

| Warning | Where | Why it stays |
|---|---|---|
| `plugin_header_requires_plugins_not_in_directory` | every addon | The addons require `ownpremises`, which is submitted first. The warning goes away when the core is in the directory. |
| `WordPress.NamingConventions.PrefixAllGlobals.InvalidPrefixPassed` | `ownpremises-new-tab`, `ownpremises-business-cards` | The tool derives the prefix `ownpremises/new`, `ownpremises/business` from slugs of three words; nothing in the code is unprefixed (PHPCS with the project's own prefixes is clean). |

## What was fixed after the first run

`Tested up to` removed from the plugin headers (readme only) and set to 7.2, the version the integration tests run on; `suppress_filters` no longer set in ten queries; table names in SQL use `%i`; a hidden `.htaccess` removed from New Tab; the host of the emoji script no longer written out as an address; the READMEs stay in the repository and out of the archives.

After the WordPress.org review of 25 December 2026 the core lost both its warnings' causes: the `load_plugin_textdomain()` call and the setting that forced automatic updates. In 1.1.0 every plugin loads only a translation its own archive carries (`load_textdomain()`, nothing in the archive for the directory), so the discouraged call is gone from the addons too.

Raw output (with server paths) is kept out of the repository.

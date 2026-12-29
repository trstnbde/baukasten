# WordPress.org readiness

State of 20 December 2026, checked against the [detailed plugin guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/), the [plugin developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/) and Plugin Check 2.2.0 (results in [`docs/plugin-check.md`](plugin-check.md)).

**Status.** The core was submitted on 20 December 2026 as "Baukasten - Privacy Toolkit", slug `baukasten`. The review of 25 December 2026 asked for changes, among them a more distinctive name. Version 1.1.0 answers it: the plugin is "OwnPremises - Privacy and Business Tools", the requested slug is `ownpremises`, and nothing stored or exposed carries the former name any more. The review's other points are listed under [Answers to the review of 25 December 2026](#answers-to-the-review-of-25-december-2026).

**What goes to WordPress.org.** The directory reviews one plugin per author at a time, so the core `ownpremises` is submitted first and the addons follow one after another, once the core is approved (they declare `Requires Plugins: ownpremises`). Planned order: New Tab Page, Multi-Domain, Two-Factor Approval, Form Privacy, Business Cards. **Wishlist and Artifact Editor are not submitted from here**: they will move to a repository of their own. The Artifact Editor could not be submitted anyway, it publishes arbitrary HTML and JavaScript behind a password, which the directory lists among the common reasons for refusal (plugins that execute code). The theme is not part of the plugin review.

| | Slug | Version | Requires WP | Requires PHP | Directory |
|---|---|---|---|---|---|
| OwnPremises - Privacy and Business Tools (Consent Blocking Engine, Content Visibility and Login Legal Pages built in) | `ownpremises` | 1.1.0 | 6.5 | 8.1 | first |
| OwnPremises Addon: New Tab Page | `ownpremises-new-tab` | 1.1.0 | 6.5 | 8.1 | after the core |
| OwnPremises Addon: Multi-Domain Landingpage | `ownpremises-multi-domain` | 1.1.0 | 6.5 | 8.1 | after the core |
| OwnPremises Addon: Two-Factor Approval | `ownpremises-2fa` | 1.1.0 | 6.5 | 8.1 | after the core |
| OwnPremises Addon: Form Privacy | `ownpremises-form-privacy` | 1.1.0 | 6.5 | 8.1 | after the core |
| OwnPremises Addon: Business Cards | `ownpremises-business-cards` | 1.1.0 | 6.5 | 8.1 | after the core |

WordPress.org derives the slug from the `Plugin Name` header, and none of these derives to the slug above; the slug can be changed **once** after the upload, before the review starts (see [RELEASING.md](RELEASING.md)). Each text domain equals the slug, which translate.wordpress.org requires.

---

## The eighteen guidelines

| # | Guideline | Status |
|---|---|---|
| 1 | GPL compatible | ✅ GPLv2-or-later in every header, `readme.txt` and `LICENSE`. Bundled third-party material, all compatible and credited in the readme: QR Code Generator for JavaScript 1.4.4 (MIT), Archivo, Barlow, Barlow Condensed, Inter, Noto Sans and Noto Serif (SIL OFL 1.1, licence texts beside the files), Parsedown 1.7.4 (MIT), highlight.js 11.9.0 (BSD-3-Clause), the EFF large wordlist (CC BY 3.0 US, data), the Hebcal holiday data (CC BY 4.0, data), network logos from WordPress core's Social Links block (GPL) and Simple Icons (CC0). |
| 2 | Developer is responsible | ✅ Single author. |
| 3 | Stable version distributed from the directory | ⬜ At release. `bin/build.php` builds the archive and refuses a version mismatch or an `Update URI` header. |
| 4 | Human readable code | ✅ New Tab Page ships `assets/src/` next to its minified script and stylesheet (esbuild commands in its README and in the developer guide); the Artifact Editor does the same. The other plugins ship no minified code of their own. The bundled `highlight.min.js` is the upstream build (Artifact Editor, not submitted). |
| 5 | No trialware | ✅ |
| 6 | Software as a service | ✅ The plugins are not a front end to a service. The optional outside requests are listed below and in each plugin's readme under **External services**. |
| 7 | No tracking without consent | ✅ No analytics, no phoning home. Outside requests, all documented in the readme: New Tab Page asks Startpage for search suggestions (through the site's server, while someone types), Unsplash for photos (only when the administrator sets that background and enters an access key; the visitor's browser then loads the images), and fetches icons and page titles of the addresses the administrator typed as favourites. Business Cards makes no request; its WhatsApp and Google Wallet links open only when somebody taps them. The core's consent endpoint is on the site itself. |
| 8 | No executable code from third parties | ✅ No updater and no `Update URI` header. Every script, stylesheet and font is served from the plugin folder. |
| 9 | Nothing illegal, dishonest or offensive | ✅ |
| 10 | No "powered by" credits | ✅ None. |
| 11 | Do not hijack the admin | ✅ One submenu under Settings, no notices outside the plugin's own screen apart from the "core missing" warning of an addon. **Nothing changes the site as a whole until the administrator switches it on:** the login address, XML-RPC, the REST user list, author archives, the user sitemap, oEmbed author names, comment IP addresses and dashboard requests are all off by default (the hardening button on the Consent tab is an explicit action). |
| 12 | No readme spam | ✅ Five tags at most, no affiliate links, short descriptions of at most 150 characters (checked by `bin/check-release.php`). |
| 13 | Use the bundled libraries | ✅ Nothing WordPress ships is duplicated. jQuery UI Sortable and touch punch (New Tab manager) are WordPress's own. |
| 14 | SVN is a release repository | ⬜ At release. |
| 15 | Version numbers increment | ✅ 1.0.0 for the first release. |
| 16 | Complete, functional plugin | ✅ Every addon works with the core; Business Cards and Form Privacy also need Contact Form 7, Two-Factor Approval needs Two Factor (`Requires Plugins`). |
| 17 | Respect trademarks | ✅ "OwnPremises" is a coined name; no plugin of that name was found in the directory and no product on the web (25 December 2026). Trademark registers were not searched; third-party names appear only as compatibility statements ("for Contact Form 7"), never as the first part of a slug. |
| 18 | WordPress may change the guidelines | — |

## Things a reviewer may ask about

- **Standalone pages without `wp_head()`.** New Tab Page and the Artifact Editor print their own `<script>` and `<link>` tags: those pages are complete documents of their own on purpose (a start page opened dozens of times a day should carry nothing of the theme; the editor must run under its own policy). The files are the plugin's own, versioned by content, and the pages send a Content Security Policy without `unsafe-inline`.
- **The service worker of New Tab Page** is served from the site's root through a query argument, caches only a public page and removes it again when the page turns private or gets a password.
- **Two inline-style hashes** in the New Tab policy are computed in PHP, not shipped.
- **Translations.** Every plugin carries `languages/*.pot`, a complete German `.po` and a `.mo` in the repository; `bin/build.php --wporg` leaves the `.po` and `.mo` out of the archive for the directory; the readme.txt stays English, as the plugin team requires.

## Automated checks

```bash
php bin/check-release.php            # headers, licence, author, readmes (EN + DE), short description, tags,
                                     # External services section, translations complete, no Update URI
php bin/check-release.php --zips     # plus the archives in build/: size, one folder, no development files
vendor/bin/phpcs                     # per plugin: WordPress Coding Standards
```

CI runs PHPCS per plugin, the release checks, `php -l` on PHP 8.1 to 8.4 and the integration tests in `wp-env`.

## Before submitting

1. **Screenshots** for the submitted plugins in `.wordpress-org/assets/`.
2. **The slug**, once, right after the upload.
3. **A fallback slug** for the core, in case the team finds `ownpremises` too generic.
4. **Contributors** in each `readme.txt` must be a wordpress.org username.

## Answers to the review of 25 December 2026

Each point of the review mail, checked against the code of 1.1.0:

| Point | State in 1.1.0 |
|---|---|
| Name and slug ("Baukasten" as a possible trademark) | Display name "OwnPremises - Privacy and Business Tools"; the reply asks for the slug `ownpremises`. Nothing stored or exposed carries the former name; `OwnPremises\Rename` moves existing data once. |
| Guideline 11, admin notices | Notices only on the plugin's own screen, plus one on the Plugins screen while a former plugin folder is still installed (it explains why that folder must not be deleted there). The hardening routine never runs on its own. |
| Description: hardening always on vs. off until enabled | The short description and the header now say "site hardening you switch on yourself"; the readme says the same in Description and FAQ. |
| Description: banner present vs. no banner | Consistent: the plugin brings no banner; a banner from a theme or another plugin hands over the decision (FAQ "Where is the banner?"). |
| Description: comparison with other consent plugins | No comparison in the readme. |
| Translation files in the package | `bin/build.php --wporg` leaves `.po` and `.mo` out; the `.pot` stays. |
| Update checker / `auto_update_*` filters | Removed; automatic updates are left to WordPress. |
| `permission_callback` of `POST /consent` | Public on purpose (visitors are not logged in), guarded by an origin check that compares scheme, host and port (`is_same_origin()`). |
| `load_plugin_textdomain()` | Not used; only a translation in the plugin's own archive is loaded, which the directory archive does not carry. |
| `update_site_option()` on multisite | Not used any more. |
| Login slug `/login/` taken on activation | The login address is empty by default and only set by the administrator; a slug used by a page, post or file is refused. |
| Activation | Plugin Check runtime checks without errors or warnings; activation prints nothing and contacts no server; scripts and styles load only on the plugin's own screens. |

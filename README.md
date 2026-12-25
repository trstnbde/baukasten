# OwnPremises

**English** · [Deutsch](README.de.md)

Privacy and business tools for WordPress that run on your own server. The plugin **OwnPremises - Privacy and Business Tools** takes care of privacy; addons bring tools for working with the site, such as digital business cards or a domain of its own for a page. A block theme goes with them.

Until December 2026 the project was called *Baukasten*. Namespaces, options, tables, hooks and REST routes are still called `baukasten`, so that existing sites keep their data; see [Moving from Baukasten](#moving-from-baukasten).

Eight plugins and one theme live in this repository, each with its own release. They are developed together because they share conventions, tooling and a settings screen.

| Directory | Plugin | Tab | What it does |
|---|---|---|---|
| [`ownpremises`](ownpremises) | OwnPremises - Privacy and Business Tools | 10, 30, 40 | The core, with three built-in features: **Content Visibility** (a public/private switch on all content), **Login Legal Pages** (legal links on a tidy, rate-limited login screen) and the **Consent Blocking Engine** (third parties blocked until consent, an auditable log, site hardening). One tabbed screen under *Settings → OwnPremises*. |
| [`ownpremises-multi-domain`](ownpremises-multi-domain) | OwnPremises Addon: Multi-Domain Landingpage | 60 | Gives a page its own domain, so one install serves a different front page under each domain. |
| [`ownpremises-business-cards`](ownpremises-business-cards) | OwnPremises Addon: Business Cards | 70 | A digital business card on its own short link, built for a phone and detached from the theme, with a vCard download, a QR code and a contact form that mails the card's owner. |
| [`ownpremises-2fa`](ownpremises-2fa) | OwnPremises Addon: Two-Factor Approval | 50 | A second factor that asks another already signed-in session to confirm the login from its admin bar. Needs the Two Factor plugin as well as the core. |
| [`ownpremises-form-privacy`](ownpremises-form-privacy) | OwnPremises Addon: Form Privacy | 20 | Contact Form 7 and Flamingo without the leaks: assets only where a form is, no IP address, no address book, a retention period, an exporter, and spam protection without a third party. |
| [`ownpremises-new-tab`](ownpremises-new-tab) | OwnPremises Addon: New Tab Page | 80 | Turns one page into a browser start page: search with a choice of engines, favourites in groups, a greeting that knows the holidays, and a background from the media library or Unsplash. Chosen on its own tab in *Settings → OwnPremises*. |

### Marked for a repository of their own

Wishlist and Artifact Editor are neither privacy nor business tools and will move to a repository of their own. Until then they stay here, need the core `ownpremises`, and keep their `baukasten-*` slugs so that they are not renamed twice. [`DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md#marked-for-a-repository-of-their-own) lists what the split takes.

| Directory | Plugin | Tab | What it does |
|---|---|---|---|
| [`baukasten-wishlist`](baukasten-wishlist) | Baukasten Addon: Wishlist | 90 | Wishlists for birthdays and other occasions: wishes with image, quantity, price, priority and shop link, shown by a block or shortcode in any page or post, where guests sort, filter and mark anonymously what they bought. |
| [`baukasten-artifact-editor`](baukasten-artifact-editor) | Baukasten Addon: Artifact Editor | 100 | Publishes AI artifacts as HTML or Markdown, each on an address of six random words: HTML as it is, without the theme and in a sandbox, Markdown as a reading page in Noto Serif. Written in a front-end editor with a file tree, on a page that a password protects. |

### Theme

| Directory | Theme | Version | What it does |
|---|---|---|---|
| [`baukasten-tt5-fork`](baukasten-tt5-fork) | Baukasten Theme: TT5 Fork | 1.0.0 | A standalone fork of Twenty Twenty-Five 1.5 with three design systems as styles: **Organic** (the default), **Modernist** and **Nocturne**, plus **Noto Sans** and **Noto Serif** as font presets. All fonts are bundled, so the theme sends no requests to third parties. Details in [`docs/theme/TT5-FORK.md`](docs/theme/TT5-FORK.md). |

Everything is written in English and ships with a complete German translation (`de_DE`).

## Why it is split the way it is

The core was four plugins until the three that could not run on their own were merged into it: whoever wants one wants all of it. They keep their own directories under `ownpremises/features/`, their namespaces, options and hooks.

The addons stay separate because they are wanted in different combinations, depend on other plugins (Contact Form 7, Two Factor), and update on their own schedule. What that normally costs is a scattering of settings pages, so the core collects them: an addon registers a tab and the core renders it.

The theme is independent of the plugins: it works without them, and they work with any theme. It was a child theme of Twenty Twenty-Five first; as a fork it needs no parent and carries the three design systems side by side, chosen under *Appearance → Editor → Styles*.

The core was submitted to WordPress.org on 20 December 2026 and is being revised after the first review of 25 December; the addons follow one after another, because the directory reviews one plugin per author at a time (Wishlist and Artifact Editor are not part of that). Until then install everything from the [releases](https://github.com/trstnbde/ownpremises/releases); the plugins carry no `Update URI` and fetch no updates from anywhere: a new zip is simply installed over the old one.

An addon is an ordinary plugin. It declares `Requires Plugins: ownpremises` and calls `Baukasten\Addons::register()` on the `baukasten/register_addons` action. Nothing is inherited, nothing is implemented, and an addon that guards the call with `class_exists()` keeps working without the core.

An addon may name other plugins in that header too, and hook into them independently: Business Cards requires Contact Form 7, Two-Factor Approval requires the Two Factor plugin. The OwnPremises tab and the foreign integration stay separate.

New here? Start with [`docs/DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md). Shipping something? [`docs/RELEASING.md`](docs/RELEASING.md).

## Releases

One tag, one ZIP, one GitHub release per plugin or theme:

| Tag | ZIP |
|---|---|
| `ownpremises-1.0.0` | `ownpremises-1.0.0.zip` |
| `ownpremises-multi-domain-1.0.0` | `ownpremises-multi-domain-1.0.0.zip` |
| `ownpremises-business-cards-1.0.0` | `ownpremises-business-cards-1.0.0.zip` |
| `ownpremises-2fa-1.0.0` | `ownpremises-2fa-1.0.0.zip` |
| `ownpremises-form-privacy-1.0.0` | `ownpremises-form-privacy-1.0.0.zip` |
| `ownpremises-new-tab-1.0.0` | `ownpremises-new-tab-1.0.0.zip` |
| `baukasten-wishlist-1.0.1` | `baukasten-wishlist-1.0.1.zip` |
| `baukasten-artifact-editor-1.0.1` | `baukasten-artifact-editor-1.0.1.zip` |
| `baukasten-tt5-fork-1.0.0` | `baukasten-tt5-fork-1.0.0.zip` |

Plugins: *Plugins → Add New → Upload Plugin*. Theme: *Appearance → Themes → Add New → Upload Theme*.

### Moving from Baukasten

1. Back up the database and `wp-content`.
2. Upload and activate `ownpremises-<version>.zip` while the old plugin is still active. The next admin page switches "Baukasten - Privacy Toolkit" off; settings, visibility and the consent log stay.
3. Do the same with each addon. Then install Wishlist and Artifact Editor 1.0.1 or later over the old version.
4. Remove the old `baukasten*` folders of the replaced plugins by FTP or SSH. **Do not delete them on the Plugins screen** while OwnPremises is not active: the old plugin's uninstall routine deletes the same data. When OwnPremises is active, it prevents that.

## Development

Each plugin has its own `composer.json` and `phpcs.xml.dist`:

```bash
cd ownpremises          # or any of the other plugins
composer install
composer lint
```

From the repository root:

```bash
php -d extension=zip bin/build.php --all                 # build/<slug>-<version>.zip for each plugin and the theme
php -d extension=zip bin/build.php baukasten-tt5-fork    # just one
php -d extension=gd  bin/make-assets.php ownpremises     # directory icon and banner
```

CI runs PHPCS per plugin, `php -l` over everything on PHP 8.0 through 8.4, and integration tests against the WordPress test suite in `wp-env` (`tests/`).

## Documentation

- [`docs/DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md) — how the pieces fit together, the conventions, and the traps
- [`docs/RELEASING.md`](docs/RELEASING.md) — tags, releases, and the WordPress.org submission
- [`docs/theme/TT5-FORK.md`](docs/theme/TT5-FORK.md) — the theme: token mapping for Organic, Modernist and Nocturne, contrast, limits
- [`docs/WORDPRESS-ORG-COMPLIANCE.md`](docs/WORDPRESS-ORG-COMPLIANCE.md) — readiness for the plugin directory, guideline by guideline 
- [`docs/briefings/`](docs/briefings) — the briefings behind Form Privacy and the 2026-09 round of changes
- [`docs/acceptance/`](docs/acceptance) — acceptance protocols from the live site

## AI disclosure

**Partially AI-Modified.**

Parts of this repository were written or changed with AI assistance, on top of human-authored code and against human-written specifications. Every change was reviewed and tested before it was committed.

The label follows the European Commission's [EU icons for labelling AI-generated content](https://digital-strategy.ec.europa.eu/en/policies/eu-icons-labelling-ai-generated-content), which defines three: *Basic*, *Fully AI-Generated*, and *Partially AI-Modified* — the last for "pre-existing, human-made content [that] was partially modified with AI". The icons themselves are free to use without attribution.

## License

GPLv2 or later. See the `LICENSE` file in the repository root and in each plugin. The theme is based on Twenty Twenty-Five (GPLv2 or later, WordPress.org and contributors); its fonts are under the SIL Open Font License 1.1.

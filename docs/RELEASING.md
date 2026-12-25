# Releasing

Eight plugins and one theme, nine releases. This is the whole procedure; `DEVELOPER-GUIDE.md`
covers day-to-day work and `WORDPRESS-ORG-COMPLIANCE.md` covers what the
directory asks for.

**Two channels.** Every plugin and the theme are released on GitHub (a ZIP per tag,
installed by upload). The plugins are also submitted to WordPress.org, one after
the other: the directory reviews one plugin per author at a time, so the core goes
first and each addon follows once the previous one is approved. Wishlist and
Artifact Editor stay on GitHub until they move to a repository of their own. See `WORDPRESS-ORG-COMPLIANCE.md`.

No header names another place to update from: **`Update URI` is not used**
(WordPress.org does not accept it), `bin/build.php` refuses to build with it and
`bin/check-release.php` flags it. A GitHub-installed plugin is updated like any
other that is not in the directory: install the new ZIP over the old one.

## What ships

One tag, one plugin or theme, one ZIP:

| Tag | Plugin |
| --- | --- |
| `ownpremises-<version>` | `ownpremises` — the core, with Consent Blocking Engine, Content Visibility and Login Legal Pages built in |
| `ownpremises-multi-domain-<version>` | `ownpremises-multi-domain` |
| `ownpremises-business-cards-<version>` | `ownpremises-business-cards` |
| `ownpremises-2fa-<version>` | `ownpremises-2fa` |
| `ownpremises-form-privacy-<version>` | `ownpremises-form-privacy` |
| `ownpremises-new-tab-<version>` | `ownpremises-new-tab` |
| `baukasten-wishlist-<version>` | `baukasten-wishlist` — to be split off |
| `baukasten-artifact-editor-<version>` | `baukasten-artifact-editor` — to be split off |
| `baukasten-tt5-fork-<version>` | `baukasten-tt5-fork` — the theme, Baukasten Theme: TT5 Fork |

Tags are always `<slug>-<version>`. The core used to ship together with three
separate addons under one tag; since those were merged into it, it is a single
ZIP like the others.

## Steps

1. **Bump the version in two places** — the `Version:` header in
   `<slug>/<slug>.php` (the theme: `baukasten-tt5-fork/style.css`) and
   `Stable tag:` in `<slug>/readme.txt`. `bin/build.php` refuses to build when
   they disagree. In the core, `const VERSION` follows the header; the features
   use it too. Everything starts at 1.0.0.
2. **Write the changelog.** A `= <version> =` block under `== Changelog ==`, and
   a matching one under `== Upgrade Notice ==` saying why someone should bother.
3. **Translations.** Regenerate, merge, compile:

   ```bash
   wp i18n make-pot <slug> <slug>/languages/<slug>.pot --slug=<slug> --domain=<slug>
   # fill in the new msgstr in <slug>/languages/<slug>-de_DE.po (bin/po-merge.py helps)
   wp i18n make-mo <slug>/languages <slug>/languages
   ```

   The theme's German file is `baukasten-tt5-fork/languages/de_DE.po` (a
   theme's own translations are named after the locale only).

4. **Build.**

   ```bash
   php -d extension=zip bin/build.php --all
   ```

   `--all` only picks up directories whose name starts with `ownpremises` or `baukasten`, so a
   third-party plugin checked out beside them (`two-factor/`) is never packaged.

   For the WordPress.org upload add `--wporg`: the archive goes to
   `build/wporg/` and leaves out the `.po` and `.mo` files, which the directory
   generates from translate.wordpress.org. The `.pot` stays.
5. **Directory assets.** Icon and banner are generated:

   ```bash
   php -d extension=gd bin/make-assets.php <slug>
   ```

   Screenshots are not — they have to come from a real install and go in
   `<slug>/.wordpress-org/assets/` as `screenshot-1.png` and so on. That
   directory is excluded by `.distignore`.
6. **Tag and release.** `git tag -a <slug>-<version>`, push the tag.
   `.github/workflows/release.yml` builds the ZIP and attaches it to the GitHub
   release for that tag. **Push tags one at a time:** GitHub creates no events,
   and so starts no workflow, when more than three tags arrive in one push.
7. **Deploy** to the live site as described in `DEVELOPER-GUIDE.md`, backup
   first.

## The WordPress.org submission

Read this before uploading anything to WordPress.org. The directory takes one plugin of an author at a time: submit the core, wait for the approval, then the next one.

**The directory derives the slug from the `Plugin Name` header, not from our
directory name, and after approval it can never be changed.** That slug becomes
the plugin's URL, the folder name on every site that installs it, the SVN
repository, and the text domain. Left alone, "OwnPremises - Privacy and Business Tools" would
become `ownpremises-privacy-and-business-tools`, and every `__( '…', 'ownpremises' )` call in
the codebase would be addressing a domain that no longer exists.

There is exactly one chance to correct it: **immediately after uploading, before
a reviewer picks the submission up, the submission page offers a link to change
the permalink.** Use it. Once the review has begun the link is gone, and once the
plugin is approved nothing can be done at all.

| Plugin Name | What the directory would derive | What it must be |
| --- | --- | --- |
| OwnPremises - Privacy and Business Tools | `ownpremises-privacy-and-business-tools` | `ownpremises` |
| OwnPremises Addon: Multi-Domain Landingpage | `ownpremises-addon-multi-domain-landingpage` | `ownpremises-multi-domain` |
| OwnPremises Addon: Business Cards | `ownpremises-addon-business-cards` | `ownpremises-business-cards` |
| OwnPremises Addon: Two-Factor Approval | `ownpremises-addon-two-factor-approval` | `ownpremises-2fa` |
| OwnPremises Addon: Form Privacy | `ownpremises-addon-form-privacy` | `ownpremises-form-privacy` |
| OwnPremises Addon: New Tab Page | `ownpremises-addon-new-tab-page` | `ownpremises-new-tab` |

**Submit the core first and wait for it to be approved.** Every addon declares
`Requires Plugins: ownpremises`, and that header is matched against the directory
slug. If the core ends up under a different slug, every addon has to be edited
before they can be submitted at all.

The core was submitted as `baukasten`. The review of 25 December 2026 asked for
another name; the slug of a plugin under review is changed by asking for it in the
reply to the review mail, together with the upload of the renamed plugin. The
reviewers check display name, header and readme against each other.

Other things a reviewer will look at first, in the order they are listed on the
submission page: unescaped output, unvalidated input, form handling without a
nonce, and the guidelines. PHPCS with WPCS covers the first three mechanically —
run it on the plugin before submitting.

## Checklist

- [ ] Header version and `Stable tag` agree
- [ ] Changelog and Upgrade Notice written
- [ ] `.pot` regenerated, `de_DE.po` filled in, `.mo` compiled
- [ ] `php -d extension=zip bin/build.php --all` clean, no `two-factor` ZIP
- [ ] `vendor/bin/phpcs` clean on every plugin that changed, integration tests green
- [ ] `php bin/check-release.php --zips` clean (headers, readmes in both languages, translations, archives)
- [ ] Tag pushed, GitHub release created, ZIP attached
- [ ] Deployed with a backup taken first
- [ ] WordPress.org only: Plugin Check clean, screenshots present, `Contributors` is a wordpress.org username, slug corrected before the review started

# Developer guide

For whoever opens this repository next. It covers how the pieces fit together, the conventions to follow, and the handful of things that cost real time to work out the first time.

Everything here describes 1.0.0 as of 28 September 2026, after the core merge.

---

## 1. What this is

Eight WordPress plugins and one block theme in one repository, each with its own release:

| Slug | Role |
|---|---|
| `ownpremises` | The core: a tabbed settings screen, a capability, and three built-in features in `features/` — Content Visibility (public/private switch on all content), Login Legal Pages (legal links on the login screen, optional login address, rate limit) and the Consent Blocking Engine (blocks third parties until consent; site hardening). |
| `ownpremises-multi-domain` | A domain per page. |
| `ownpremises-business-cards` | A digital business card on its own short link, in one of three designs. Also requires Contact Form 7. |
| `ownpremises-2fa` | A second factor answered from the admin bar of another signed-in session. Also requires the Two Factor plugin. |
| `ownpremises-form-privacy` | Contact Form 7 and Flamingo without the leaks. Also requires Contact Form 7. |
| `ownpremises-new-tab` | A browser start page: one page, chosen on its own tab, served without the theme, with search, a favourites bar, a greeting that knows ten holidays and a background from the media library or, after consent, Unsplash. |
| `baukasten-wishlist` | *To be split off.* Wishlists for an occasion: two post types (lists and wishes), a block and a shortcode that put a list in any page or post, sorting and filtering in the browser, and anonymous purchase reports through its own REST routes, undoable only from the reporting browser. |
| `baukasten-artifact-editor` | *To be split off.* AI artifacts on random six-word addresses: two post types (artifacts and folders), a front-end editor with a file tree on a password-protected page and its own REST routes; HTML served as stored in a sandbox, Markdown rendered as a reading page in Noto Serif. |
| `baukasten-tt5-fork` | The theme, "Baukasten Theme: TT5 Fork": a standalone fork of Twenty Twenty-Five 1.5 with the design systems Organic (default), Modernist and Nocturne as styles. Version 1.5, following the parent it was forked from. See [`theme/TT5-FORK.md`](theme/TT5-FORK.md). |

The addons are separate plugins because they are wanted in different combinations and update on different schedules. They live in one repository because they share conventions, tooling and a settings screen.

**The core used to be four plugins.** Content Visibility, Login Legal Pages and the Consent Blocking Engine were addons until September 2026, when they were merged into the core — none of them could run without it, so they were one decision spread over four installs. Their code moved unchanged into `ownpremises/features/<slug>/` and kept its namespace (`Baukasten\ContentVisibility` and so on), options, tables, REST route, tab ids and hooks. Each has a `bootstrap.php` where its main file used to be, with `install()` instead of an activation hook; `Baukasten\Features` loads them and `Baukasten\Installer` installs them. All three are always on. Their developer notes are in `features/<slug>/README.md` (German) and `README.en.md` (English).

**The project used to be called Baukasten.** In December 2026 the WordPress.org review objected to the name, and the core and five addons became `ownpremises` and `ownpremises-<addon>`. What changed: display names, folders, main files, text domains, `Requires Plugins`, the settings page (`options-general.php?page=ownpremises`) and the WP-CLI command (`wp ownpremises …`; the old `wp baukasten …` still works). What stayed, because it is stored data or an interface other code relies on: the namespace `Baukasten\…`, options, tables, post meta, hooks (`baukasten/…`), the capability `manage_baukasten`, REST namespaces, CSS classes and element ids, asset handles and the uploads folder. New code keeps using those prefixes. The theme `baukasten-tt5-fork` was not renamed: WordPress ties templates and styles saved in the Site Editor to the theme's folder name.

**There was an earlier architecture.** Before v1.0.0, Baukasten, as it was called then, was a container plugin: "modules" were ZIP archives uploaded through the dashboard into `wp-content/uploads/baukasten-modules/`, managed by a scanner, a registry, an uploader and a fatal error guard the plugin implemented itself. All of that is gone — WordPress already does it for real plugins, and does it better. If you meet the word "module" in an old note anywhere, it means "plugin", and the mechanism it describes no longer exists.

### Marked for a repository of their own

`baukasten-wishlist` and `baukasten-artifact-editor` are neither privacy nor business tools and will move to a separate repository. Nothing has been split yet. They keep their slugs until the move, so that no site goes through two renames. In code they are marked with `'moving' => true` in `includes/class-catalog.php`: the overview shows them where they are installed and no longer suggests them elsewhere.

What the split takes:

- a decision whether they stay addons of the core or run alone. They use `Baukasten\Addons` and the helpers of `Baukasten\Admin` for their settings tab, and already work without the core except for that tab;
- new names and slugs, and if the slugs change, the same handover as above. Post types, meta keys, options and REST namespaces should stay;
- `git filter-repo --path baukasten-wishlist --path baukasten-artifact-editor` plus `tests/integration/WishlistTest.php`, `tests/integration/ArtifactEditorTest.php` and `bin/make-wordlist.php`, to take the history along;
- their own copy of `bin/`, the workflows and the test bootstrap;
- removing them here: the catalog rows, `Features::RENAMED`'s comment, `.wp-env.json`, `tests/bootstrap.php`, the workflows, the tables in the READMEs and in `docs/`.

---

## 2. The addon contract

Two things make a plugin an OwnPremises addon.

**Declare the dependency**, so WordPress refuses to activate it without the core:

```
Requires Plugins: ownpremises
```

**Register a tab** on `baukasten/register_addons`:

```php
add_action( 'baukasten/register_addons', static function (): void {
	Baukasten\Addons::register( array(
		'id'          => 'my-addon',                    // tab slug
		'title'       => __( 'My Addon', 'my-addon' ),  // tab label
		'plugin_file' => MY_ADDON_FILE,                 // version and description on the overview
		'capability'  => 'manage_options',              // optional, can only narrow access
		'position'    => 60,                            // optional, sort order
		'render'      => 'my_addon_render_tab',         // prints the tab
	) );
} );
```

Tab positions in use, ordered by topic (privacy first, then access, then pages and tools): 10 Consent Blocking Engine, 20 Form Privacy, 30 Login Legal Pages, 40 Content Visibility (the first, third and fourth are built into the core), 50 Two-Factor Approval, 60 Multi-Domain, 70 Business Cards, 80 New Tab Page, 90 Wishlist, 100 Artifact Editor. A new addon starts at 110 unless it belongs to one of the groups. The positions are also written down in `ownpremises/includes/class-catalog.php`; `tests/integration/AdminTabsTest.php` fails when the two disagree.

No header carries an `Update URI`: WordPress.org does not accept it, and `bin/build.php` refuses to build a plugin that has one.

Nothing is inherited and nothing is implemented. Guard the call with `class_exists( 'Baukasten\Addons' )` and the addon still runs without the core — it just has nowhere to put its settings, which is what the "core plugin missing" notices in each addon are for.

The action fires **on `init` at priority 20**, not on `plugins_loaded`. That is deliberate: a tab title is a translated string, and translating before `init` trips the "translation loading was triggered too early" notice WordPress 6.7 added.

### Saving a tab's form

Tabs render inside the core's page, so they post to `admin-post.php` and come back through the core's helpers:

```php
add_action( 'admin_post_my_addon_save', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'my-addon' ), 403 );
	}

	check_admin_referer( 'my_addon_save' );

	// … sanitise and save …

	Baukasten\Admin::redirect_to_tab( 'my-addon', 'success', __( 'Settings saved.', 'my-addon' ) );
} );
```

`Baukasten\Admin` also gives you `page_url( $tab )` and `add_notice( $type, $message )`.

**Call `check_admin_referer()` in the handler itself**, not in a shared helper. PHPCS cannot see into a helper and will flag every `$_POST` read as unverified — and it is right to, because a reader cannot see it either.

---

## 3. Conventions

| | |
|---|---|
| Directory and slug | `ownpremises-<feature>` |
| Main file | `<slug>/<slug>.php` — `bin/build.php` relies on this |
| Class files | `includes/class-thing-name.php` for `Thing_Name`, WordPress style, not PSR-4 |
| Views | `admin/views/*.php`, `require`d from a class, variables documented in the file docblock |
| Namespace | `Baukasten\FeatureName` |
| Text domain | equal to the slug — translate.wordpress.org requires it. The built-in features use `ownpremises` |
| Hook prefix | `baukasten/` with slashes (PHPCS is configured to allow it) |
| Options | `baukasten_<feature>_<thing>` |
| View variables | `$baukasten_<abbrev>_*`, because PHPCS's PrefixAllGlobals sniff treats a view's locals as globals |
| Autoloading | plain `require_once` at the top of the main file; Composer maps `includes/` as a classmap, and no `vendor/` ships |
| Constants | `PLUGIN_DIR`, `PLUGIN_URL`, `PLUGIN_FILE`, `VERSION`, `TEXTDOMAIN` in the plugin's namespace |

In the addons, translations load on `init` priority 1, through `load_plugin_textdomain()`. The core does not call it (the WordPress.org review asked for that): WordPress loads language packs by itself, and since 6.8 also the files in `Domain Path`. A core installed from a GitHub ZIP is therefore English on WordPress 6.5 to 6.7. Every plugin ships `languages/<slug>.pot` plus a German `.po`/`.mo`; regenerate with WP-CLI, never by hand.

Plugin **names stay in English in every locale** — they are proper nouns. Descriptions are translated. The core's German `.po` carries the name with an identical msgstr and a translator comment saying so, to stop it being helpfully translated later.

---

## 4. Tooling

```bash
# per plugin, from its directory
composer install
composer lint                                  # PHPCS: WordPress Coding Standards + PHPCompatibilityWP
composer lint:fix                              # PHPCBF

# from the repository root
php -d extension=zip bin/build.php --all       # build/<slug>-<version>.zip for each plugin
php -d extension=gd  bin/make-assets.php <slug> # .wordpress-org/assets icon and banner
php -d extension=openssl bin/fetch-holidays.php  # New Tab Page holiday tables; once a year
```

`bin/fetch-holidays.php` writes `ownpremises-new-tab/data/holidays-islamic.php` (AlAdhan, `DIYANET`; Umm al-Qura, marked per line, after the date up to which AlAdhan vouches for DIYANET) and `holidays-jewish.php` (Hebcal, CC BY 4.0). Run it once a year and commit the result; the integration test fails when a table reaches less than two years ahead.

New Tab Page keeps its script and stylesheet as readable sources in `assets/src/` and ships them minified from `assets/js/` and `assets/css/`. After changing a source:

```bash
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.js  --minify --target=es2019 --legal-comments=none --outfile=ownpremises-new-tab/assets/js/new-tab.js
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.css --minify --outfile=ownpremises-new-tab/assets/css/new-tab.css
```

`bin/build.php` refuses to build when a plugin's header version and its `readme.txt` stable tag disagree. It copies everything not listed in that plugin's `.distignore`.

Translations:

```bash
wp i18n make-pot <dir> <dir>/languages/<slug>.pot --slug=<slug> --domain=<slug>
wp i18n make-mo  <dir>/languages <dir>/languages
```

Only `ownpremises/` has a `vendor/`; the others are linted with `../ownpremises/vendor/bin/phpcs`.

`bin/po-merge.py` builds a translated `.po` from a fresh `.pot` and existing translations — used when the three features' German moved into `ownpremises-de_DE.po`, and for filling in new strings from a JSON list:

```bash
python bin/po-merge.py <slug>/languages/<slug>.pot out.po <slug>/languages/<slug>-de_DE.po --extra new.json --report missing.json
```

On the development machine the PHP CLI used for tooling (PHP 8.4 from winget, `php` on the path) loads **no extensions by default**, hence the `-d extension=…` above; WP-CLI additionally needs `-d extension_dir=<php>/ext -d extension=mbstring`, and `wp i18n make-pot` on the theme fetches `theme-i18n.json` from develop.svn.wordpress.org, so it needs `curl` and `openssl` and network access. It is only a CLI there, not a test server.

The theme follows the theme convention, not the plugin one: its translations are `baukasten-tt5-fork/languages/de_DE.po` and `de_DE.mo` (`load_theme_textdomain()` looks for `<locale>.mo`), next to `baukasten-tt5-fork.pot`.

### Testing

There is no local test site any more. Changes are tested on the live site, https://bundeshub.de/ (an own VPS, WordPress in a Docker container, PHP 8.4), which runs all plugins and the theme:

- **Automated:** `tests/` holds PHPUnit integration tests that run in CI against the WordPress test suite in `wp-env`. They cover what must never regress: private content through embed, oEmbed and REST; forged consent; the card mail recipient; activation leaving core options alone; the rate limit; Form Privacy's filters.
- **Deploy:** over SSH (through WireGuard; the server is not reachable otherwise) to the VPS, where WordPress runs as the container `wordpress` and WP-CLI as a throw-away container sharing its network. Before every deployment, a database export and a tarball of `wp-content/plugins` and `wp-content/themes` go to a backup folder outside the web root. The archive is piped in over SSH, installed with `wp plugin install <zip> --force`, and the file permissions of the plugin folder are set to 755/644.
- **Logged in:** in the site owner's Chrome session, which already exists. Never sign out or in: the login asks for Two Factor.
- **Logged out:** `curl`, or a browser without the session.
- **Dangerous on a live site:** anything that sends mail to a third party, deletes data, or could lock the owner out (the rate limit — test it with `wp eval-file` and a documentation IP address, not through the login form). Ask first.
- **An old addon folder** (`baukasten-content-visibility` and the other two) must never be deleted through the Plugins screen: its `uninstall.php` deletes the data the core's feature now uses. Move or remove it on the file system.

Protocols of what was checked go to `docs/acceptance/<topic>.md`. Raw data from the site — Site Health exports, headers, inventories — stays in `docs/acceptance/raw/`, which is gitignored: this repository is public.

---

## 5. Traps

Every one of these cost time. They are listed so they cost it once.

**`script_loader_tag` is not handed one tag.** `WP_Scripts::do_item()` glues the translations, the `before` inline script, the `<script src>` and the `after` inline script into one string and filters that. Rewriting only the first `<script` in it disarms the tracker's *configuration* and leaves the tracker running — exactly backwards. See `Blocking_Scripts::disarm_script_tag()`.

**`oembed_result` runs before the cache, `embed_oembed_html` after it.** WordPress stores the return value of the first in post meta. Filtering there bakes your markup into that cache with the wording and settings of the day it was fetched, and the second filter then wraps it again. Wrap at output time only.

**Including `wp-login.php` from inside a method makes its variables local.** It is written to run at the top of a request, where they are globals, and `login_header()` reads `$error`, `$interim_login` and `$action` through `global`. Declare them before the include or the login screen loses its error box and its body class. See `Login_URL::serve()`.

**A rewrite rule cannot point at a file.** WordPress rewrites always resolve to `index.php`, so `/login/` is served by taking the request over on `wp_loaded` — the last hook before the query is parsed, and the same point in the bootstrap `wp-login.php` reaches on its own.

**`WP_CONTENT_URL` is defined before plugins load.** It comes from `siteurl` in `wp-settings.php`, so no filter reaches it, and a plugin that stores `plugin_dir_url( __FILE__ )` in a constant at include time is past even `plugins_url`. If you need asset URLs to follow something, filter `content_url`, `plugins_url`, `includes_url` *and* `script_loader_src` / `style_loader_src`. See `Domain_Router`.

**`#nav` and `.privacy-policy-page-link` are siblings on the login screen**, not a shared container, and core offers no filter to remove the logo `<h1>` or the "Go to site" link. The login card is three stacked blocks with matching borders and a one pixel overlap. There is no selector for "an element followed by another" short of `:has()`.

**A post slug is looked up lowercased.** `WP_Query::parse_query()` runs the requested name through `sanitize_title_for_query()`, which calls `strtolower()` unconditionally. A generated slug with capitals in it is stored as typed and searched for in lower case, so the post 404s while the admin list shows a permalink pointing straight at it. Base36, not base62. See `Slug::assign()`.

**`wp_unique_post_slug()` runs before `wp_insert_post_data`, not after.** Which is what makes generating a slug in that filter work at all: nothing downstream can append a `-2`, and because the filter always returns a non-empty `post_name` the title-derived fallback later in `wp_insert_post()` never fires either.

**Only the post type's own `rewrite` argument gives you working permalinks.** `get_permalink()` reads `WP_Rewrite::get_extra_permastruct()`, and only `WP_Post_Type::add_rewrite_rules()` ever fills that in. `'rewrite' => false` plus a hand-written `add_rewrite_rule()` serves the pretty URL and then has `redirect_canonical()` bounce it back to the ugly one, because that is what `get_permalink()` still returns.

**Removing `wp_enqueue_global_styles` leaves the Customizer CSS behind.** On a block theme that function unhooks `wp_custom_css_cb` itself, as a side effect. Take the function out to detach a theme and nothing unhooks it any more, so the Customizer CSS prints onto a page that has nothing else of the theme left on it. See `Renderer::strip_head()`.

**Translating before `init` trips a 6.7 notice.** Anything that produces a translated string — including a tab title — has to run on `init` or later.

**An old addon and its merged feature cannot both load.** WordPress includes active plugins in the sorted order of their paths, and `-` sorts before `/`, so `baukasten-consent-blocking-engine/…` is included before `ownpremises/ownpremises.php`. If the old plugin is still active when the new core arrives, every class of the feature already exists. `Baukasten\Features::load()` skips a feature whose old `PLUGIN_FILE` constant is defined, deactivates the old plugin on the next admin request, and only then records the structure version.

**A renamed plugin and its predecessor cannot both load.** They share the namespace, so the second one would declare every function twice. The new main files return early when the old plugin's constant exists (`baukasten…` sorts before `ownpremises…`, so the old one always comes first), and they declare no functions themselves: PHP declares a file's top-level functions before running its first line, `return` or not. That is why each addon has an `includes/bootstrap.php`. `includes/handover.php` in the core, and then `Features::retire_legacy_plugins()`, deactivate the old plugins silently; `Features::refuse_uninstall()` stops an old `uninstall.php` from deleting data its successor uses. On multisite this does not cover the new plugin being network-active while a single site still has the old one: network plugins load first. Deactivate the old one on every site before.

**A version number that does not change cannot trigger an upgrade.** The merge shipped as 1.0.0, like everything before it, so `Installer::maybe_upgrade()` never noticed it. `baukasten_structure` is a second version, for the shape of the plugin, checked on every `wp_loaded` — not `plugins_loaded`: Content Visibility's migration asks which post types exist, and before `init` there are none, so it would migrate nothing and cache an empty list of managed types.

**Contact Form 7 registers its handles on `wp_enqueue_scripts`.** A block theme renders the whole template — shortcodes included — before `wp_head`, so `wpcf7_shortcode_callback` fires before the handles exist and `wpcf7_enqueue_scripts()` from there is silently ignored. Take note in the callback and enqueue on `wp_enqueue_scripts` (Form Privacy's `Assets`).

**`wp_json_encode()` inside a double-quoted attribute ends the attribute.** `onsubmit="return window.confirm( <?php echo wp_json_encode( … ); ?> );"` prints `"…"` inside `"…"`, the attribute stops at the first quote, the handler is a syntax error, and the form submits without asking. The hardening button shipped like that. Wrap it in `esc_attr()`.

**`rest_endpoints` runs before authentication.** To hide a route from logged-out visitors, check `is_user_logged_in()` on `rest_pre_dispatch`, which runs after `rest_cookie_check_errors()` has reset a cookie without a nonce to user 0.

**`.distignore` matches path segments, not just paths.** `bin/build.php`'s `is_ignored()` tests every pattern against the full relative path *and* against each segment of it, so the `vendor` line meant for Composer also excludes `assets/js/vendor/anything`. The file vanishes from the release archive and from nowhere else — the plugin keeps working locally, and the ZIP ships a button that does nothing. Business Cards keeps its bundled QR encoder in `assets/js/lib/` for exactly this reason.

**A meta box that is not rendered still runs through the save loop.** A save posts nothing for a box that was hidden, and "posted nothing" is indistinguishable from "was cleared" — which for an unticked checkbox is true and for a whole hidden box is not. Business Cards hides its legal box when the Login Legal Pages addon supplies the links, and has to skip those fields in `Meta_Boxes::save()` or the next save of any unrelated field throws them away.

**A `.pkpass` needs `upload_mimes` and nothing else.** It is a ZIP, `finfo` reports `application/zip`, and that is in core's `$nonspecific_types` (`wp-includes/functions.php:3234`) — the branch it takes only requires the *declared* type's major part to be `application`. A `wp_check_filetype_and_ext` filter on top would only widen what gets past core's check.

**PHPCS's PrefixAllGlobals sniff treats view locals as globals.** Prefix them, or the build fails on a file that looks perfectly ordinary.

**A style variation inherits every key of `theme.json` it does not set.** Choosing a variation stores theme.json merged with it, so a rule written into theme.json for Organic — a filter on images, a radius on framed groups — would follow the site into Modernist and Nocturne. The theme keeps such rules in `style.css` and lets them read values (`--wp--custom--image--filter`, `--wp--preset--border-radius--frame`, `--wp--custom--button--align`) that each variation sets. A new design-specific rule follows the same pattern.

**A theme's own translations are `<locale>.mo`.** `load_theme_textdomain()` looks for `languages/de_DE.mo`; a file named like a plugin's (`<domain>-de_DE.mo`) is ignored on the front end while the theme details screen, which loads differently, still shows German.

**A page without `wp_head()` has no enqueue to hook into.** New Tab Page prints its own `<link>` and `<script>`, which PHPCS flags (`WordPress.WP.EnqueuedResources`) and which is intended: calling `wp_head()` would bring in the theme, block CSS, emoji, Statify's script and the admin bar, the very things the page exists to be without. The version in those URLs comes from the file contents (`Renderer::asset()`), which is what makes a year of `immutable` caching safe.

**A Content Security Policy without `unsafe-inline` still takes inline styles — by hash.** The page has two (the colour of the photo and a `<noscript>` rule); `Renderer::content_security_policy()` hashes the exact bytes it prints. Edit either string by hand in the template and the style silently stops applying.

**A search that forwards `?q=<host>` is an open redirect.** The search without JavaScript forwards to the engines in the settings only; anything that looks like an address gets an interstitial page with a link instead. A test covers it.

**AlAdhan's DIYANET calendar ends in January 2028.** Its method list says so ("… to 29 Şaban 1449 AH"), and asking for a later date returns HTTP 500. The fetch script falls back to Umm al-Qura for those feasts, which agreed with DIYANET for every feast from 1445 to 1448, and marks the lines. Running it again each year replaces them as the range grows.

**Never run `phpcbf` from the repository root.** Without a ruleset next to it, it falls back to the PEAR standard and rewrites every PHP, JS and CSS file it is pointed at. Run it from inside the plugin directory, or pass `--standard=<plugin>/phpcs.xml.dist`.

**A template that prints fields itself never meets the post password.** Core enforces it in `the_content` (the form replaces the content) and on a few other reads, not at the front door. Business Cards and New Tab Page render outside the theme, so a "Password protected" page or card showed everything to everybody until each renderer asked `post_password_required()` itself. The same goes for every side door of such a page: files (`?action=vcf`, `?action=pkpass`), REST routes and form endpoints. The cookie travels with a same-origin `fetch()`, so the check is the same there.

**`wp-login.php?action=postpass` does not check the password.** It sets the cookie to the hash of whatever was typed and redirects; the check happens when the page is shown. A limit on login failures never sees a wrong guess, so `Rate_Limit` counts submissions to `postpass` itself, right or wrong.

**With a login address set, `login_post` rewrites the password form's action to `/login/?action=postpass`.** That is `Login_URL::filter_site_url()` working as designed; the test `test_password_form_posts_to_the_login_address` keeps it so.

**`Header always set` in `.htaccess` replaces the header PHP sends.** It does not add a second one. bundeshub.de set `Content-Security-Policy "frame-ancestors 'self'"` and `Referrer-Policy` that way, so every policy a plugin sent was silently gone — New Tab Page survived only because it prints its policy as a `<meta>` tag as well. `sandbox` cannot be set from a `<meta>` tag, so Artifact Editor checks with a loopback request whether its header arrives and otherwise serves HTML in a sandboxed `<iframe srcdoc>`. On bundeshub.de the two lines now carry `"expr=-z resp('Content-Security-Policy')"` (and `'Referrer-Policy'`): the default still applies, unless PHP has sent its own.

**`wp_trash_post()` and `wp_untrash_post()` run the content through kses again.** Both go through `wp_update_post()`, and so through `content_save_pre`. A visitor without `unfiltered_html` who trashes an HTML artifact would strip its scripts on the way to the trash. `Store::unfiltered()` takes those filters off for the trash and the restore as well as for the save.

**Untrashing makes a post a draft.** Since 5.6 `wp_untrash_post()` restores to `draft` unless `wp_untrash_post_status` says otherwise. For anything with a public address that is a 404 after the restore.

**A `srcdoc` frame inherits the Content Security Policy of its page.** A strict policy on the editor would also apply to every preview inside it, and an HTML artifact's CDN scripts would not load. The editor page sends none on purpose; the preview frames carry the sandbox instead.

**A sandboxed document without `allow-same-origin` loads fonts cross-origin.** Its origin is opaque, so `@font-face` from the site's own host needs CORS headers the server does not send. Markdown artifacts are therefore not sandboxed (their HTML is cleaned by `wp_kses()` and the page allows only the plugin's script), and the Markdown preview uses `allow-same-origin` without `allow-scripts`.

**`redirect_canonical()` turns `?post_type=…&p=<id>` into the pretty permalink.** For a post type whose address is its only secret, that answers an enumeration of IDs with the addresses. Artifact Editor serves an artifact only when it was asked for by its slug and sends a 404 otherwise.

**WordPress hides unknown admin bar nodes below 783 px.** A node added with `admin_bar_menu` needs its own CSS to stay in the phone-sized bar (`assets/css/admin-bar.css` in New Tab Page).

---

## 6. Where things are

```
ownpremises*/               the core and five addons
baukasten-wishlist/         to be split off
baukasten-artifact-editor/  to be split off
ownpremises/features/       Content Visibility, Login Legal Pages, Consent Blocking Engine
baukasten-tt5-fork/         the theme; styles/ holds Organic, Modernist, Nocturne and the Noto presets
bin/build.php               packaging, one plugin or theme, or --all
bin/make-assets.php         directory icon and banner
bin/po-merge.py             carries translations into a fresh .pot
bin/make-wordlist.php       Artifact Editor's six-word slugs, from the EFF large wordlist
tests/                      PHPUnit integration tests, run in wp-env
docs/DEVELOPER-GUIDE.md     this file
docs/RELEASING.md           tags and releases, and the one-shot slug step at a later first submission
docs/WORDPRESS-ORG-COMPLIANCE.md   guideline-by-guideline readiness (submission on hold)
docs/briefings/             the September 2026 briefings and what came of them
docs/acceptance/            protocols from the live site
docs/theme/TT5-FORK.md      the theme: token mapping, variations, contrast
.github/workflows/          lint.yml (PHPCS, php -l), integration.yml (tests), release.yml (ZIPs per tag)
```

Each plugin also carries its own `README.md` (German) and `README.en.md` (English) — how it works, and its known gaps — and `readme.txt` (what the directory shows). German is the primary language of the READMEs; both versions are kept in step.

---

## 7. Releasing

The addons are at 1.0.0, except Business Cards and New Tab Page at 1.0.1 (passwords) and Wishlist at 1.1.0; Artifact Editor is new at 1.0.0 and the core goes to 1.0.3 with it (it lists the addon), the theme is at 1.5. Released on GitHub; publishing to WordPress.org is on hold.

The procedure lives in [`RELEASING.md`](RELEASING.md). For the day the directory submission is
taken up again it also holds the one irreversible step: **WordPress.org derives the directory slug
from the `Plugin Name` header, and it can only be corrected once, before a reviewer picks the
submission up.** Left alone every one of our five would land under the wrong slug, and the slug is
also the folder name and the text domain. 

`docs/WORDPRESS-ORG-COMPLIANCE.md` lists what is still outstanding for that.

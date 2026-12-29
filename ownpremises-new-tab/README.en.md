# OwnPremises Addon: New Tab Page

[Deutsch](README.md) · **English**

Turns one page into a browser start page: search, favourites in groups, a greeting and a background, detached from the theme. No tracking; the few outside requests it can make are listed under *External services* in `readme.txt`.

An addon for [OwnPremises - Privacy and Business Tools](../ownpremises). It replaces the standalone PHP script `bhub start`.

| | |
|---|---|
| Requires WordPress | 6.5 |
| Requires PHP | 8.1 |
| Requires plugin | `ownpremises` |
| Tab | `new-tab`, position 80 |
| License | GPLv2 or later |

## How the page is chosen

On the addon's tab, **Settings → OwnPremises → New Tab Page → Page**, with a `wp_dropdown_pages()` field (option `ownpremises_new_tab_page`). It is no longer a field on Settings → Reading: the tab holds every setting of the addon.

- Only a published page. The posts page is refused (its posts would disappear) with a message and the old choice stays; the homepage is allowed, then the new tab page is the homepage. `Page_Setting::validate()` decides.
- The page carries the post state "New tab page" in the page list and a notice in both editors.
- Trashing, deleting or unpublishing it resets the option, as core does for `page_on_front`.
- The tab can create a page ("New Tab", slug `start`) if that slug is free.

## Output

`Renderer` swaps the template on `template_include` (priority 99) for `is_page( $id )` and sends its headers on `template_redirect` priority 1. Content Visibility guards private content at priority 0, so a private page sends logged-out visitors to the login screen before this addon does anything.

The template has no `wp_head()` and no `wp_footer()`. Consequently no theme, block CSS, emoji, admin bar or Statify script. Statify's server-side counter is told to skip the page (`statify__skip_tracking`) — a new tab is not a visit. Asset URLs go through `plugins_url()` so Multi-Domain can rewrite them, and they carry a version taken from the file's contents (`?ver=1.0.0.<hash>`), so the web server may let browsers keep them for a year; the plugin ships no `.htaccess` for that (the directory does not allow hidden files), set it in the server configuration.

Headers: a Content Security Policy without `unsafe-inline` (the two inline styles are allowed by hash; `images.unsplash.com` only in the Unsplash mode), `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-cache, private`. The script reads its configuration from `<script type="application/json" id="op-config">`.

## App (manifest and service worker)

`PWA` serves two files on `wp_loaded`, from the site's root with a query argument — `/?ownpremises-new-tab=manifest` and `/?ownpremises-new-tab=sw` — because a rewrite rule cannot point at a file, and a script under `wp-content/plugins/` could not control the page. The worker's source is `assets/sw.js`, a template: `PWA::worker()` fills in its cache name (a hash of the files it keeps, so a changed file means a new worker and the old cache is deleted), the page's path and the three files it keeps ready (style sheet, script, font).

The page is shown from the cache and fetched again in the background (stale-while-revalidate); the files are cache-first. Searches, addresses (`?q=`, `?e=`), REST and other hosts are never touched. The browser registers the worker from `new-tab.js` — the policy allows no inline script — and the policy has `worker-src 'self'` and `manifest-src 'self'`.

**Only a public page is kept.** `PWA::enabled()` is true for a published page without a password that Content Visibility does not make private, at an address with a path (not `?page_id=`). Then the response carries `X-OwnPremises-New-Tab-Cacheable: 1` and its REST nonce is left out (a nonce is one person's and runs out; the REST routes are public). The worker keeps a response only with that header, and deletes what it has when the header is missing, so a page that turns private or gets a password is shown from the cache at most once more. The script then unregisters the worker, and the worker URL answers 404, which makes a browser drop it by itself. The manifest is named after the site, not the page, for the same reason.

The manifest is built per request, so Multi-Domain gets the host it was asked on. Icons come from the site icon (192 and 512 px); without one the page still has its worker but the browser will not offer to install it.

## Search

`Search` decides whether an entry is an address or a search, in PHP and, with the same rules, in `assets/src/new-tab.js`. Without JavaScript the form is a `GET` on the page with `q` and `e`:

- a search is forwarded (303) to the engine's host, which comes from the settings;
- an address is **not** forwarded — `templates/address.php` shows a link instead. A page that forwards `?q=<host>` would be an open redirect on this site's domain.

Suggestions: `GET /wp-json/ownpremises-new-tab/v1/suggest?q=`. The server asks Startpage (`osuggestions`, in the site's language) and passes the answer on; there is no setting for the provider. Ten minutes in a transient, `Cache-Control: private, max-age=300`, 60 requests a minute per `wp_hash( REMOTE_ADDR )` (the address itself is never stored), `q` up to 120 characters. The browser aborts stale requests and waits 110 ms.

## Backgrounds

| Mode | Source |
|---|---|
| `media` (default) | images chosen in the media dialog, served as `<img srcset sizes>` |
| `unsplash` | API pool of 30 in the option `ownpremises_new_tab_unsplash_pool`, three hours; hotlinked photos at screen size |
| `off` | gradient |

The dominant colour is computed once from the smallest size of each image (GD, then Imagick) and stored in `_ownpremises_new_tab_color`.

Unsplash photos are hotlinked from images.unsplash.com, as the API guidelines require, and **there is no consent step**: the visitor's browser contacts Unsplash on every visit in that mode, which sends the IP address and browser details to Unsplash, Inc. (USA). The tab says so in a privacy notice and the site owner has to name it in the privacy policy. With the media library or no photo, the page loads nothing from third parties.

The access key lives in `ownpremises_new_tab_unsplash_key` (not autoloaded) and is read only by the request that calls the API. It is in no HTML and no REST answer; a test checks both.

## Favourites

Titles and addresses, `http`/`https` only; links sit in the bar or in groups. A link has no icon of its own: the page shows the one of its site, or its first letter. On saving and weekly (WP-Cron `ownpremises/new_tab/refresh_icons`) the server fetches each site's icon — `<link rel="icon">`, then `/favicon.ico` — with a 3 s timeout, at most 100 KB, accepted by magic bytes (PNG, ICO, GIF, JPEG, WebP; **no SVG**, which would be executable when opened directly from `uploads/`), and stores it under `uploads/ownpremises-new-tab/icons/`, one per host. Without one the bar draws a monogram.

**The bar.** Stored in `ownpremises_new_tab_settings['bar']`, an ordered list of what the bar shows: `{type: link, title, url}`, `{type: separator}` and `{type: group, id, name, icon, links: [...]}`; the links of a group may be separators too. A group's `id` is generated on the server (`g` and six hex digits) and stays when it is renamed; its `icon` is an attachment ID, `0` for the standard symbol. At most 40 links in all, 10 groups (30 characters per name) and 20 separators; a group over the limit hands its links to the bar rather than losing them. A separator at the start or end of a list, and a doubled one, is dropped (`Settings::clean_bar()` and `Settings::trim_separators()`; the tab saves through the first, the tests cover both). Links stored with an `icon` address from earlier versions are read without it.

**Migration.** Settings saved while the bar was a flat list (`favorites`, each row with an optional `group` name) are read as a bar until the tab saves again: a group is a name, placed where its first link is (`Settings::bar_from_favorites()`, ids derived from the name). Nothing is written until then, and saving drops `favorites`.

**Group icon.** The standard symbol is a folder drawn by the style sheet as a CSS mask in the colour of the bar, so it needs no request and follows light and dark. "Own image" takes an image from the media library (`wp.media`), shown at 16 px from the thumbnail size (`Favicons::group_icon()`); if the image is deleted later the standard symbol comes back. "Standard icon" resets it.

**Page rendering.** The template prints a group as its icon, name and links, which is all that shows without JavaScript. The script turns it into one button (the icon moves into it), and the links open in a single popup beside the list, not in it, because the list clips (`overflow: hidden`). A group that does not fit moves into the » menu under a heading with its icon. A group without a usable link is not shown.

**Manager.** `admin/views/settings-tab.php` prints the frame and `assets/js/favorites.js` draws the rest, modelled on the favourites manager of a browser: a tree on the left (the bar and its groups, one level), the entries of the chosen level on the right, a toolbar to add a favourite, a group or a separator, and a menu with "Sort by name" (it sorts between separators, groups first). A row has a handle, a round tick box, the icon the page will show, title and address, edit and delete. Edit and add open a native `<dialog>` (name and address; name and icon for a group). Rows move by dragging the handle (jQuery UI Sortable with touch punch, both shipped with WordPress, no request to anyone), by the arrow keys on the handle, or by dropping them on a group in the tree; with ticked rows a bar offers "Move to…" and "Delete". Deleting a group keeps its links in the bar. The server prints the stored bar as JSON for the script (`Settings_Tab::manager_data()`, with the favicons and every text) and as hidden fields; the script rebuilds the fields on submit (`bar[i][type|title|url|id|name|group_icon]`, `bar[i][links][j][…]`), which is what `clean_bar()` reads, so a save without JavaScript keeps what is stored. A counter shows the limits, and leaving with unsaved changes asks first.

**Titles.** A link saved without a title gets its page's title: `Favicons::page_title()` fetches the address with `wp_safe_remote_get` (3 s, at most 100 KB, HTML only), reads `<title>`, and cuts it to 60 characters. At most 8 per save and 15 s in all (`Settings_Tab::MAX_TITLE_FETCHES`, `TITLE_BUDGET`); what does not answer stays empty and shows its host. This is the same kind of request as the icon fetch, made by the server to an address the user typed.

## Greetings and holidays

Settings (tab → Greeting): show a greeting at all, show holiday greetings, and an own list (one per line) that replaces the built-in pool of 52 nerdy business greetings. The holiday greetings stay.

`data/greetings-<locale>.php` with the keys `random` and `holidays`, chosen by `determine_locale()` with `en_US` as the fallback. Jokes are localised, not translated, so they are not in the `.po` file.

A holiday owns the ISO week its anchor falls into (`o`/`W`, site time zone). Two anchors in one week: the one closer to today wins, then table order — 2 October 2027 (Rosh Hashanah) and 3 October (German Unity Day) are the case that exists.

| Holiday | Date | Source |
|---|---|---|
| Carnival in Cologne | Easter − 52 days | calculated |
| Easter | Easter Sunday | calculated (Meeus), not `easter_date()` |
| Eid al-Fitr, Eid al-Adha | 1 Shawwal, 10 Dhu al-Hijjah | `data/holidays-islamic.php` |
| Europe Day | 9 May | fixed |
| Rosh Hashanah, Yom Kippur | 1 and 10 Tishri | `jewishtojd()`, else `data/holidays-jewish.php` |
| German Unity Day | 3 October | fixed |
| Christmas, New Year's Eve | 24 and 31 December | fixed |

`bin/fetch-holidays.php` writes both tables: AlAdhan with `calendarMethod=DIYANET` — the calendar of the Diyanet, which the DITIB congregations in Germany follow — and, after the date up to which AlAdhan vouches for it (January 2028), Umm al-Qura, each such line marked; Hebcal, whose content is CC BY 4.0, for the Jewish dates. Nothing is fetched while the site runs.

`?op_date=YYYY-MM-DD` shows another day, for users with `manage_options` only. Filter: `ownpremises/new_tab/now`.

## Fonts

Noto Sans, semi-condensed (width 87.5 %, weights 400 to 600 as one variable instance made from the variable font with fontTools), `latin` and `latin-ext` as WOFF2 in `assets/fonts/`, SIL Open Font License 1.1 (`OFL-Noto-Sans.txt`). Only 600-latin is preloaded.

## Sources of the script and stylesheet

`assets/src/new-tab.js` and `assets/src/new-tab.css` are minified into `assets/js/new-tab.js` and `assets/css/new-tab.css` with esbuild, and **the sources ship in the plugin**, next to the minified files:

```bash
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.js --minify --target=es2019 --legal-comments=none --outfile=ownpremises-new-tab/assets/js/new-tab.js
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.css --minify --outfile=ownpremises-new-tab/assets/css/new-tab.css
```

`assets/js/favorites.js`, `assets/js/admin.js` and `assets/sw.js` are not minified.

## Password and admin bar

WordPress's "Password protected" visibility works on the page. `Renderer::is_locked()` is `is_new_tab() && post_password_required()`; a locked request gets `templates/locked.php` — a form from `get_the_password_form()` — and `take_over()` neither searches, forwards nor builds the view with favourites, greetings or backgrounds. The REST routes answer 401 while the password is missing; the cookie travels with the page's own `fetch()`. The lock page carries no inline style, so its policy has no hashes.

A signed-in user passes, whatever the role, through the `post_password_required` filter — for this page only. Content Visibility's *Private* still wins: the guard runs first and sends a logged-out visitor to the login.

The password form posts to `/login/?action=postpass`; OwnPremises counts every submission per address and answers 429 after ten in fifteen minutes (settings on the Login & Legal tab).

`Admin_Bar` adds the node `ownpremises-new-tab` (priority 35) for every signed-in user with the `read` capability when the page is published, in the front end and in `wp-admin`. `assets/css/admin-bar.css` keeps it in the bar below 783 px, where WordPress hides every node it does not know. On the page itself there is no bar.

## Icon, footer

The page's own icon is the site icon (`get_site_icon_url()`), or `/favicon.ico`, which WordPress answers with its own icon. The footer links are the site's standard — the privacy policy and, with Login Legal Pages, terms and imprint — and there is nothing to set.

## Hooks

| Hook | Type | Purpose |
|---|---|---|
| `ownpremises/new_tab/template` | filter | the template file |
| `ownpremises/new_tab/pwa` | filter | whether the page is an app (manifest, service worker, cache) |
| `ownpremises/new_tab/greetings` | filter | the greeting pool and holiday greetings |
| `ownpremises/new_tab/holiday` | filter | the holiday of the week |
| `ownpremises/new_tab/now` | filter | the date the page is rendered for |
| `ownpremises/new_tab/legal_links` | filter | the footer links |
| `ownpremises/new_tab/compute_jewish_dates` | filter | `false` forces the table |

## Not included

An Unsplash proxy and copying API photos into the library (against the API guidelines), holiday lookups at run time, nested groups, importing or synchronising browser bookmarks.

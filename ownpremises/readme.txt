=== OwnPremises - Privacy and Business Tools ===
Contributors: trstnbde
Tags: privacy, gdpr, consent, login, hardening
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Blocks third parties until consent, makes content public or private, puts legal links on a tidy login screen, and offers opt-in site hardening.

== Description ==

OwnPremises keeps your site's data on your own premises: it blocks third parties until the visitor agrees, and uses no outside service itself.

This plugin contains the privacy tools. The business tools, such as digital business cards or a separate domain for a landing page, are separate addon plugins, so you install only what you need. Everything is configured on one screen under **Settings → OwnPremises**. Built in are:

* **Consent Blocking Engine** — blocks non-essential scripts, styles, embeds, resource hints, Gravatar and emoji until the visitor has consented, keeps an auditable consent log, and offers optional hardening measures.
* **Content Visibility** — a public/private switch for every post, page and public custom post type. Private content is readable by logged-in users only, regardless of their role.
* **Login Legal Pages** — links to your privacy policy, terms and imprint on the login screen, an optional login address of your own such as `/login/`, and a rate limit on failed sign-ins.

All three parts load when the plugin is active. Consent blocking, the visibility switch, the login screen's legal links and the rate limit work right away; the hardening measures and the login address are off until you switch them on. More features come as separate addon plugins, which add their own tabs to the same screen: Multi-Domain Landingpage, Business Cards, Two-Factor Approval, Form Privacy and New Tab Page.

= Consent: what it blocks =

The plugin keeps requests from reaching third parties until the visitor has consented. It does not include a consent banner: a banner from your theme or from another plugin hands the visitor's decision to this plugin (see the FAQ). Without one, blocked embeds still carry their own two buttons, and everything else from other hosts stays blocked. It covers:

* **Scripts and stylesheets** from other hosts, or any handle you assign to a category. A blocked script gets `type="text/plain"`, so the browser neither fetches nor runs it. Inline configuration attached to a blocked handle is blocked with it.
* **ES modules**, including Interactivity API block scripts.
* **`dns-prefetch` and `preconnect` hints** to other hosts. A hint is a connection, and a connection is an IP address handed over.
* **Embedded content** — YouTube, Vimeo, anything oEmbed. The iframe is parked in a `<template>` behind a short notice and two buttons: load this one embed, or allow the whole category from now on.
* **Gravatar.** A local placeholder is served instead.
* **The emoji polyfill**, which pulls a bundle from `s.w.org`.

Every response is rendered in the same blocked state for every visitor, so a full page cache can store it whole. A small script in the browser then reads the consent cookie and puts back exactly what that visitor allowed. That script and its stylesheet are only loaded on pages that need them: pages that load something from another host or contain an embed.

= Consent: the log =

Every decision is appended to its own table; nothing is ever updated in place, so the history of a visitor's decisions can be reconstructed — which is what Article 7(1) GDPR asks a controller to be able to do. It holds no IP address, no user id and no user agent, only a random id from the visitor's own cookie, the categories, the policy version and the time. Rows older than the retention period (24 months by default, never less than 13) are deleted once a day. Export the log as CSV or JSON at any time.

The consent endpoint only accepts JSON sent from a page of this site (same scheme, host and port), so another site cannot forge a decision.

= Site hardening =

Some leaks are not a decision a visitor could sensibly make. For those the Consent tab has a list of measures, **each of them off until you switch it on**: do not store the commenter's IP address, stop the dashboard from calling api.wordpress.org for its news widget and browser check, hide the REST user list, author archives, the author fields of oEmbed responses and the users sitemap (they publish the name an administrator logs in with), and switch off XML-RPC or application passwords.

The button **Apply privacy hardening and defaults** switches on the blocking and hardening measures (except speculative loading and application passwords, which stay as they are) and puts the whole site into a defensible default state in one pass: comments and pings closed on every entry, registration off, search engines discouraged, every discussion option off, avatars off, the credentials on Settings → Connectors emptied. It needs the `manage_options` capability. `wp ownpremises harden` does the same from the command line.

The hardening routine never runs on its own — not on activation, not on update — only from the button on the settings tab or the WP-CLI command. It reports what it changed and is safe to run again. It changes the site rather than the plugin, which is why the button asks first.

= Content Visibility =

WordPress already has a "Private" post status, but it is tied to the `read_private_posts` capability. This adds a second, independent flag: private means logged in, any role; logged out means not at all.

The switch appears as a column on every list table, as bulk actions, and as a box in the editor. The flag is enforced in single views, the embed view and the oEmbed endpoint, archives, search, feeds, sitemaps, previous/next links, comments and WordPress' own REST API. It does not cover files in the uploads folder, which stay reachable under their direct address, nor themes and plugins that read the database themselves. Making content private also empties the page cache of WP Super Cache, W3 Total Cache, WP Rocket and LiteSpeed Cache.

An entry with no stored flag counts as private, so installing the plugin marks every entry that already exists as public. Only content created afterwards defaults to private.

= Login Legal Pages =

The login screen becomes one card with your privacy policy, terms and imprint under the form. The WordPress header and the "Go to <site>" link are removed.

On the Login & Legal tab you can give the login screen an address of its own, such as `/login/`. This is off by default, and an address already used by a page or another plugin is not accepted. `wp-login.php` keeps working and redirects there. That address is a convenience, not a security feature.

The rate limit is. Five failed sign-ins within fifteen minutes lock the IP address out for fifteen minutes, even with the correct password, and every further lockout within a day doubles the wait, up to 24 hours. It counts on the login screen, XML-RPC and application passwords alike, and wrong two-factor codes from the Two Factor plugin count too. Addresses are stored hashed and only for as long as the lock lasts, and never per user name, so nobody can lock another user out. Password reset requests are limited to three per address and hour.

= Writing an addon =

An addon is an ordinary plugin. It declares `Requires Plugins: ownpremises` in its header and registers a tab:

`
add_action( 'ownpremises/register_addons', function () {
    OwnPremises\Addons::register( array(
        'id'          => 'my-addon',
        'title'       => __( 'My Addon', 'my-addon' ),
        'plugin_file' => MY_ADDON_FILE,
        'render'      => 'my_addon_render_tab',
    ) );
} );
`

== Installation ==

1. Install and activate **OwnPremises - Privacy and Business Tools**.
2. Open **Settings → OwnPremises**. Consent blocking starts immediately, with third-party assets in the "Functional" category. If you want visitors to be able to allow them, connect a consent banner (see the FAQ).
3. Browse a few front end pages while logged in, so the Consent tab can list which scripts and styles your site actually loads, and put each in the right category.
4. Pick your terms and imprint pages on the **Login & Legal** tab, and enter a login address there if you want one. The privacy policy is set under **Settings → Privacy**, where WordPress keeps it.

== Frequently Asked Questions ==

= I used the separate addons Consent Blocking Engine, Content Visibility or Login Legal Pages. What happens to them? =

They are part of this plugin now. Activating it deactivates the old plugins; their settings, the visibility flags and the consent log are used exactly as they are. Then remove the old plugin folders by FTP or SSH. **Do not delete them on the Plugins screen**: their own uninstall routine would delete the data this plugin now uses.

= I used this plugin when it was called Baukasten - Privacy Toolkit. How do I move? =

Install and activate OwnPremises while the old plugin is still active. The next page you open in the dashboard deactivates the old one, and all settings, visibility flags and the consent log are used as they are. Do the same with the addons, then remove the old folders by FTP or SSH.

= Will the consent blocking break my site? =

Assets served from your own domain are never blocked; only third-party ones are, and only until consent. If a third-party script is genuinely necessary, put its handle in the "Necessary" category.

= Where is the banner? =

The plugin does not include one. A banner from your theme or another plugin sends the decision as JSON to `POST /wp-json/ownpremises-consent/v1/consent`, for example `{ "categories": ["functional"] }`; the full address is shown on the Consent tab. Blocked embeds carry their own two buttons and work without a banner.

= Does the hardening button undo itself when I deactivate the plugin? =

No. It changes WordPress settings and your posts, not plugin settings.

= Does the plugin change my site on its own? =

Four things work as soon as the plugin is active: third-party assets are blocked until consent, content you create from then on is private until you make it public (existing content stays public), the login screen gets its simpler look, and failed sign-ins are rate limited. Which assets are blocked, which post types get the visibility switch and how the rate limit counts can be changed on the tabs.

Everything else is **off until you switch it on**: the login address, switching off XML-RPC, hiding the REST user list, author archives, the user sitemap and oEmbed author names, not storing commenters' IP addresses, and blocking dashboard requests. Automatic updates are left entirely to WordPress.

= Can this lock me out? =

The login address cannot: `wp-login.php` keeps working. The rate limit locks out an IP address, never an account, and only after repeated failures. If it ever locks you out, wait, or delete the transients starting with `ownpremises_login_lock_`.

= Can I let an editor manage these settings? =

Yes. Grant the `manage_ownpremises` capability to any role. The hardening button and Content Visibility additionally check `manage_options`, Login & Legal `manage_privacy_options`.

= Does the plugin phone home? =

No. It contacts no external server, loads nothing from a CDN, and collects no usage data.

= What happens to my data if I delete the plugin? =

Its options, the visibility flags and the consent log table are removed. Export the log first; the Consent tab says so as well.

== External services ==

The plugin makes no request to any third party. The consent endpoint (`/wp-json/ownpremises-consent/v1/`) is on your own site, and the consent log stays in your own database.

== Screenshots ==

1. The Consent tab: what is blocked until a visitor consents, and the measures that do not depend on consent.
2. The overview tab, where the addons are activated, deactivated and deleted.

== Changelog ==

= 1.1.1 =
* The plugin no longer switches the theme. If the theme's former folder is still active, a notice on the Themes screen and the Dashboard points to Appearance → Themes; customizations, templates and styles move over once you activate the theme there.
* The consent log table installs under strict SQL modes (no zero-date default), and its schema version is recorded only once the table exists.
* Content Visibility: the update to 1.1.0 could leave a post with its former private flag next to a new public one, and lists (REST API, sitemaps, archives) then showed it to visitors. Such posts are repaired once on update, private first, and a post that carries a private flag is treated as private everywhere.

= 1.1.0 =
* Renamed throughout: options, tables, post meta, scheduled tasks and other stored names change from "baukasten" to "ownpremises". The core moves existing data once on update. Formerly Baukasten - Privacy Toolkit.
* The capability is now manage_ownpremises, the consent cookie ownpremises_consent (a decision stored under the former cookie is carried over), and the REST namespaces start with ownpremises-.
* The bundled German translation loads again from the package.
* Wishlist and Artifact Editor are separate plugins now: Wunschliste and wp-Artifact-Editor.

= 1.0.0 =
* First release.
* Consent Blocking Engine: blocks scripts, styles, ES modules, resource hints, embeds, Gravatar and emoji until the visitor consents, with an auditable consent log.
* Site hardening measures (comment IP addresses, dashboard requests, XML-RPC, REST user list, author archives and more). All off until you switch them on.
* Content Visibility: a public/private switch for posts, pages and public custom post types.
* Login Legal Pages: legal links on the login screen, an optional login address and a rate limit for sign-ins and page passwords.
* One settings screen under Settings → OwnPremises with a tab for every addon.

== Upgrade Notice ==

= 1.1.1 =
Fixes posts that the update to 1.1.0 left private on their own page but listed publicly. No longer switches the theme on its own; the consent log table installs on databases with a strict SQL mode.

= 1.1.0 =
Moves the data stored under the former name once. Back up the database before updating.

= 1.0.0 =
First release.

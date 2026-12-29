=== OwnPremises Addon: New Tab Page ===
Contributors: trstnbde
Tags: start page, new tab, search, favorites, privacy
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: ownpremises
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turns one page into a browser start page: search, favourites in groups, a greeting and a background. Detached from your theme, no tracking.

== Description ==

A browser start page is opened dozens of times a day and has one job. This addon makes one page of your site that page: you pick it on the addon's tab under **Settings → OwnPremises**, and it shows search, favourites and a greeting instead of its content.

The page is served from its own template. No theme, no block CSS, no admin bar, no tracking script, a Content Security Policy without `unsafe-inline`, and a font that lives on your server.

* **Search** with a menu of engines — Startpage (default), Brave, Google AI mode, Perplexity, Yandex — each editable and switchable. `@s`, `@b`, `@g`, `@p` and `@y` followed by a space search one engine once. Addresses such as `heise.de` or `localhost:8080` open directly; `Alt` or `Ctrl` with `Enter` opens a new tab; `/` focuses the field.
* **Suggestions** from Startpage, asked for by your server, so Startpage sees what was typed but not who typed it.
* **Favourites bar** in the style of the Firefox bookmarks toolbar. What does not fit moves into a » menu. Links can be put into groups with an icon of their own that open from one button, and set apart by separator lines; a link without a title gets the title of its page. Icons are fetched by the server and served from your site.
* **Loads from the cache.** A public page is a progressive web app: your browser keeps it and its three files and shows them at once, then fetches the page again in the background. It can be installed from the browser's menu. A private or password protected page is never kept.
* **Background** from your media library (default), from Unsplash, or a plain gradient.
* **A greeting** at random from 52 nerdy business greetings or your own list, or on one of ten holidays — Carnival in Cologne, Easter, Eid al-Fitr, Europe Day, Eid al-Adha, Rosh Hashanah, Yom Kippur, German Unity Day, Christmas, New Year's Eve — the holiday's own in the week it falls in. Both can be switched off.
* **Footer links** to the privacy policy and, with Login & Legal, terms and imprint, as the site has them.

= Backgrounds =

**Media library.** Photos you download from unsplash.com and upload yourself. The Unsplash License allows that, also commercially, and asks for no credit; credit is welcome, and the image caption is where it goes. Nothing is loaded from another host.

**Unsplash.** One API call fills a pool of 30 photos for three hours. The photos are loaded from images.unsplash.com directly, as the Unsplash API guidelines require, so each view is credited to the photographer. **That sends every visitor's IP address and browser details to Unsplash without asking first, so name it in your privacy policy.** The settings tab carries a notice to that effect. The access key stays on the server and is never printed.

No proxy and no copying of API photos into the library: Unsplash does not allow either.

= Holidays =

The dates are not fetched while your site runs. Easter and Carnival are calculated, five dates are fixed, the Jewish ones are calculated with PHP's calendar extension or read from a table, and the Islamic feasts are read from a table made when the plugin was written. Sources: Hebcal (CC BY 4.0) for the Jewish calendar, and the AlAdhan API for the Islamic feasts, following the calendar of the Diyanet, which the DITIB congregations in Germany follow. Where AlAdhan no longer vouches for that calendar (from February 2028), Umm al-Qura is used.

= Privacy =

With photos from the media library or none, the page makes no request to a third party. Suggestions, icons and the titles of pages you add as links are fetched by your server; the visitor's address and cookies never reach those providers. With photos from Unsplash, the visitor's browser loads them from Unsplash. The browser stores the last engine and the last three greetings in `localStorage`, and a public page and its files in its own cache (service worker), nothing else.

== Installation ==

1. Install and activate OwnPremises - Privacy and Business Tools, then this plugin.
2. Open **Settings → OwnPremises → New Tab Page** and press "Create page and select it", or choose any page there.
3. Add favourites and choose a background there.
4. Set the page's address as the new tab page of your browser.

== Frequently Asked Questions ==

= Who can open the page? =

Whoever the page's visibility allows. Switch it private with Content Visibility and logged-out visitors are sent to the login screen. Favourites can give away addresses that are meant to stay private, so think before leaving it public.

= Can I protect the page with a password? =

Yes, with WordPress's own "Password protected" visibility. A visitor who is not signed in then sees a password form and nothing else — no favourites, no search, no suggestions. Signed-in users see the page without the password. Passwords are rate limited by OwnPremises.

= How do I change the icon of a group? =

Click the pencil of the group in the favourites manager and press "Own image" to choose a picture from your media library; "Standard icon" brings the folder back.

= How do I add a separator line? =

Choose the place with the group on the left ("Bar" or a group) and press "Add a separator"; drag the line where you want it.

= Can a favourite have an icon of its own? =

No. It shows the icon of its site, which your server fetches, or its first letter.

= Can the page also be the homepage? =

Yes. Choose the same page under Homepage and New tab page.

= Does it work with Multi-Domain? =

Yes. Give the page a domain and it is that domain's start page.

= What happens to my data when I delete the plugin? =

Settings, stored icons, the photo pool and caches are deleted. The page and the images in your media library stay.

== External services ==

The start page itself loads no third-party scripts, styles or fonts. These are the only outside requests the plugin makes, and what each sends. Every request made by your server carries the user agent `Mozilla/5.0 (compatible; OwnPremises New Tab Page; +https://your-site/)`, so the receiving site can see which site asks.

= Startpage: search suggestions =

While someone types into the search box, the text typed so far is sent by **your server** (not the visitor's browser) to `https://www.startpage.com/osuggestions`. Startpage therefore receives the text and your server's IP address, but not the visitor's. Requests are limited to 60 a minute and cached for five minutes. [Startpage privacy policy](https://www.startpage.com/en/privacy-policy).

= The search engine you choose =

When a visitor submits a search, the browser is forwarded to the engine they picked (Startpage by default; Brave, Google AI mode, Perplexity and Yandex can be switched on; the addresses are editable). That is the visitor's own choice and the same as opening the engine's website.

= Unsplash: background photos (optional, off by default) =

Only if you set the background to "Unsplash" and enter your own access key. Your server asks `https://api.unsplash.com/photos/random` for photos (search terms and orientation from your settings, your access key, your server's IP address) and keeps a pool of 30 for three hours. The visitor's browser then loads the photos from `https://images.unsplash.com`, so Unsplash sees the visitor's IP address. [Unsplash terms](https://unsplash.com/terms), [API terms](https://unsplash.com/api-terms), [privacy policy](https://unsplash.com/privacy).

= The sites of your favourites =

When you save the favourites, and once a week, your server requests each favourite's page and its icon (`/favicon.ico` or the icon the page names) to store the icon on your site, and, when you leave a title empty, reads the title of the page. Only the addresses you typed in are requested, with no cookies and no data from visitors.

== Screenshots ==

1. The page with favourites, a greeting and the engine menu.
2. The tab under Settings → OwnPremises.

== Changelog ==

= 1.1.0 =
* Renamed throughout: options, tables, post meta, scheduled tasks and other stored names change from "baukasten" to "ownpremises". The core moves existing data once on update.
* CSS classes start with op-; choices stored in the browser and the icon folder in uploads are carried over.
* The bundled German translation loads from the package.

= 1.0.0 =
* First release.
* Turn one page into a browser start page: search with a choice of engines and suggestions, a greeting and holidays, backgrounds from the media library or Unsplash.
* Favourites in groups with an icon each, separator lines, and a manager modelled on a browser's favourites manager.
* Installable as an app (manifest and service worker) for a public page; a password protected page is never cached.

== Upgrade Notice ==

= 1.1.0 =
Stored names change; the core moves them. Update the core first.

= 1.0.0 =
First release.

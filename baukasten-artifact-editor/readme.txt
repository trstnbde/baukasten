=== Baukasten Addon: Artifact Editor ===
Contributors: trstnbde
Tags: html, markdown, publishing, editor, ai
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: ownpremises
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publishes AI artifacts as HTML or Markdown, each on its own random address, from a file tree editor on a password-protected page.

== Description ==

An AI hands you an HTML page or a Markdown text, and you want a link to it. Paste it into the editor, save, and copy the address.

* **An editor with a file tree**, in the front end, on any page you put the shortcode on: folders at any depth, drag and drop, import of several `.html` and `.md` files at once, download, rename, move, and a trash in the editor itself.
* **Its own address for every artifact**, six random English words such as `/artifacts/endurable-handsfree-isolating-serve-disdain-briar/`, drawn when a file is first saved and never changed afterwards. Moving or renaming a file keeps it.
* **HTML as it is.** No theme, no template, not a byte added: the document is the artifact. Scripts run, and may load libraries from CDNs, in a sandbox that keeps them away from the site's cookies and logins.
* **Markdown as a reading page**, rendered on the server and set in Noto Serif, with tables, task lists, strikethrough and highlighted code, light or dark as the system is.
* **CodeMirror** from WordPress, with a preview of the unsaved state, next to the code on wide screens.
* **A password is the key.** The editor page is protected with WordPress's own page password; whoever knows it can create, change and delete. The rate limit of the core counts every attempt.
* **Nothing is lost by accident:** the trash keeps deleted files and folders for 30 days, with the same address when they come back, and every save keeps the previous version as a revision.

= Privacy =

Artifacts are not indexed, and are in no sitemap, feed or search; they send no referrer. The editor and the Markdown pages load nothing from other hosts — fonts, CodeMirror and highlight.js come from this site. An HTML artifact loads whatever its author wrote into it.

== Installation ==

1. Install and activate OwnPremises - Privacy and Business Tools, then this plugin.
2. Create a page with the shortcode `[baukasten_artifact_editor]`.
3. Set the page's visibility to **Password protected**, choose a password, and publish it.
4. Open the page, enter the password, and create the first file.

== Frequently Asked Questions ==

= Is an artifact private? =

It is unlisted: whoever has the address can open it, nobody else finds it. Six words from a list of 7,772 are about 77 bits — not something to guess.

= What can a published HTML artifact do? =

Anything a web page can do in its own sandbox: run scripts, load from CDNs, submit forms, open windows. It cannot read this site's cookies, act in its admin, or use `localStorage`. If the web server replaces the security header the plugin sends, the plugin notices and serves HTML inside a sandboxed frame instead; **Settings → OwnPremises → Artifact Editor** shows which.

= Why is the editor closed on my page? =

An editor page without a password would let anyone publish under your domain. Until the page has one, only people who can edit it in WordPress get in.

= How big can an artifact be? =

2 MB by default, adjustable in the tab up to 10 MB.

== External services ==

The plugin calls no third-party service. It makes one request to your own site (a loopback request to check that the sandbox header reaches the browser). What the author of an HTML artifact writes into it, including links or scripts that load other hosts, is the author's responsibility; artifacts run in a sandboxed frame.

== Credits ==

* Word list: EFF large wordlist by the Electronic Frontier Foundation, CC BY 3.0 US, https://www.eff.org/dice
* Parsedown 1.7.4 by Emanuil Rusev, MIT licence
* highlight.js 11.9.0, BSD 3-Clause licence
* Noto Serif, SIL Open Font License 1.1

== Changelog ==

= 1.0.1 =
* Requires OwnPremises - Privacy and Business Tools, the new name of Baukasten - Privacy Toolkit.

= 1.0.0 =
* First release.
* Publish HTML and Markdown artifacts, each on its own random six-word address.
* File tree editor on a page protected by a password, with syntax highlighting.
* HTML artifacts run in a sandboxed frame.

== Upgrade Notice ==

= 1.0.1 =
Install together with OwnPremises, the renamed Baukasten - Privacy Toolkit.

= 1.0.0 =
First release.

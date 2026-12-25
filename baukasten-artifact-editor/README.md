# Baukasten Addon: Artifact Editor

**English** · [Deutsch](README.de.md)

> **Marked for a repository of its own.** This addon will leave the OwnPremises repository together with Wishlist. Until then it keeps its `baukasten-*` slug and needs the core `ownpremises`.

Publishes AI artifacts – HTML documents and Markdown texts – each on an address of its own made of six random words, from an editor with a file tree that runs on a password-protected page.

Slug, directory and text domain: `baukasten-artifact-editor`. Namespace `Baukasten\ArtifactEditor`. Tab position 100.

## How it fits together

| Piece | Where |
|---|---|
| Two post types: `baukasten_artifact` (title = file name, content = raw source, parent = folder) and `baukasten_art_folder` (hierarchical) | `includes/class-post-types.php` |
| The six-word slug, drawn once on the first save | `includes/class-slug.php`, words in `data/wordlist.php` (built by `bin/make-wordlist.php`) |
| Every write: create, update, move, trash, restore, uniqueness, size limit | `includes/class-store.php` |
| Who may write: an unlocked editor page plus its nonce | `includes/class-access.php` |
| REST routes under `baukasten-artifact-editor/v1` | `includes/class-rest-controller.php` |
| Serving `/artifacts/<slug>/`: HTML as stored, or in a sandboxed frame; Markdown as a reading page | `includes/class-renderer.php`, `templates/html.php`, `frame.php`, `markdown.php` |
| Markdown rendering: Parsedown, task lists, `wp_kses()` | `includes/class-markdown.php`, `lib/parsedown/` |
| The shortcode and the full-screen editor | `includes/class-editor-page.php`, `templates/editor.php`, `assets/src/editor.js` |
| Admin columns and the details box | `includes/class-admin-screens.php` |
| The OwnPremises tab | `includes/class-settings-tab.php`, `admin/views/settings-tab.php` |

### Access

An editor page is a published, viewable post with `[baukasten_artifact_editor]` in it. Its WordPress page password is the key: `Access::refusal()` answers `locked` while `post_password_required()` is true, `no_password` for a page without one (closed to everyone who cannot edit it), and `''` when the visitor may write. Users who can edit the page get past its password through `post_password_required`, on that page only.

Every REST request carries `X-Baukasten-Editor-Page` (the page ID) and `X-Baukasten-Editor-Nonce` (`baukasten_artifact_editor_<id>`), printed only into the unlocked editor, plus `X-WP-Nonce`, so that a signed-in owner stays signed in. The password cookie alone is not enough: a form on another site could post it along.

### Storage

Content is stored byte for byte. `Store::unfiltered()` takes the callbacks of `content_save_pre`, `title_save_pre` and `content_filtered_save_pre` off for the length of one write and puts them back afterwards; kses (for visitors without `unfiltered_html`), `convert_invalid_entities` and `balanceTags` would otherwise rewrite the document. Trashing and restoring go through it too, because both call `wp_update_post()`.

A folder in the trash takes its published contents along, each marked with `_baukasten_ae_trashed_with` = the folder's ID; restoring the folder brings exactly those back. A restored item whose folder is gone lands at the top level, under "name (2).md" if its name is taken. `wp_untrash_post_status` restores the previous status instead of core's draft. Revisions are capped at 25 (`baukasten/artifact_editor/revisions`).

### Serving

`Renderer` takes over a singular artifact on `template_redirect` priority 1 and swaps the template on `template_include`.

- **HTML**: as stored, with `Content-Security-Policy: sandbox allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads` — no `allow-same-origin`, so the document runs in an opaque origin. CDNs stay allowed.
- **Fallback**: where the web server replaces the policy PHP sends, HTML goes into a borderless `<iframe sandbox srcdoc>` that fills the window (`templates/frame.php`). `Renderer::delivery()` decides by a loopback request to `/?baukasten_ae_probe=1`, cached for a day (an hour after a failure); the tab can ask again. `baukasten/artifact_editor/delivery` overrides it.
- **Markdown**: rendered, cleaned, and printed into `templates/markdown.php` with a policy that runs only the plugin's own script (header and `<meta>`). Not sandboxed: font requests from an opaque origin are cross-origin and need CORS headers.
- Always `X-Robots-Tag: noindex, nofollow, noarchive`, `Referrer-Policy: no-referrer`, `Cache-Control: no-cache, private`. Asked for by ID (`?post_type=baukasten_artifact&p=…`), as an embed or a feed, an artifact is a 404 — `redirect_canonical()` would otherwise answer an enumeration of IDs with the addresses.

### The editor

`templates/editor.php` is a document of its own: no `wp_head()`, CodeMirror 5 straight from `wp-includes/js/codemirror/` (`window.wp.CodeMirror`, modes `htmlmixed` and `gfm`), highlight.js from `assets/js/lib/highlight/`, and the configuration as JSON. The editor page has **no Content Security Policy on purpose**: a preview is an `<iframe srcdoc>`, and a `srcdoc` document inherits the policy of its parent.

- HTML preview: `sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads"`.
- Markdown preview: rendered by `POST /preview`, highlighted in the editor, shown with `sandbox="allow-same-origin allow-popups …"` — same origin, so the fonts load, and no scripts, so nothing in it runs.
- No `alert`, `confirm` or `prompt`: every question is a `<dialog>`.

Sources are in `assets/src/`; after a change:

```bash
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/editor.js   --minify --target=es2019 --legal-comments=none --outfile=baukasten-artifact-editor/assets/js/editor.js
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/markdown.js --minify --target=es2019 --legal-comments=none --outfile=baukasten-artifact-editor/assets/js/markdown.js
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/editor.css   --minify --outfile=baukasten-artifact-editor/assets/css/editor.css
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/markdown.css --minify --outfile=baukasten-artifact-editor/assets/css/markdown.css
```

## Hooks

| Hook | Kind | |
|---|---|---|
| `baukasten/artifact_editor/base` | filter | First path segment, `artifacts` (option on Settings, Permalinks) |
| `baukasten/artifact_editor/delivery` | filter | `header` or `frame` |
| `baukasten/artifact_editor/revisions` | filter | Revisions kept per artifact, 25 |

## Options

`baukasten_artifact_editor_max_size` (KB, 16–10240, default 2048), `baukasten_artifact_editor_rewrite_stamp`, transient `baukasten_artifact_editor_delivery`.

## Bundled third-party code

| | Licence | Where |
|---|---|---|
| Parsedown 1.7.4, namespaced, two parameters made explicitly nullable for PHP 8.4 | MIT | `lib/parsedown/` |
| highlight.js 11.9.0 (common build) and the GitHub light/dark styles | BSD-3-Clause | `assets/js/lib/highlight/` |
| Noto Serif, variable, latin and latin-ext | SIL OFL 1.1 | `assets/fonts/` |
| EFF large wordlist, without the four words with a hyphen | CC BY 3.0 US | `data/wordlist.php` |

## Known gaps

- One password for everyone: there is no per-person access, and whoever has it can trash everything (the trash keeps it 30 days, the admin can restore revisions).
- Two people saving the same file are told about it (409), but there is no merging.
- An HTML artifact cannot use `localStorage` or cookies (sandbox). Most AI artifacts catch that.
- Markdown has no footnotes, definition lists or math.

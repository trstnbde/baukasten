# Baukasten Addon: Artifact Editor

**Deutsch** · [English](README.en.md)

> **Zur Abspaltung in ein eigenes Repository vorgemerkt.** Dieses Addon verlässt das Repository OwnPremises zusammen mit Wishlist. Bis dahin behält es seinen Slug `baukasten-*` und braucht den Kern `ownpremises`.

Veröffentlicht KI-Artefakte – HTML-Dokumente und Markdown-Texte –, jedes unter einer eigenen Adresse aus sechs zufälligen Wörtern, aus einem Editor mit Dateibaum, der auf einer passwortgeschützten Seite läuft.

Slug, Verzeichnis und Text Domain: `baukasten-artifact-editor`. Namensraum `Baukasten\ArtifactEditor`. Tab-Position 100.

## Wie alles zusammenpasst

| Baustein | Wo |
|---|---|
| Zwei Beitragstypen: `baukasten_artifact` (Titel = Dateiname, Inhalt = Rohquelltext, Eltern = Ordner) und `baukasten_art_folder` (hierarchisch) | `includes/class-post-types.php` |
| Der Sechs-Wörter-Slug, einmal beim ersten Speichern gezogen | `includes/class-slug.php`, Wörter in `data/wordlist.php` (erzeugt von `bin/make-wordlist.php`) |
| Jeder Schreibvorgang: anlegen, ändern, verschieben, in den Papierkorb, wiederherstellen, Eindeutigkeit, Größenlimit | `includes/class-store.php` |
| Wer schreiben darf: eine entsperrte Editor-Seite samt ihrem Nonce | `includes/class-access.php` |
| REST-Routen unter `baukasten-artifact-editor/v1` | `includes/class-rest-controller.php` |
| Auslieferung von `/artifacts/<slug>/`: HTML wie gespeichert oder in einem Sandbox-Frame; Markdown als Leseseite | `includes/class-renderer.php`, `templates/html.php`, `frame.php`, `markdown.php` |
| Markdown-Darstellung: Parsedown, Aufgabenlisten, `wp_kses()` | `includes/class-markdown.php`, `lib/parsedown/` |
| Der Shortcode und der Vollbild-Editor | `includes/class-editor-page.php`, `templates/editor.php`, `assets/src/editor.js` |
| Admin-Spalten und die Detail-Box | `includes/class-admin-screens.php` |
| Der OwnPremises-Tab | `includes/class-settings-tab.php`, `admin/views/settings-tab.php` |

### Zugriff

Eine Editor-Seite ist ein veröffentlichter, aufrufbarer Beitrag mit `[baukasten_artifact_editor]` darin. Ihr WordPress-Seitenpasswort ist der Schlüssel: `Access::refusal()` antwortet `locked`, solange `post_password_required()` wahr ist, `no_password` bei einer Seite ohne Passwort (geschlossen für alle, die sie nicht bearbeiten dürfen) und `''`, wenn der Besucher schreiben darf. Benutzer, die die Seite bearbeiten dürfen, kommen über `post_password_required` an ihrem Passwort vorbei, nur auf dieser Seite.

Jede REST-Anfrage trägt `X-Baukasten-Editor-Page` (die Seiten-ID) und `X-Baukasten-Editor-Nonce` (`baukasten_artifact_editor_<id>`), nur in den entsperrten Editor gedruckt, dazu `X-WP-Nonce`, damit ein angemeldeter Eigentümer angemeldet bleibt. Das Passwort-Cookie allein genügt nicht: Ein Formular auf einer anderen Website könnte es mitschicken.

### Speicherung

Der Inhalt wird Byte für Byte gespeichert. `Store::unfiltered()` nimmt die Callbacks von `content_save_pre`, `title_save_pre` und `content_filtered_save_pre` für die Dauer eines Schreibvorgangs heraus und setzt sie danach wieder ein; kses (für Besucher ohne `unfiltered_html`), `convert_invalid_entities` und `balanceTags` würden das Dokument sonst umschreiben. Auch Papierkorb und Wiederherstellung laufen darüber, weil beide `wp_update_post()` aufrufen.

Ein Ordner im Papierkorb nimmt seinen veröffentlichten Inhalt mit, jeweils markiert mit `_baukasten_ae_trashed_with` = ID des Ordners; die Wiederherstellung des Ordners bringt genau diese zurück. Ein wiederhergestellter Eintrag, dessen Ordner fehlt, landet auf der obersten Ebene, als „Name (2).md“, wenn der Name vergeben ist. `wp_untrash_post_status` stellt den früheren Status wieder her statt des Entwurfs des Kerns. Revisionen sind auf 25 begrenzt (`baukasten/artifact_editor/revisions`).

### Auslieferung

`Renderer` übernimmt ein einzelnes Artefakt an `template_redirect` mit Priorität 1 und tauscht das Template an `template_include` aus.

- **HTML**: wie gespeichert, mit `Content-Security-Policy: sandbox allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads` – ohne `allow-same-origin`, sodass das Dokument in einem opaken Ursprung läuft. CDNs bleiben erlaubt.
- **Rückfall**: Wo der Webserver die von PHP gesendete Richtlinie ersetzt, kommt das HTML in einen randlosen `<iframe sandbox srcdoc>`, der das Fenster füllt (`templates/frame.php`). `Renderer::delivery()` entscheidet anhand einer Loopback-Anfrage an `/?baukasten_ae_probe=1`, einen Tag zwischengespeichert (eine Stunde nach einem Fehlschlag); der Tab kann erneut fragen. `baukasten/artifact_editor/delivery` überschreibt es.
- **Markdown**: gerendert, bereinigt und in `templates/markdown.php` gedruckt, mit einer Richtlinie, die nur das eigene Skript des Plugins ausführt (Header und `<meta>`). Nicht in der Sandbox: Schriftanfragen aus einem opaken Ursprung gehen über Domaingrenzen und brauchen CORS-Header.
- Immer `X-Robots-Tag: noindex, nofollow, noarchive`, `Referrer-Policy: no-referrer`, `Cache-Control: no-cache, private`. Wird ein Artefakt über die ID abgefragt (`?post_type=baukasten_artifact&p=…`), als Embed oder als Feed, ist es ein 404 – `redirect_canonical()` würde auf das Durchprobieren von IDs sonst mit den Adressen antworten.

### Der Editor

`templates/editor.php` ist ein eigenes Dokument: kein `wp_head()`, CodeMirror 5 direkt aus `wp-includes/js/codemirror/` (`window.wp.CodeMirror`, Modi `htmlmixed` und `gfm`), highlight.js aus `assets/js/lib/highlight/` und die Konfiguration als JSON. Die Editor-Seite hat **absichtlich keine Content Security Policy**: Eine Vorschau ist ein `<iframe srcdoc>`, und ein `srcdoc`-Dokument erbt die Richtlinie seiner Eltern.

- HTML-Vorschau: `sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads"`.
- Markdown-Vorschau: gerendert von `POST /preview`, im Editor hervorgehoben, gezeigt mit `sandbox="allow-same-origin allow-popups …"` – gleicher Ursprung, damit die Schriften laden, und keine Skripte, sodass nichts darin läuft.
- Kein `alert`, `confirm` oder `prompt`: Jede Frage ist ein `<dialog>`.

Die Quellen liegen in `assets/src/`; nach einer Änderung:

```bash
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/editor.js   --minify --target=es2019 --legal-comments=none --outfile=baukasten-artifact-editor/assets/js/editor.js
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/markdown.js --minify --target=es2019 --legal-comments=none --outfile=baukasten-artifact-editor/assets/js/markdown.js
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/editor.css   --minify --outfile=baukasten-artifact-editor/assets/css/editor.css
npx esbuild@0.24.0 baukasten-artifact-editor/assets/src/markdown.css --minify --outfile=baukasten-artifact-editor/assets/css/markdown.css
```

## Hooks

| Hook | Art | |
|---|---|---|
| `baukasten/artifact_editor/base` | Filter | Erstes Pfadsegment, `artifacts` (Option unter Einstellungen, Permalinks) |
| `baukasten/artifact_editor/delivery` | Filter | `header` oder `frame` |
| `baukasten/artifact_editor/revisions` | Filter | Revisionen je Artefakt, 25 |

## Optionen

`baukasten_artifact_editor_max_size` (KB, 16–10240, Standard 2048), `baukasten_artifact_editor_rewrite_stamp`, Transient `baukasten_artifact_editor_delivery`.

## Mitgelieferter Code Dritter

| | Lizenz | Wo |
|---|---|---|
| Parsedown 1.7.4, mit Namensraum, zwei Parameter für PHP 8.4 ausdrücklich nullable gemacht | MIT | `lib/parsedown/` |
| highlight.js 11.9.0 (Common-Build) und die Stile GitHub hell/dunkel | BSD-3-Clause | `assets/js/lib/highlight/` |
| Noto Serif, variabel, Latin und Latin-Ext | SIL OFL 1.1 | `assets/fonts/` |
| Große EFF-Wortliste, ohne die vier Wörter mit Bindestrich | CC BY 3.0 US | `data/wordlist.php` |

## Bekannte Lücken

- Ein Passwort für alle: Es gibt keinen Zugriff je Person, und wer es hat, kann alles in den Papierkorb legen (der Papierkorb hält es 30 Tage, der Admin kann Revisionen wiederherstellen).
- Wer dieselbe Datei zu zweit speichert, wird darauf hingewiesen (409), aber es wird nicht zusammengeführt.
- Ein HTML-Artefakt kann weder `localStorage` noch Cookies verwenden (Sandbox). Die meisten KI-Artefakte fangen das ab.
- Markdown kennt keine Fußnoten, Definitionslisten oder Formeln.

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

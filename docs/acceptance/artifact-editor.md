# Abnahme: OwnPremises Addon: Artifact Editor

Geprüft am 28. November 2026 auf https://bundeshub.de/ (WordPress 7.1.5, PHP 8.4, Theme `ownpremises-tt5-fork` 1.5). Artifact Editor 1.0.0, Core 1.0.3. Auftrag: [`docs/briefings/07-briefing-artifact-editor.md`](../briefings/07-briefing-artifact-editor.md).

Backups vor jedem Deploy unter `~/ownpremises-backups/2026-11-28/`: `db.sql`, `plugins.tgz`, `htaccess.bak` (erstes Deploy) sowie `db-1432.sql` und `plugins-1432.tgz` (zweites Deploy nach den Korrekturen aus der Abnahme).

CI (`integration.yml`) auf `work/artifact-editor` grün: 143 Tests, davon 21 in `ArtifactEditorTest`. Der erste Lauf fand zwei echte Fehler (Tabulator im Dateinamen, Inhalt von `<script>` blieb in Markdown als Text stehen), beide behoben. PHPCS ohne Befund.

## Vorgehen

- **Eingeloggt** in Torstens Chrome (Claude in Chrome), in eigenen Tabs, die danach geschlossen wurden. Ein angemeldeter Benutzer, der die Seite bearbeiten darf, kommt ohne Seitenpasswort in den Editor.
- **Abgemeldet** mit `curl`: Passwortformular, falsches und richtiges Passwort über `/login/?action=postpass`, REST-Routen mit Passwort-Cookie und Nonce, Speichern als anonymer Besucher.
- **Mobil:** Das Chrome-Fenster war maximiert, `resize_window` griff nicht. Die Handyansicht wurde deshalb in einem 390 × 844 großen iframe der Editor-Seite geprüft; darin gelten dieselben Media Queries.

Live angelegt: die Seite **„Artefakte“** (`/artefakte/`, ID 354) mit dem Shortcode, einem Passwort aus vier Wörtern (Torsten im Chat mitgeteilt, nicht im Repo) und Content Visibility **öffentlich**.

## Server: der Sandbox-Header

Das `.htaccess` setzte `Header always set Content-Security-Policy "frame-ancestors 'self'"` und ebenso `Referrer-Policy`. Das **ersetzte** jeden Header, den PHP sendet. Die Sandbox wäre so nie angekommen, und auch die CSP von New Tab Page kam bisher nur über ihren `<meta>`-Tag an. Ein Test in einem Wegwerf-Ordner (danach gelöscht) zeigte, dass `expr=-z resp('…')` die Header sieht, die PHP gesetzt hat. Mit Torstens Freigabe tragen beide Zeilen jetzt diese Bedingung:

| Seite | Vorher | Nachher |
|---|---|---|
| Startseite, Visitenkarte, statische Datei | `frame-ancestors 'self'`, `strict-origin-when-cross-origin` | unverändert |
| `/start/` (New Tab Page) | `frame-ancestors 'self'` | die eigene CSP der Seite (`default-src 'self'; … frame-ancestors 'none'`), `no-referrer`; Seite im Browser geprüft: Hintergrund, Favoriten, Suche, keine CSP-Verstöße |
| `/a/<slug>/` (HTML) | – | `sandbox allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads`, `no-referrer` |

Die Loopback-Probe des Plugins (`/?ownpremises_ae_probe=1`) ergibt auf dem Server `header`. HTML wird also als reiner Code ausgeliefert; der iframe-Fallback greift nur auf einem Host, der den Header verliert (in CI getestet).

## Ergebnisse

| Kriterium | Ergebnis |
|---|---|
| Passwortformular | ✅ `/artefakte/` abgemeldet: Formular im Theme, kein Editor-Code im HTML, `X-Robots-Tag: noindex, nofollow`, `no-store` |
| Falsches Passwort | ✅ zurück zum Formular, kein Editor |
| Richtiges Passwort | ✅ Vollbild-Editor ohne Theme, ohne Block-CSS, ohne Admin-Leiste |
| REST ohne Passwort | ✅ `403` „Der Editor ist gesperrt …“, auch mit Seiten-Header |
| REST mit Passwort, falsche Nonce | ✅ `403` |
| REST mit Passwort und Nonce | ✅ Baum, Anlegen, Löschen |
| HTML als anonymer Besucher gespeichert | ✅ byte-genau gleich, über die API und ausgeliefert: `onload`, `<script>`, `&#128;`, unbalancierte Tags |
| Ordner anlegen | ✅ Dialog (kein `prompt()`), Ordner erscheint und ist ausgewählt |
| Neue Datei | ✅ Name ohne Endung plus Typ „Markdown“ ergibt `notiz.md`; im Baum kursiv mit „neu“; Status „Nicht gespeichert · Die Adresse entsteht beim Speichern.“ |
| Speichern mit Strg+S | ✅ Adresse `/a/tribute-barcode-deprecate-discard-jumble-elephant/`, Status „Gespeichert“ |
| Adresse bleibt | ✅ nach weiterem Speichern, Verschieben in einen anderen Ordner und Papierkorb mit Wiederherstellen |
| Vorschau | ✅ Umschalter Code / Vorschau / Beides; Markdown in Noto Serif, HTML im Sandbox-iframe (dort `origin = null`) |
| Import | ✅ zwei Dateien (`.html` und `.md`) auf einmal, danach geöffnet |
| Verschieben | ✅ per Dialog „… verschieben nach“, Ordnerauswahl, Toast |
| Link kopieren | ✅ Toast „Link kopiert.“ |
| Herunterladen | ✅ Blob mit `download="markdown-test.md"` (Klick abgefangen, damit keine Datei in Torstens Download-Ordner landet) |
| Papierkorb | ✅ Ordner samt Inhalt hinein, Rückfrage im Dialog; Adresse liefert `404`; Liste im Papierkorb mit „1 darin“; „Wiederherstellen“ bringt alles zurück, Adresse wieder `200` |
| Revisionen | ✅ jede Inhaltsänderung legt eine Revision an (IDs 360, 362 für `markdown-test.md`) |
| HTML-Artefakt, eingeloggt geöffnet | ✅ Selbsttest: Skripte laufen, CDN-Bibliothek (cdnjs) lädt, Ursprung `null`, `document.cookie` wirft `SecurityError`, kein `localStorage`, angemeldete REST-Anfrage scheitert. Screenshot `artifact-editor/sandbox-test.jpg` |
| Markdown-Seite | ✅ Noto Serif (normal und kursiv geladen), Tabelle mit Ausrichtung, Aufgabenliste, Durchstreichen, `<details>`, Code mit highlight.js; `<script>` samt Inhalt entfernt, `onerror` entfernt, `javascript:`-Link entschärft. Screenshot `artifact-editor/markdown-page.jpg` |
| Fremd-Requests | ✅ Editor und Markdown-Seite fragen nur `bundeshub.de` an (CodeMirror aus `wp-includes`, Assets aus dem Plugin) |
| Konsole | ✅ keine Fehler im Editor und auf der Markdown-Seite |
| Aufruf per ID | ✅ `?post_type=ownpremises_artifact&p=356` gibt `404`, keine Weiterleitung auf die Adresse |
| Mobil 390 × 844 | ✅ Baum als ausklappbare Leiste, „Beides“ ausgeblendet, Knöpfe nur mit Icon, Code mit Zeilenumbruch, Bearbeiten und Speichern. Screenshots `artifact-editor/editor-mobile-files.png`, `editor-mobile-code.png` |
| OwnPremises-Tab | ✅ Seite „Artefakte“, Passwort „Gesetzt“, Zustand „Bereit“, Auslieferung „Unverändert, mit einer Sandbox-Richtlinie im Antwort-Header“, Größengrenze 2048 KB |
| Übersicht und Admin-Liste | ✅ Übersicht führt „OwnPremises Addon: Artifact Editor“; Liste „Artefakte“ mit Spalten Ordner, Typ, Größe, Adresse |

## In der Abnahme gefunden und behoben

| Fund | Behebung |
|---|---|
| Titel im Editor „Geschützt: Arte­fak­te“ | `get_the_title()` setzt bei Seiten mit Passwort das Präfix davor, und wp-Typography fügt weiche Trennstriche ein. Der Editor nimmt jetzt `post_title` roh. |
| Handy-Knöpfe (≡, ×) auch auf dem Desktop sichtbar | `.wpae-button` überschrieb ihr `display: none`; der Selektor ist jetzt spezifischer. |
| Fokusrahmen um den ganzen CodeMirror-Inhalt | Kein Rahmen mehr auf dem editierbaren Element von CodeMirror; den Fokus zeigt der Cursor. |
| Noto Serif doppelt geladen | Preload und `@font-face` nutzten verschiedene URLs (mit und ohne `?ver`); der Preload nutzt jetzt dieselbe. |
| „in 1 Ordnern“ im Tab | umformuliert: „Veröffentlicht: 4. Ordner: 1. Im Papierkorb: 0.“ |

Screenshot nach den Korrekturen: `artifact-editor/editor-desktop.jpg`.

## Aufgeräumt

Die Testdateien (`notiz.md`, `markdown-test.md`, `sandbox-test.html`, `anonym-test.html`) und der Ordner „Abnahme-Test“ liegen im Papierkorb (IDs 355–358, 361). Ihre Adressen liefern `404`. Endgültig löschen sie WordPress nach 30 Tagen oder Torsten im Admin. Die Seite „Artefakte“ bleibt.

## Offen

- Test auf Torstens eigenem Handy (hier nur als 390-px-iframe).
- Abgemeldet im Browser: Claude in Chrome hatte nur das eingeloggte Profil verbunden; der abgemeldete Weg lief per `curl`.
- Konflikt zweier gleichzeitiger Bearbeiter (409 mit Rückfrage „Ersetzen“) ist in CI getestet, nicht im Browser.
- Merge, Tags (`ownpremises-1.0.3`, `ownpremises-artifact-editor-1.0.0`) und Releases warten auf Torstens Freigabe.

# Briefing 07: OwnPremises Addon „Artifact Editor“

Auftrag vom 28. November 2026, in fünf Fragerunden geklärt. Abnahme: [`docs/acceptance/artifact-editor.md`](../acceptance/artifact-editor.md).

## Auftrag

Artefakte einer KI in HTML oder Markdown veröffentlichen. HTML wird als reiner Code ausgegeben, ohne Beitrags- oder Seiten-Template; Markdown formatiert in Noto Serif. Die Eingabe erfolgt über einen Editor im Frontend mit einem Verzeichnisbaum der Artefakte. Jedes Artefakt erhält beim Speichern eine eigene, eindeutige, zufällige URL mit eigener Permalink-Struktur (zum Beispiel `/a/endurable-handsfree-isolating-serve-disdain-briar`). Der Editor wird per Shortcode auf einer WordPress-Seite eingebunden und deckt CRUD ab. Das Addon soll erstellt, auf bundeshub.de veröffentlicht und dort in Chrome getestet werden.

Der Plugin-Name bleibt nach Repo-Konvention englisch: „OwnPremises Addon: Artifact Editor“.

## Entscheidungen

| Thema | Entscheidung |
|---|---|
| Editor-Zugang | Jeder, der das Passwort der Editor-Seite kennt. Die Seite ist mit dem WordPress-Seitenpasswort geschützt. |
| Sichtbarkeit eines Artefakts | Jeder mit Link; noindex, nicht in Sitemap, Suche oder Feeds |
| Baum | Echte Ordner, beliebig tief verschachtelt; Ordner bestimmen nur die Ordnung, nicht die URL |
| URL | 6 englische Wörter aus der EFF-Large-Wordlist |
| HTML-Schutz | CSP-Sandbox (`sandbox allow-scripts …`, ohne `allow-same-origin`) |
| Fremd-Requests in Artefakten | Erlaubt |
| Artefakt | Eine Datei; der Typ folgt aus der Endung `.html` oder `.md` |
| Passwort | WordPress-Seitenpasswort; der Ratenbegrenzer des Cores zählt `postpass` |
| Code-Editor | CodeMirror aus WordPress |
| Vorschau | Umschalter Code/Vorschau, auf breiten Bildschirmen zusätzlich nebeneinander |
| Speichern | Button und Strg+S, Warnung bei ungespeicherten Änderungen |
| Löschen | Papierkorb im Editor mit Wiederherstellen, dazu Revisionen |
| MD-Layout | Schlichte Leseseite, ohne Kopf- und Fußzeile |
| MD-Umfang | GFM (Tabellen, Aufgaben, Durchstreichen) und Syntaxhervorhebung; kein KaTeX, kein Mermaid |
| HTML in MD | Ja, mit `wp_kses` bereinigt |
| Titel | HTML: das eigene `<title>`; MD: die erste `#`-Überschrift, sonst der Dateiname |
| Editor-Layout | Vollbild-App ohne Theme; das Passwortformular davor im Theme |
| Extras | Link kopieren/öffnen, Dateien importieren, Herunterladen |
| Live-Seite | „Artefakte“ unter `/artefakte/`, per WP-CLI angelegt, mit generiertem Passwort |
| Größengrenze | 2 MB, im Tab einstellbar |

## Nachträgliche Entscheidung: der Sandbox-Header

Das `.htaccess` von bundeshub.de setzte `Header always set Content-Security-Policy "frame-ancestors 'self'"`. Damit verschwand jede CSP, die PHP sendet, und die Sandbox wäre nie angekommen. Ein Test in einem Wegwerf-Ordner zeigte, dass Apache die Regel bedingt ausführen kann. Entscheidung (28. November 2026):

1. Die CSP- und die Referrer-Policy-Zeile im `.htaccess` erhalten `"expr=-z resp('…')"`, mit Sicherung vorher.
2. Das Plugin prüft per Loopback, ob die Sandbox ankommt, und liefert HTML sonst in einem vollflächigen Sandbox-iframe (`srcdoc`) aus. HTML wird nie ohne Sandbox ausgeliefert.

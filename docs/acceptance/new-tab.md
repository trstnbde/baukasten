# Abnahme: OwnPremises Addon: New Tab Page 1.0.0 (Core 1.0.0)

Geprüft am 24. Oktober 2026 auf https://bundeshub.de/ (WordPress 7.1.3, PHP 8.4), eingeloggt in Chrome (Claude in Chrome, neuer Tab), ausgeloggt per `curl`. Backup vor dem Deploy: `~/ownpremises-backups/2026-10-24/` (`db.sql`, `plugins.tgz`). CI (`integration.yml`, 72 Tests) auf `work/new-tab` grün.

## Stand der Seite auf der Live-Site

- Seite „Neuer Tab“ (ID 180, `/start/`) über den Knopf im Tab angelegt und ausgewählt. Die Homepage (Seite 59) ist unverändert.
- Content Visibility hat die neue Seite zunächst **privat** angelegt (Standard der Site). Für die Prüfung ausgeloggt habe ich sie auf **öffentlich** gestellt; sie ist es noch.
- Test-Favoriten (12, darunter eine nicht erreichbare Adresse für das Monogramm) und drei erzeugte Testbilder in der Mediathek (IDs 181–183, Bildunterschrift „Testbild n (erzeugt, kein Foto)“) sind gesetzt. Beides darf Torsten ersetzen.
- Auf dem Server fehlte `~/bin/wp`; angelegt aus `wp-cli.phar` (`~/bin/wp-cli.phar`).

## Ergebnisse

| Kriterium | Ergebnis |
|---|---|
| Lesen: Feld vorhanden, am Ende der Tabelle | ✅ „Neuer-Tab-Seite“, Hinweis mit Link auf den Tab |
| Lesen: Auswahl speichert | ✅ (Seite 180) |
| Lesen: Beitragsseite wird abgelehnt | ✅ Fehlermeldung, bisherige Auswahl bleibt (Option 180) |
| Seitenliste: Post-State | ✅ „Neuer Tab — Neuer-Tab-Seite“ |
| Editor-Hinweis | ✅ „Du bearbeitest die Neuer-Tab-Seite. Ihr Inhalt wird nicht angezeigt.“ |
| Ausgeloggt: Seite lädt, privat → Login | ✅ privat: 302 auf `/login/?redirect_to=…`, REST 401; öffentlich: 200 |
| Ausgeloggt, Modus `media`: nur eigene Domain | ✅ Hosts aller Requests: `bundeshub.de` |
| Footer-Links | ✅ Datenschutzerklärung, Haftungsausschluss, Impressum |
| Suche ohne JS, alle fünf Maschinen | ✅ 303 auf Startpage, Brave, Google KI-Modus, Perplexity, Yandex; unbekannte Maschine → Standard |
| Offener Redirect | ✅ `?q=evil.example.com` → 200, Zwischenseite mit Link, keine Weiterleitung |
| `@`-Kürzel, Vorschläge | ✅ `@b linu` schaltet auf Brave um, `/wp-json/ownpremises-new-tab/v1/suggest` antwortet 200 mit `Cache-Control: private, max-age=300` |
| Favoriten, Überlauf | ✅ bei erzwungener Leistenbreite 390 px: 3 sichtbar, 9 im »-Menü, Pfeiltasten und Escape (Fokus zurück auf ») |
| Favicons, Monogramm | ✅ 11 Symbole aus `uploads/ownpremises-new-tab/icons/`, die unerreichbare Adresse zeigt das Monogramm |
| Grüße, zehn Anker 2027 plus 2027-10-02/03 | ✅ alle zehn Feiertagsgrüße, 2.10. Rosch ha-Schana, 3.10. Deutsche Einheit, 27.9. Rosch ha-Schana, 4.10. wieder Zufall, 2.1.2028 Silvester („Jahr = 2028“) |
| Tab: Speichern, Fehlertexte | ✅ ungültige Vorlage, doppeltes Kürzel, zu kurzer Key, `javascript:`-Favorit: je eine Meldung, alles andere gespeichert |
| Tab: Medien-Dialog | ✅ Mehrfachauswahl, drei Bilder übernommen |
| Tab: Unsplash-Verbindungstest, Einwilligung | ⏳ offen: kein Access Key hinterlegt |
| Tab: Cache leeren | nicht ausgelöst (nichts zu leeren) |
| Konsole | Nur `InvalidStateError: … ViewTransition` aus dem Browser (auch auf wp-admin-Seiten); kein Fehler aus dem Addon |
| Dark Mode, `prefers-reduced-motion` | nicht im Browser geprüft (nicht emulierbar); per CSS vorgesehen |
| Mobilansicht 390 × 844 | `resize_window` änderte den Viewport nicht; Überlauf mit erzwungener Breite geprüft, Layout nicht auf einem Handy |

## Leistungsziele

| Messwert | Ziel | Gemessen |
|---|---|---|
| HTML, gzip | ≤ 5 KB | 4,7 KB (mit 12 Favoriten) |
| CSS + JS, gzip | ≤ 10 KB | 8,1 KB (2,8 + 5,3), `immutable`, versioniert nach Inhalt |
| Schriften beim ersten Aufruf | ≤ 75 KB | 72,8 KB (drei Latin-WOFF2) |
| Hintergrund bei 1920 × 889 | ≤ 350 KB | 52,8 KB (`testbild-2-2048x1152.jpg`; für 1366 × 800 nicht gemessen) |
| Requests beim ersten Aufruf | ≤ 7 | 7 ohne Favoriten (HTML, CSS, JS, 3 Schriften, Bild); jedes Favicon kommt hinzu (11 mit diesen Favoriten, 97 KB) |
| Fremd-Requests ohne Einwilligung | 0 | 0 |
| TTFB (Median aus 5) | ≤ 250 ms | **450 ms – verfehlt.** Die Login-Seite liegt gleich (410–490 ms), `wp-json/` bei 210 ms, statische Dateien bei 150–180 ms: die Zeit geht in das Laden von WordPress samt Theme und Plugins, nicht in die Seite selbst. |

## Beobachtungen

- Der Server überschreibt mit `Header always set` das `Content-Security-Policy` der Seite (nur `frame-ancestors 'self'` kommt an) und das `Referrer-Policy`. Die Richtlinie steht deshalb zusätzlich als `<meta http-equiv>` im Dokument (ohne `frame-ancestors`); `<meta name="referrer">` deckt die Referrer-Policy ab, nur die Weiterleitung der Suche trägt `strict-origin-when-cross-origin`.
- Der Seitentitel kam zuerst mit weichem Trennstrich („Neu­er Tab“) von wp-Typography; behoben, die Seite nimmt jetzt den Rohtitel.
- Die Zeit bis zur ersten Antwort ließe sich nur mit einem Cache oder einem früheren Abbruch des WordPress-Starts senken; beides ist nicht Teil dieses Addons.

## Offen

1. Unsplash: Access Key im Tab eintragen, dann „Speichern und Verbindung testen“, Einwilligung (keine Fremd-Requests vor dem Klick, danach Foto und Kategorie zusätzlich zu bestehenden), Quellenangabe.
2. Mobil, Dark Mode und reduzierte Bewegung auf einem echten Gerät ansehen.
3. Entscheidung, ob die Seite öffentlich oder privat bleibt und ob eine Domain per Multi-Domain zugewiesen wird.

## Nachtrag 24. Oktober 2026: Änderungen nach der Abnahme

Auf Wunsch von Torsten geändert und erneut deployt (Backup `~/ownpremises-backups/2026-10-24-2/`, CI grün):

- Schrift Noto Sans (400, 600; Latin 27 KB statt 73 KB), im Suchfeld normales Gewicht.
- Einstellung für die Grüße (an/aus, Feiertage an/aus, eigene Liste); 52 neue nerdige Business-Grüße.
- Seitenwahl nur noch im Tab, nicht mehr unter Einstellungen → Lesen.
- Vorschläge immer von Startpage (`osuggestions`), Einstellung entfernt.
- Rechtslinks nicht mehr im Tab erwähnt; Footer unverändert die Standardlinks der Site.
- Seiten-Icon: Site-Icon bzw. `/favicon.ico` (WordPress-Standard).
- Unsplash ohne Einwilligung, dafür Datenschutzhinweis im Tab.

Geprüft: Unsplash-Verbindungstest („Mit Unsplash verbunden. 8 von 50 Anfragen in dieser Stunde übrig.“), Foto, Fotograf und Unsplash-Link mit `utm_source=bundeshub-de` auf der Seite, Vorschläge von Startpage, kein Einwilligungsknopf mehr, Tab mit Seitenwahl und Grußeinstellungen. Der Unsplash-Test ist damit erledigt; die Demo-Anwendung erlaubt 50 Anfragen pro Stunde.

## Nachtrag 24. Oktober 2026: Schlusslauf und Release

- Core wieder auf 1.0.0 (Katalogeintrag für das Addon bleibt, im Changelog von 1.0.0), Addons 1.0.0, Theme 1.5. Das Release `ownpremises-1.0.0` wurde neu angelegt, `ownpremises-new-tab-1.0.0` ist neu; die übrigen Releases haben unveränderten Inhalt und bleiben.
- Test-Favoriten und Testbilder (IDs 181–183) sind von der Live-Site gelöscht; Sicherung vorher: `~/ownpremises-backups/2026-10-24-3/db.sql`.
- Mit Claude in Chrome nach dem Aufräumen geprüft: Seite lädt ohne Konsolenfehler, Unsplash-Foto mit Fotograf, 30 Fotos im Pool, Schrift Noto Sans 87,5 % mit Gewicht 400 im Suchfeld, Footer-Links, Site-Icon `/favicon.ico`, Vorschläge von Startpage (8 für „linu“, Pfeiltaste übernimmt den Vorschlag), Suchmaschinenmenü mit fünf Einträgen, `@b `/`@s ` schalten die Maschine um, Einstellungen → Lesen ohne das Feld, Tab ohne Rechtslinks und ohne Anbieterwahl, mit Datenschutzhinweis und zehn Feiertagsfeldern.
- Behoben auf dem Weg: Vorschläge funktionierten nach dem Entfernen der Anbieterwahl nicht mehr (das Skript prüfte noch ein entferntes Flag).

## Nachtrag 20. Dezember 2026: Gruppen, PWA, Umzug auf den VPS

Die Site läuft seit Dezember auf einem eigenen VPS (Container `wordpress`); ausgerollt wurde dorthin, nach Schnappschuss von Datenbank und Plugins (`/var/backups/ownpremises-deploy/`).

| Kriterium | Ergebnis |
|---|---|
| CI auf `work/new-tab` grün (155 Tests, davon 10 neu für Gruppen und PWA); drei Fehler, die schon auf `main` bestanden, behoben | bestanden, 20.12.2026 |
| PHPCS ohne Befunde | bestanden |
| Plugin installiert und aktiv auf dem VPS, Seite antwortet 200 mit `worker-src 'self'` und `manifest-src 'self'` in der CSP; Caddy überschreibt die Policy nicht | bestanden (curl, abgemeldet) |
| Seite mit Passwort: keine PWA (Manifest und Worker antworten 404, kein `X-OwnPremises-New-Tab-Cacheable`, kein Nonce) | bestanden (curl) |
| Manifest und Worker bei freigeschalteter PWA (per Filter in `wp eval`): Manifest mit Scope `/start/`, Site-Icon 192/512, Worker mit gefüllten Namen und drei Dateien im Cache | bestanden |

### Browser-Test auf der Live-Site (20.12.2026, Chrome, eingeloggtes Profil)

Vorbereitet: Schnappschuss der Datenbank, Passwort der Seite entfernt (Torstens Entscheidung, die PWA soll auf `/start/` laufen), sechs Test-Favoriten in zwei Gruppen („Arbeit“, „Freizeit“). Danach die 20 echten Favoriten aus der Sicherung zurückgespielt.

| Kriterium | Ergebnis |
|---|---|
| Worker registriert, Scope `/start/`, Skript `/?ownpremises-new-tab=sw`, Manifest verlinkt | bestanden |
| Nach dem ersten Aufruf liegen Stylesheet, Skript und Schrift im Cache | bestanden |
| Zweiter Aufruf legt die Seite in den Cache (Header `X-OwnPremises-New-Tab-Cacheable: 1`) | bestanden |
| Dritter Aufruf kommt aus dem Cache: `responseStart` 5 ms (zweiter Aufruf aus dem Netz: 850 ms), DOMContentLoaded nach 37 ms | bestanden |
| Leiste: „Alpha, Arbeit ▾, Beta, Freizeit ▾“, Gruppe öffnet ihre Links in einem Menü | bestanden |
| Tastatur: Pfeil runter geht durch das Menü, Escape schließt und setzt den Fokus auf den Gruppenbutton, `aria-expanded` wechselt | bestanden |
| Überlauf: Was nicht passt, steht im »-Menü, die Gruppe mit Überschrift „Freizeit“ und ihren Links ([Screenshot](new-tab/gruppen-ueberlauf.jpg)) | bestanden |
| Passwort gesetzt: der Worker zeigt die Seite noch einmal aus dem Cache und verwirft sie danach, die Dateien bleiben | bestanden |
| Konsole ohne Meldungen | bestanden |

Nicht geprüft: das Fenster ließ sich nicht auf 390 px verkleinern (Chrome setzte 852 × 500); der Überlauf wurde stattdessen über eine schmale Leiste ausgelöst. Test auf Torstens Handy und im abgemeldeten Profil stehen aus (abgemeldet per `curl`: Seite 200 mit Header, Manifest und Worker 200).

## Nachtrag 20. Dezember 2026: Gruppen-Icons und neuer Editor

Torsten hat die Seite auf dem Smartphone geprüft: läuft. Neu: jede Gruppe hat ein Icon (Standard-Ordnersymbol, ersetzbar durch ein Bild aus der Mediathek), die Leiste ist eine Liste aus Links und Gruppen (`bar`), der Tab bearbeitet sie als Zeilen und Gruppenkarten, Links ohne Titel bekommen den Titel ihrer Seite.

Ausgerollt auf dem VPS nach Schnappschuss (`/var/backups/ownpremises-deploy/2026-12-20-1129/`); Einstellungen vorher zusätzlich gesichert (`settings-before-editor-test.json`).

| Kriterium | Ergebnis |
|---|---|
| CI auf `work/new-tab` grün (neue Tests: Migration, `clean_bar()` mit Grenzen, Gruppen-Icon auf der Seite, Titelabruf) | bestanden |
| Migration: die gespeicherten 20 Favoriten (mit Torstens zwei Gruppen „VPS“ und „Bw“) erscheinen unverändert als Leiste, vor dem ersten Speichern wird nichts geschrieben | bestanden (`wp eval`, gleiche Adressen in gleicher Reihenfolge) |
| Speichern im neuen Format verändert nichts (versehentliches Speichern ohne Änderung: 20 Links, gleiche Adressen, Gruppen-IDs und übrige Einstellungen identisch) | bestanden |
| Editor: Zähler „Links: 20 von 40. Gruppen: 2 von 10.“, Karten für Gruppen, Reservezeilen weg, Zeilen und Gruppen sortierbar ([Screenshot](new-tab/editor-karten.jpg)) | bestanden |
| Gruppe anlegen, Name, Enter legt die erste Zeile an und springt weiter; „nicht gespeichert“-Hinweis | bestanden |
| „Eigenes Bild“ öffnet die Mediathek, Auswahl zeigt die Vorschau und merkt sich die Attachment-ID | bestanden |
| Ziehen eines Links in eine Gruppe (Namen werden neu nummeriert), „Verschieben nach“ zurück in die Leiste | bestanden |
| Speichern: Titel für einen Link ohne Titel wird ergänzt („Example Domain“), Gruppenbild bleibt | bestanden |
| Seite: Ordnersymbol bei Gruppen ohne eigenes Bild, eigenes Bild beim Gruppenbutton und an der Überschrift im »-Menü ([Screenshot](new-tab/leiste-gruppen-icons.png)) | bestanden |
| Danach Einstellungen aus der Sicherung zurückgespielt, Icon der Testadresse entfernt, Testgruppe weg | erledigt |

Nicht geprüft: Editor auf dem Smartphone (390 px), das Ziehen per Touch; „Standard wiederherstellen“ und Gruppe einklappen nur über den Code, nicht in der Oberfläche.

Zwischenfall beim Test: Ein Fehlklick (Koordinaten des Skripts passten nicht zum Screenshot-Raster) hat „Speichern und Unsplash-Verbindung testen“ ausgelöst und danach Enter das Formular abgeschickt. Beides speicherte den unveränderten Stand, der Unsplash-Test verbrauchte eine von 50 Anfragen der Stunde.

## Nachtrag 20. Dezember 2026: Favoriten-Manager und Trennlinien

Die Favoriten-Einstellungen sind neu gebaut, nach dem Vorbild des Favoriten-Managers von Edge: Baum mit „Leiste“ und ihren Gruppen links, die Einträge der gewählten Ebene rechts, Werkzeugleiste, Auswahlkreise, Dialoge zum Bearbeiten. Neu: Trennlinien in der Leiste und in Gruppen; Favoriten haben kein eigenes Icon mehr (immer das Symbol der Seite oder der Anfangsbuchstabe; es gab keine gespeicherten eigenen Icons).

Ausgerollt auf dem VPS nach Schnappschuss (`/var/backups/ownpremises-deploy/`); die Einstellungen davor zusätzlich gesichert und danach vollständig zurückgespielt.

| Kriterium | Ergebnis |
|---|---|
| CI auf `work/new-tab` grün (neue Tests: Trennlinien in `clean_bar()` mit Rand- und Doppelregel, Grenze, Link ohne Icon, Trennlinien auf der Seite, Daten des Managers) | bestanden |
| Die gespeicherten Favoriten (19 Links, Gruppe „Bundeswehr“) erscheinen unverändert im Manager | bestanden |
| Baum und Liste, Zähler „Links 19 von 40 · Gruppen 1 von 10 · Trennlinien 0 von 20“, Konsole ohne Fehler | bestanden |
| „Favorit hinzufügen“: Dialog, Name leer, Adresse ohne Schema, Enter bestätigt; Zeile erscheint mit Buchstaben-Symbol und Hinweis „Titel wird ergänzt“ | bestanden |
| „Trennlinie hinzufügen“; Verschieben mit den Pfeiltasten am Griff | bestanden |
| Ziehen einer Zeile auf eine Gruppe im Baum verschiebt sie hinein | bestanden (nach Korrektur: der Griff ist ein Button, den jQuery UI standardmäßig vom Ziehen ausnimmt) |
| Mehrfachauswahl (Kreise), „Verschieben nach…“ für zwei Zeilen | bestanden |
| Gruppe bearbeiten, „Eigenes Bild“ aus der Mediathek, Vorschau im Dialog und im Baum | bestanden (nach Korrektur: die Mediathek lag hinter dem modalen Dialog; er tritt jetzt für die Dauer der Bildauswahl zur Seite) |
| „Nach Namen sortieren“: Gruppen zuerst, innerhalb der Blöcke zwischen Trennlinien, die Linie bleibt | bestanden |
| Speichern, Neuladen: derselbe Stand (inklusive Gruppenbild und Trennlinie) | bestanden |
| Seite: Trennlinie senkrecht zwischen „WhatsApp“ und „YOURLS“, Gruppenbutton mit eigenem Bild ([Screenshot](new-tab/leiste-trennlinie.png)) | bestanden |
| Überlauf: die Trennlinie steht im »-Menü als waagrechte Linie, die Linie am Rand der Leiste wird ausgeblendet ([Screenshot](new-tab/ueberlauf-trennlinie.png)) | bestanden |

Behoben auf dem Weg: Im Baum überlagerte ein globales WordPress-Stylesheet (`position: absolute`) die Symbole; die Regel steht jetzt mit `!important`.

Nicht geprüft: der Manager auf dem Smartphone (unter 783 px) und das Ziehen per Touch; Trennlinien im Gruppen-Popup auf der Seite (in den PHPUnit-Tests abgedeckt, die Live-Daten haben keine); Löschen einer Gruppe in der Oberfläche.

Bei den Tests habe ich Einstellungen auf der Live-Site gespeichert und anschließend aus der Sicherung zurückgespielt; die Seite lief die ganze Zeit.

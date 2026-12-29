# Abnahme: OwnPremises Addon: Wishlist

Geprüft am 15. November 2026 auf https://bundeshub.de/ (WordPress 7.1.3, PHP 8.4, Theme `ownpremises-tt5-fork` 1.5). Wishlist 1.0.0, Core 1.0.2. Backup vor dem Deploy: `~/ownpremises-backups/2026-11-15/` (`db.sql`, `plugins.tgz`). CI (`integration.yml`, 108 Tests, `WishlistTest` mit 15 Tests neu) auf `work/wishlist` grün; PHPCS ohne Befund.

## Vorgehen

Claude in Chrome war in dieser Sitzung nicht verbunden. Deshalb lief die Abnahme ohne Torstens Browserprofil:

- **Abgemeldet** mit `curl` und mit Playwright in einem headless Chrome mit frischem, temporärem Profil. Zwei getrennte Browserkontexte spielten zwei Gäste: Desktop 1280 × 900 und Mobil 390 × 844.
- **Backend** mit `wp eval-file` als Administrator: Die Meta-Boxen, Spalten und der Tab wurden gerendert und auf ihren Inhalt geprüft. Der Klickweg im Admin selbst (Speichern, Mediathek, Block-Editor) wurde nicht im Browser gesehen, siehe Offen.

Live angelegt:

- die Liste „Lenis 2. Geburtstag“ (ID 319; Leni, 2. Geburtstag, 11.12.2026);
- drei Testwünsche „[Test] …“ (IDs 320–322) mit Bildern aus der Mediathek;
- die Seite „Wunschliste Leni“ (`/wunschliste-leni/`, ID 323) mit dem Block.

Content Visibility legt neue Seiten privat an. Damit Gäste die Liste sehen, ist diese eine Seite auf **öffentlich** gestellt. Nach der Abnahme sind alle Testmeldungen zurückgenommen und die Testwünsche auf Entwurf gesetzt.

Screenshots (nicht im Repo, weil ein Testbild ein Porträt zeigt): `docs/acceptance/raw/wishlist/wl-desktop.png`, `wl-after-claim.png`, `wl-mobile.png`.

## Ergebnisse

| Kriterium | Ergebnis |
|---|---|
| Seite abgemeldet | ✅ HTTP 200. Kopf mit „Für Leni · 2. Geburtstag · 11. Dezember 2026“, Countdown „in 26 Tagen“, Einleitung; alles auf Deutsch |
| Assets | ✅ `wishlist.css` und `wishlist.js` (defer) nur auf dieser Seite, Version aus `filemtime` |
| Fremd-Requests | ✅ Der Browser fragt nur `bundeshub.de` an. Im HTML stehen als fremde Adressen nur die Shop-Links |
| Konsole | ✅ keine Fehler, in beiden Kontexten |
| Steuerleiste | ✅ erscheint erst mit JS; „3 von 3 Wünschen angezeigt“ |
| Sortierung | ✅ Standard nach Priorität (Holzeisenbahn, Bilderbuch, Matschhose); „Preis aufsteigend“ gibt Bilderbuch, Holzeisenbahn, Matschhose, ohne Preis zuletzt. Die Wahl steht in der URL (`?wl319_sort=price-asc`) |
| Filter | ✅ Priorität „Hoch“ zeigt nur Holzeisenbahn; „Preis bis 10 €“ nur Bilderbuch; „Noch gewünscht“ blendet Besorgtes aus |
| Kauf melden (Gast A) | ✅ Rückfrage im Karteninhalt (kein `confirm()`), danach Abzeichen „Bereits besorgt“, Bild grau, Toast „Danke! …“. Das Token liegt in `localStorage` |
| Menge > 1 | ✅ Bilderbuch zählt von „3 von 3“ auf „2 von 3 noch gewünscht“ |
| Anderer Besucher (Gast B, anderes Profil, mobil) | ✅ sieht „Bereits besorgt“ und „2 von 3“. Er hat keinen „Rückgängig“-Link und bei Besorgtem keinen Kauf-Button |
| Rückgängig nur im meldenden Browser | ✅ A nimmt beide Meldungen zurück, danach ist `localStorage` leer; B sieht nach dem Neuladen wieder alles offen |
| State-Route | ✅ `GET /wp-json/ownpremises-wishlist/v1/lists/319` liefert nur Zahlen, keine Titel; `Cache-Control: no-store` |
| Mobil 390 px | ✅ kein horizontales Scrollen. Zuerst war die Sortier-Auswahl abgeschnitten und ein Hochformatbild sprengte den 4:3-Rahmen; beides ist behoben (Sortierung volle Breite, Bild absolut positioniert) und neu ausgerollt |
| Backend (als Administrator gerendert) | ✅ Box „Anlass“, „Wünsche auf dieser Liste“ mit „Wunsch hinzufügen“, Shortcode-Box `[ownpremises_wishlist id="319"]`, Box „Details“ (Preis „34,90“, Liste vorausgewählt), Box „Gekauft“, Spalten „3 Wünsche / 0 von 5 gekauft“, Tab mit Listenübersicht und Einstellungen |
| Rate-Limit | ✅ mit `wp eval-file` und Dokumentations-IP 198.51.100.7, Limit 2: durch, durch, gesperrt. Danach Zähler gelöscht und Limit zurückgesetzt (20) |
| Leere Liste | ✅ nach dem Zurücksetzen der Testwünsche auf Entwurf: „Auf dieser Liste stehen noch keine Wünsche.“ |

## Nur per PHPUnit geprüft (CI grün)

- Preise in beiden Schreibweisen (`12,99`, `1.299,00`, `1,299.00`, `1.299`), Mengen- und Prioritätsgrenzen, `javascript:`-URLs, ungültige Daten.
- 409 ab erschöpfter Menge, Token nur einmal gültig, falsches Token 404, ungültiges 400, Token nie im Klartext gespeichert.
- Entwurf, Wunsch einer unveröffentlichten Liste, fremder Beitragstyp: 404. Geschlossene Liste: 403.
- Rate-Limit 429 je Adresse, andere Adresse eigenes Fenster.
- Shortcode escaped Titel. In einem passwortgeschützten Beitrag und bei unveröffentlichter Liste gibt er nichts aus.

## Beobachtungen

- Das Theme setzt weiche Trennstriche in Titel („Holz­ei­sen­bahn“). Das stört weder Sortierung noch Filter, wohl aber Textsuchen in Tests (diese arbeiten mit `data-id`).
- Die State-Route ist auch erreichbar, wenn die Seite privat ist; sie verrät nur Zahlen je Wunsch-ID.

## Offen

1. **Backend im Browser.** Speichern einer Liste und eines Wunsches über das Formular, die Mediathek für das Beitragsbild, den Farbwähler und den Block im Editor (Listenauswahl, Vorschau per `ServerSideRender`) hat noch niemand im Browser gesehen. Das holt Torsten beim Eintragen der echten Wünsche nach, oder ich wiederhole es mit Claude in Chrome.
2. **Echte Wünsche** für Leni eintragen; die drei Testwünsche (Entwurf) danach löschen.
3. Die Seite `/wunschliste-leni/` ist öffentlich und nicht im Menü. Ob sie zusätzlich ein Passwort bekommen soll, entscheidet Torsten.
4. Merge, Tags (`ownpremises-1.0.2`, `ownpremises-wishlist-1.0.0`, einzeln gepusht) und Releases nach Freigabe.

## Nachtrag: Version 1.0.1 (15. November 2026)

Befund: Gemeldete Wünsche blieben in der Liste sichtbar, weil Listen mit dem Filter „Alle Wünsche“ starteten. Neu in 1.0.1:

- Listen starten mit „Noch gewünscht“, für Block, Shortcode und Renderer gleich.
- Nach einer Meldung blendet die Karte aus, und der Toast bietet zehn Sekunden lang „Rückgängig“.
- Wiederkehrende Gäste sehen einen Hinweis auf ihre ausgeblendeten Meldungen.
- Bei „Alle Wünsche“ stehen besorgte Wünsche in jeder Sortierung am Ende.
- Das Token reist im Header `X-OwnPremises-Wishlist-Token` statt in der URL.

**Nicht auf bundeshub.de getestet** (auf Torstens Wunsch keine Testmeldungen gegen die Live-Seite) und noch nicht ausgerollt. Geprüft wurde lokal:

- Die echten Templates werden per PHP-CLI gerendert, mit deutschen Strings aus der `.po` und der Konfiguration aus `Assets::enqueue()`.
- Ein Node-Server bildet die drei REST-Routen im Speicher nach.
- Playwright steuert dagegen ein headless Chrome.
- Ergebnis: 64 von 64 Prüfungen bestanden.

| Kriterium | Ergebnis |
|---|---|
| Standardfilter „Noch gewünscht“, besorgter Wunsch serverseitig `hidden` | ✅ |
| Melden blendet Karte aus (`is-leaving`, 250 ms) | ✅; mit `prefers-reduced-motion` sofort |
| Toast mit „Rückgängig“ | ✅ `aria-hidden` nur am Text; Zeiger nur mit Button; 10 s sichtbar; pausiert bei Hover und bei Tastaturfokus |
| Fokus nach Meldung | ✅ Toast-Button, wenn die Karte verschwindet, sonst „Meine Meldung zurücknehmen“ |
| Fokus nach Rückgängig | ✅ „Hab ich gekauft“ der wieder sichtbaren Karte |
| Fokus nie in einer versteckten Karte | ✅ laufend überwacht, keine Verletzung; Ersatzfokus ist der Filter „Anzeigen“, dann der Listentitel |
| Token im Header | ✅ kein `token` in der URL; keine Cookies an der REST-API, obwohl ein Cookie im Browser lag |
| Hinweis nach Neuladen, Singular und Plural | ✅ „Anzeigen“ setzt „Bereits besorgt“, leert die anderen Filter, schreibt `wl<id>_status=done` in die URL und fokussiert „Meine Meldung zurücknehmen“ |
| Sortierung bei „Alle Wünsche“ | ✅ Besorgtes zuletzt, bei Preis auf- und absteigend und bei Name |
| Tastatur ohne Maus | ✅ Tab, Enter, Rückfrage, Toast, Rückgängig und Abbrechen |
| Konsole, mobil 390 px | ✅ keine Fehler, kein horizontales Scrollen |

Ein Fehler wurde dabei gefunden und behoben: `disabled` am fokussierten Button warf den Fokus auf `<body>`. Jetzt markiert `aria-disabled` den laufenden Request, und ein Busy-Schutz verhindert Doppelklicks.

Neu in CI (PHPUnit):

- Header aus `$_SERVER` über `WP_REST_Server::get_headers()`; der Header gewinnt gegen den Query-Parameter.
- 400 bei fehlendem oder kaputtem Token.
- `rest_allowed_cors_headers` enthält den Header.
- Standardstatus `open`; ein ausdrückliches `filter="all"` bleibt erhalten.
- Gruppierte Sortierung im PHP-Renderer.

## Nachtrag: Version 1.1.0 (15. November 2026)

Auf bundeshub.de ausgerollt. Backups: `~/ownpremises-backups/2026-11-15-4/` vor dem ersten und `2026-11-15-5/` vor dem zweiten Deploy. CI: 121 Tests grün. Getestet wurde in Torstens Chrome (eingeloggt, eigener Tab) und mit Playwright in Handy-Emulation. Jede Testmeldung wurde sofort zurückgenommen; am Ende zeigt `GET /lists/319` alle 10 Wünsche offen.

**Gemeldeter Fehler „Ja, gekauft“ auf Handys: Ursache gefunden.** Liegt „Hab ich gekauft“ am unteren Bildschirmrand, öffnete sich die Rückfrage *unterhalb* des sichtbaren Bereichs. Gemessen auf dem iPhone 14 (Emulation): Button bei 712–752 px, Viewport 664 px hoch. Gleichzeitig verschwand „Hab ich gekauft“, und der Toast einer früheren Meldung deckte den unteren Rand ab. Für Gäste sah es aus, als passiere nichts.

**Behoben in 1.1.0:**
- Die Rückfrage öffnet an der Stelle des Buttons und wird mit Abstand zum Toast in den sichtbaren Bereich gescrollt.
- Der Toast nimmt Taps nur noch auf seinem Button an und pausiert nur bei echter Maus.
- Fehler stehen zusätzlich in der Karte.
- Tippziele sind mindestens 44 px groß.
- Kopfzeile als Chips ohne inneren Umbruch, Countdown einzeilig.

| Kriterium | Ergebnis |
|---|---|
| Touch, 320/360/390/412/430 px (Playwright, lokal; 45 Prüfungen) | ✅ Countdown einzeilig; kein horizontales Scrollen; Rückfrage vollständig sichtbar und frei vom Toast, auch bei der zweiten Meldung; `elementFromPoint` trifft „Ja, gekauft“; Toast verschwindet nach 10 s auch nach Taps |
| Desktop live (Chrome) | ✅ Block weit (5 Karten je Zeile); Buttons auf jeder Karte am selben Platz; Rückfrage unter dem Mauszeiger; Karte blendet aus; Toast mit „Rückgängig“ |
| Tastatur live (Chrome) | ✅ Enter öffnet die Rückfrage, Enter meldet; Fokus sichtbar auf „Rückgängig“; Toast über 11 s pausiert; Enter nimmt zurück, Fokus auf „Hab ich gekauft“ der Karte |
| Wiederkehrender Gast live | ✅ Hinweis erst nach dem Neuladen (nicht direkt nach der Meldung, kein Layoutsprung); „Anzeigen“ setzt `?wl319_status=done`; „Meine Meldung zurücknehmen“; Server danach ohne Meldung |
| Netzwerk live | ✅ nur bundeshub.de; Bilder in 300 px bzw. 480 px statt 768 px |
| Konsole live | ✅ nichts vom Plugin; nur die ViewTransition-Exception von Theme und Editor |
| Admin live | ✅ Sortierung nach Preis (alle 10, auch ohne Preis); Schnellbearbeitung vorbefüllt und speichert („Hoch“, dann zurück auf „Mittel“); Kopfbild-Box oben; „Eingebunden auf“ in Liste und Tab |
| Lokal: Desktop, Tastatur, Scrollen | ✅ 65 + 24 Prüfungen |

**Abweichung:** `wp media regenerate` hat die neue Bildgröße für alle 18 Bilder der Mediathek erzeugt statt nur für die Bilder der Wünsche, weil die ID-Abfrage leer blieb. Dabei kam je Bild eine Datei hinzu, nichts wurde überschrieben oder gelöscht.

**Offen:**
1. Torsten tippt die Meldung einmal auf seinem eigenen Handy durch. Safari auf iOS ließ sich hier nicht ausführen; die Emulation läuft mit Chromium.
2. Die Seite „Wunschliste“ bindet Liste 319 ebenfalls ein; Torsten prüft, ob das gewollt ist.
3. Merge, Tags (`ownpremises-1.0.2`, `ownpremises-wishlist-1.1.0`) und Releases nach Freigabe.

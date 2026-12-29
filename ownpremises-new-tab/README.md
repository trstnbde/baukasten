# OwnPremises Addon: New Tab Page

**Deutsch** · [English](README.en.md)

Macht eine Seite zur Startseite des Browsers: Suche, Favoriten in Gruppen, ein Gruß und ein Hintergrund, vom Theme gelöst. Kein Tracking; die wenigen Anfragen nach außen, die es stellen kann, stehen in der `readme.txt` unter *External services*.

Ein Addon für [OwnPremises - Privacy and Business Tools](../ownpremises). Es ersetzt das eigenständige PHP-Skript `bhub start`.

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Benötigt PHP | 8.1 |
| Benötigt Plugin | `ownpremises` |
| Tab | `new-tab`, Position 80 |
| Lizenz | GPLv2 oder neuer |

## Wie die Seite gewählt wird

Auf dem Tab des Addons, **Einstellungen → OwnPremises → New Tab Page → Seite**, mit einem Feld `wp_dropdown_pages()` (Option `ownpremises_new_tab_page`). Es ist kein Feld mehr unter Einstellungen → Lesen: Der Tab hält jede Einstellung des Addons.

- Nur eine veröffentlichte Seite. Die Beitragsseite wird abgelehnt (ihre Beiträge würden verschwinden), mit einer Meldung, und die alte Wahl bleibt; die Startseite ist erlaubt, dann ist die New-Tab-Seite die Startseite. `Page_Setting::validate()` entscheidet.
- Die Seite trägt den Beitragsstatus „New-Tab-Seite“ in der Seitenliste und einen Hinweis in beiden Editoren.
- Papierkorb, Löschen oder Zurückziehen der Seite setzt die Option zurück, wie es der Kern bei `page_on_front` tut.
- Der Tab kann eine Seite anlegen („New Tab“, Slug `start`), wenn der Slug frei ist.

## Ausgabe

`Renderer` tauscht das Template an `template_include` (Priorität 99) für `is_page( $id )` aus und sendet seine Header an `template_redirect` mit Priorität 1. Content Visibility bewacht privaten Inhalt bei Priorität 0, sodass eine private Seite abgemeldete Besucher zum Login schickt, bevor dieses Addon etwas tut.

Das Template hat kein `wp_head()` und kein `wp_footer()`. Folglich kein Theme, kein Block-CSS, keine Emojis, keine Admin-Leiste und kein Statify-Skript. Der serverseitige Zähler von Statify wird angewiesen, die Seite zu überspringen (`statify__skip_tracking`) – ein neuer Tab ist kein Besuch. Asset-URLs laufen über `plugins_url()`, damit Multi-Domain sie umschreiben kann, und tragen eine Version aus dem Inhalt der Datei (`?ver=1.0.0.<hash>`), sodass der Webserver Browsern erlauben darf, sie ein Jahr zu behalten; das Plugin liefert dafür keine `.htaccess` mit (das Verzeichnis erlaubt keine versteckten Dateien), das gehört in die Serverkonfiguration.

Header: eine Content Security Policy ohne `unsafe-inline` (die zwei Inline-Stile sind per Hash erlaubt; `images.unsplash.com` nur im Unsplash-Modus), `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-cache, private`. Das Skript liest seine Konfiguration aus `<script type="application/json" id="op-config">`.

## App (Manifest und Service Worker)

`PWA` liefert zwei Dateien an `wp_loaded`, vom Wurzelverzeichnis der Website mit einem Query-Argument – `/?ownpremises-new-tab=manifest` und `/?ownpremises-new-tab=sw` –, weil eine Rewrite-Regel nicht auf eine Datei zeigen kann und ein Skript unter `wp-content/plugins/` die Seite nicht steuern könnte. Die Quelle des Workers ist `assets/sw.js`, eine Vorlage: `PWA::worker()` trägt ihren Cache-Namen ein (ein Hash der Dateien, die er bereithält, sodass eine geänderte Datei einen neuen Worker bedeutet und der alte Cache gelöscht wird), den Pfad der Seite und die drei Dateien, die er bereithält (Stylesheet, Skript, Schrift).

Die Seite wird aus dem Cache gezeigt und im Hintergrund neu geholt (Stale-while-revalidate); die Dateien kommen zuerst aus dem Cache. Suchen, Adressen (`?q=`, `?e=`), REST und andere Hosts werden nie angefasst. Der Browser registriert den Worker aus `new-tab.js` – die Richtlinie erlaubt kein Inline-Skript –, und die Richtlinie hat `worker-src 'self'` und `manifest-src 'self'`.

**Nur eine öffentliche Seite wird behalten.** `PWA::enabled()` ist wahr für eine veröffentlichte Seite ohne Passwort, die Content Visibility nicht privat macht, unter einer Adresse mit Pfad (nicht `?page_id=`). Dann trägt die Antwort `X-OwnPremises-New-Tab-Cacheable: 1`, und ihr REST-Nonce entfällt (ein Nonce gehört einer Person und läuft ab; die REST-Routen sind öffentlich). Der Worker behält eine Antwort nur mit diesem Header und löscht, was er hat, wenn der Header fehlt, sodass eine Seite, die privat wird oder ein Passwort bekommt, höchstens noch einmal aus dem Cache gezeigt wird. Danach meldet das Skript den Worker ab, und die Worker-URL antwortet mit 404, was den Browser ihn von selbst verwerfen lässt. Das Manifest ist aus demselben Grund nach der Website benannt, nicht nach der Seite.

Das Manifest wird je Anfrage gebaut, sodass Multi-Domain den Host bekommt, bei dem gefragt wurde. Die Icons stammen aus dem Website-Icon (192 und 512 px); ohne eines hat die Seite zwar ihren Worker, aber der Browser bietet keine Installation an.

## Suche

`Search` entscheidet, ob eine Eingabe eine Adresse oder eine Suche ist, in PHP und mit denselben Regeln in `assets/src/new-tab.js`. Ohne JavaScript ist das Formular ein `GET` auf die Seite mit `q` und `e`:

- Eine Suche wird (303) an den Host der Suchmaschine weitergeleitet, der aus den Einstellungen kommt;
- eine Adresse wird **nicht** weitergeleitet – `templates/address.php` zeigt stattdessen einen Link. Eine Seite, die `?q=<host>` weiterleitet, wäre ein offener Redirect auf der Domain dieser Website.

Vorschläge: `GET /wp-json/ownpremises-new-tab/v1/suggest?q=`. Der Server fragt Startpage (`osuggestions`, in der Sprache der Website) und reicht die Antwort weiter; für den Anbieter gibt es keine Einstellung. Zehn Minuten in einem Transient, `Cache-Control: private, max-age=300`, 60 Anfragen je Minute und `wp_hash( REMOTE_ADDR )` (die Adresse selbst wird nie gespeichert), `q` bis 120 Zeichen. Der Browser bricht veraltete Anfragen ab und wartet 110 ms.

## Hintergründe

| Modus | Quelle |
|---|---|
| `media` (Standard) | im Medien-Dialog gewählte Bilder, ausgeliefert als `<img srcset sizes>` |
| `unsplash` | API-Vorrat von 30 in der Option `ownpremises_new_tab_unsplash_pool`, drei Stunden; direkt verlinkte Fotos in Bildschirmgröße |
| `off` | Farbverlauf |

Die dominante Farbe wird einmal aus der kleinsten Größe jedes Bildes berechnet (GD, dann Imagick) und in `_ownpremises_new_tab_color` gespeichert.

Unsplash-Fotos werden direkt von images.unsplash.com geladen, wie es die API-Richtlinien verlangen, und **es gibt keinen Einwilligungsschritt**: Der Browser des Besuchers kontaktiert in diesem Modus bei jedem Besuch Unsplash, was IP-Adresse und Browserdaten an Unsplash, Inc. (USA) sendet. Der Tab sagt das in einem Datenschutzhinweis, und der Website-Betreiber muss es in der Datenschutzerklärung nennen. Mit der Mediathek oder ohne Foto lädt die Seite nichts von Dritten.

Der Zugriffsschlüssel liegt in `ownpremises_new_tab_unsplash_key` (nicht automatisch geladen) und wird nur von der Anfrage gelesen, die die API aufruft. Er steht in keinem HTML und in keiner REST-Antwort; ein Test prüft beides.

## Favoriten

Titel und Adressen, nur `http`/`https`; Links stehen in der Leiste oder in Gruppen. Ein Link hat kein eigenes Icon: Die Seite zeigt das seiner Website oder seinen Anfangsbuchstaben. Beim Speichern und wöchentlich (WP-Cron `ownpremises/new_tab/refresh_icons`) holt der Server das Icon jeder Website – `<link rel="icon">`, dann `/favicon.ico` – mit 3 s Zeitlimit, höchstens 100 KB, akzeptiert anhand von Magic Bytes (PNG, ICO, GIF, JPEG, WebP; **kein SVG**, das beim direkten Öffnen aus `uploads/` ausführbar wäre) und speichert es unter `uploads/ownpremises-new-tab/icons/`, eines je Host. Ohne Icon zeichnet die Leiste ein Monogramm.

**Die Leiste.** Gespeichert in `ownpremises_new_tab_settings['bar']`, einer geordneten Liste dessen, was die Leiste zeigt: `{type: link, title, url}`, `{type: separator}` und `{type: group, id, name, icon, links: [...]}`; die Links einer Gruppe können auch Trennlinien sein. Die `id` einer Gruppe wird auf dem Server erzeugt (`g` und sechs Hex-Ziffern) und bleibt beim Umbenennen; ihr `icon` ist eine Anhangs-ID, `0` für das Standardsymbol. Höchstens 40 Links insgesamt, 10 Gruppen (30 Zeichen je Name) und 20 Trennlinien; eine Gruppe über dem Limit gibt ihre Links an die Leiste ab, statt sie zu verlieren. Eine Trennlinie am Anfang oder Ende einer Liste und eine doppelte werden entfernt (`Settings::clean_bar()` und `Settings::trim_separators()`; der Tab speichert über die erste, die Tests decken beide ab). Links, die mit einer `icon`-Adresse aus früheren Versionen gespeichert wurden, werden ohne sie gelesen.

**Migration.** Einstellungen, die gespeichert wurden, als die Leiste noch eine flache Liste war (`favorites`, jede Zeile mit einem optionalen `group`-Namen), werden als Leiste gelesen, bis der Tab erneut speichert: Eine Gruppe ist ein Name, dort platziert, wo ihr erster Link steht (`Settings::bar_from_favorites()`, IDs aus dem Namen abgeleitet). Bis dahin wird nichts geschrieben, und das Speichern entfernt `favorites`.

**Gruppen-Icon.** Das Standardsymbol ist ein Ordner, den das Stylesheet als CSS-Maske in der Farbe der Leiste zeichnet, sodass es keine Anfrage braucht und Hell und Dunkel folgt. „Eigenes Bild“ nimmt ein Bild aus der Mediathek (`wp.media`), mit 16 px aus der Vorschaugröße gezeigt (`Favicons::group_icon()`); wird das Bild später gelöscht, kehrt das Standardsymbol zurück. „Standardsymbol“ setzt es zurück.

**Darstellung auf der Seite.** Das Template druckt eine Gruppe als Icon, Name und Links, was alles ist, was ohne JavaScript erscheint. Das Skript macht daraus einen einzelnen Knopf (das Icon wandert hinein), und die Links öffnen sich in einem einzigen Popup neben der Liste, nicht in ihr, weil die Liste beschneidet (`overflow: hidden`). Eine Gruppe, die nicht passt, wandert unter einer Überschrift mit ihrem Icon ins »-Menü. Eine Gruppe ohne brauchbaren Link wird nicht gezeigt.

**Manager.** `admin/views/settings-tab.php` druckt den Rahmen, und `assets/js/favorites.js` zeichnet den Rest, nach dem Vorbild des Favoriten-Managers eines Browsers: ein Baum links (die Leiste und ihre Gruppen, eine Ebene), rechts die Einträge der gewählten Ebene, eine Werkzeugleiste zum Hinzufügen eines Favoriten, einer Gruppe oder einer Trennlinie und ein Menü mit „Nach Namen sortieren“ (es sortiert zwischen Trennlinien, Gruppen zuerst). Eine Zeile hat einen Griff, ein rundes Auswahlfeld, das Icon, das die Seite zeigen wird, Titel und Adresse, Bearbeiten und Löschen. Bearbeiten und Hinzufügen öffnen einen nativen `<dialog>` (Name und Adresse; Name und Symbol für eine Gruppe). Zeilen bewegen sich durch Ziehen am Griff (jQuery UI Sortable mit Touch Punch, beides mit WordPress ausgeliefert, keine Anfrage an irgendwen), mit den Pfeiltasten am Griff oder indem man sie auf eine Gruppe im Baum fallen lässt; bei angehakten Zeilen bietet eine Leiste „Verschieben nach…“ und „Löschen“. Das Löschen einer Gruppe lässt ihre Links in der Leiste. Der Server druckt die gespeicherte Leiste als JSON für das Skript (`Settings_Tab::manager_data()`, mit den Favicons und jedem Text) und als versteckte Felder; das Skript baut die Felder beim Absenden neu (`bar[i][type|title|url|id|name|group_icon]`, `bar[i][links][j][…]`), was `clean_bar()` liest, sodass ein Speichern ohne JavaScript behält, was gespeichert ist. Ein Zähler zeigt die Limits, und das Verlassen mit ungespeicherten Änderungen fragt vorher nach.

**Titel.** Ein Link, der ohne Titel gespeichert wird, bekommt den Titel seiner Seite: `Favicons::page_title()` holt die Adresse mit `wp_safe_remote_get` (3 s, höchstens 100 KB, nur HTML), liest `<title>` und kürzt auf 60 Zeichen. Höchstens 8 je Speichern und 15 s insgesamt (`Settings_Tab::MAX_TITLE_FETCHES`, `TITLE_BUDGET`); was nicht antwortet, bleibt leer und zeigt seinen Host. Das ist dieselbe Art Anfrage wie das Holen der Icons, vom Server an eine Adresse gestellt, die der Benutzer eingetippt hat.

## Grüße und Feiertage

Einstellungen (Tab → Gruß): überhaupt einen Gruß zeigen, Feiertagsgrüße zeigen und eine eigene Liste (eine je Zeile), die den eingebauten Vorrat von 52 nerdigen Business-Grüßen ersetzt. Die Feiertagsgrüße bleiben.

`data/greetings-<locale>.php` mit den Schlüsseln `random` und `holidays`, gewählt von `determine_locale()` mit `en_US` als Rückfall. Witze werden lokalisiert, nicht übersetzt, und stehen deshalb nicht in der `.po`-Datei.

Ein Feiertag besitzt die ISO-Woche, in die sein Ankertag fällt (`o`/`W`, Zeitzone der Website). Zwei Ankertage in einer Woche: Der näher an heute gewinnt, dann die Reihenfolge der Tabelle – der 2. Oktober 2027 (Rosch ha-Schana) und der 3. Oktober (Tag der Deutschen Einheit) sind der Fall, den es gibt.

| Feiertag | Datum | Quelle |
|---|---|---|
| Karneval in Köln | Ostern − 52 Tage | berechnet |
| Ostern | Ostersonntag | berechnet (Meeus), nicht `easter_date()` |
| Id al-Fitr, Id al-Adha | 1. Schawwal, 10. Dhu l-Hiddscha | `data/holidays-islamic.php` |
| Europatag | 9. Mai | fest |
| Rosch ha-Schana, Jom Kippur | 1. und 10. Tischri | `jewishtojd()`, sonst `data/holidays-jewish.php` |
| Tag der Deutschen Einheit | 3. Oktober | fest |
| Weihnachten, Silvester | 24. und 31. Dezember | fest |

`bin/fetch-holidays.php` schreibt beide Tabellen: AlAdhan mit `calendarMethod=DIYANET` – der Kalender der Diyanet, dem die DITIB-Gemeinden in Deutschland folgen – und, nach dem Datum, bis zu dem AlAdhan dafür einsteht (Januar 2028), Umm al-Qura, jede solche Zeile markiert; Hebcal, dessen Inhalt CC BY 4.0 ist, für die jüdischen Daten. Während die Website läuft, wird nichts geholt.

`?op_date=YYYY-MM-DD` zeigt einen anderen Tag, nur für Benutzer mit `manage_options`. Filter: `ownpremises/new_tab/now`.

## Schriften

Noto Sans, halbschmal (Breite 87,5 %, Gewichte 400 bis 600 als eine variable Instanz, mit fontTools aus der variablen Schrift erzeugt), `latin` und `latin-ext` als WOFF2 in `assets/fonts/`, SIL Open Font License 1.1 (`OFL-Noto-Sans.txt`). Nur 600-latin wird vorgeladen.

## Quellen von Skript und Stylesheet

`assets/src/new-tab.js` und `assets/src/new-tab.css` werden mit esbuild zu `assets/js/new-tab.js` und `assets/css/new-tab.css` minifiziert, und **die Quellen liegen im Plugin**, neben den minifizierten Dateien:

```bash
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.js --minify --target=es2019 --legal-comments=none --outfile=ownpremises-new-tab/assets/js/new-tab.js
npx esbuild@0.24.0 ownpremises-new-tab/assets/src/new-tab.css --minify --outfile=ownpremises-new-tab/assets/css/new-tab.css
```

`assets/js/favorites.js`, `assets/js/admin.js` und `assets/sw.js` sind nicht minifiziert.

## Passwort und Admin-Leiste

Die WordPress-Sichtbarkeit „Passwortgeschützt“ funktioniert bei der Seite. `Renderer::is_locked()` ist `is_new_tab() && post_password_required()`; eine gesperrte Anfrage bekommt `templates/locked.php` – ein Formular aus `get_the_password_form()` –, und `take_over()` sucht weder, noch leitet es weiter, noch baut es die Ansicht mit Favoriten, Grüßen oder Hintergründen. Die REST-Routen antworten mit 401, solange das Passwort fehlt; das Cookie reist mit dem eigenen `fetch()` der Seite. Die Sperrseite trägt keinen Inline-Stil, sodass ihre Richtlinie keine Hashes hat.

Ein angemeldeter Benutzer kommt durch, gleich welcher Rolle, über den Filter `post_password_required` – nur für diese Seite. *Privat* von Content Visibility gewinnt weiterhin: Der Wächter läuft zuerst und schickt einen abgemeldeten Besucher zum Login.

Das Passwortformular sendet an `/login/?action=postpass`; OwnPremises zählt jede Übermittlung je Adresse und antwortet nach zehn in fünfzehn Minuten mit 429 (Einstellungen im Tab Login & Rechtliches).

`Admin_Bar` fügt den Knoten `ownpremises-new-tab` (Priorität 35) für jeden angemeldeten Benutzer mit der Fähigkeit `read` hinzu, wenn die Seite veröffentlicht ist, im Frontend und in `wp-admin`. `assets/css/admin-bar.css` hält ihn in der Leiste unter 783 px, wo WordPress jeden Knoten verbirgt, den es nicht kennt. Auf der Seite selbst gibt es keine Leiste.

## Icon, Fuß

Das eigene Icon der Seite ist das Website-Icon (`get_site_icon_url()`) oder `/favicon.ico`, das WordPress mit seinem eigenen Icon beantwortet. Die Fußlinks sind die Standardlinks der Website – die Datenschutzerklärung und, mit Login Legal Pages, Nutzungsbedingungen und Impressum – und es gibt nichts einzustellen.

## Hooks

| Hook | Art | Zweck |
|---|---|---|
| `ownpremises/new_tab/template` | Filter | die Template-Datei |
| `ownpremises/new_tab/pwa` | Filter | ob die Seite eine App ist (Manifest, Service Worker, Cache) |
| `ownpremises/new_tab/greetings` | Filter | der Vorrat an Grüßen und die Feiertagsgrüße |
| `ownpremises/new_tab/holiday` | Filter | der Feiertag der Woche |
| `ownpremises/new_tab/now` | Filter | das Datum, für das die Seite gerendert wird |
| `ownpremises/new_tab/legal_links` | Filter | die Fußlinks |
| `ownpremises/new_tab/compute_jewish_dates` | Filter | `false` erzwingt die Tabelle |

## Nicht enthalten

Ein Unsplash-Proxy und das Kopieren von API-Fotos in die Mediathek (gegen die API-Richtlinien), Feiertagsabfragen zur Laufzeit, verschachtelte Gruppen, Import oder Abgleich von Browser-Lesezeichen.

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

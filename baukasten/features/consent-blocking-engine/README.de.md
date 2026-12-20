# Consent Blocking Engine

[English](README.md) · **Deutsch**

Blockiert Skripte, Stile, Einbettungen, Resource Hints, Gravatar und Emoji von Dritten, bis der Besucher einwilligt, und führt ein prüfbares Protokoll darüber, was er entschieden hat.

Teil von [Baukasten - Privacy Toolkit](../../README.de.md), in `features/consent-blocking-engine/`. Bis zum Zusammenschluss war es das eigene Plugin `baukasten-consent-blocking-engine`; Namensraum, Optionen und Hooks sind unverändert.

## Die Idee

Ein Einwilligungsbanner, das einen Tracker nur *bittet*, nicht zu laufen, ist ein Versprechen, keine Kontrolle. Dieses Plugin macht die Anfrage stattdessen unmöglich und überlässt das Banner jemand anderem.

## Wie es blockiert

| Ziel | Hook | Was passiert |
|---|---|---|
| Skripte | `script_loader_tag` | `type="text/plain"` plus `data-baukasten-consent` |
| Inline-Skripte eines blockierten Handles | `wp_inline_script_attributes` | dasselbe, zugeordnet über die ID `{handle}-js-before\|after` |
| Stylesheets | `style_loader_tag` | `href` und `rel` wandern in Datenattribute |
| ES-Module | `wp_script_attributes` | wie Skripte, wiederhergestellt als `type="module"` |
| Resource Hints | `wp_resource_hints` | `dns-prefetch` / `preconnect` zu Dritten entfernt |
| oEmbeds | `embed_oembed_html` | Markup in einem `<template>` geparkt, hinter einem Hinweis und zwei Schaltflächen |
| Gravatar | `pre_get_avatar_data`, `get_avatar` | lokales SVG, echte URL in einem Datenattribut |
| Emoji | `remove_action` | das `s.w.org`-Polyfill wird gar nicht gedruckt |

### In welche Kategorie ein Asset fällt

1. Eine ausdrückliche Zuordnung im Einstellungs-Tab gewinnt.
2. Sonst: von einem anderen Host ausgeliefert → die eingestellte externe Kategorie; von dieser Website ausgeliefert → notwendig.

Filterbar mit `baukasten/consent/asset_category`, und `baukasten/consent/first_party_hosts` deckt ein CDN ab, das deine eigenen Dateien ausliefert.

## Maßnahmen, die nicht an die Einwilligung gebunden sind

Manches gibt Daten auf eine Weise preis, in die kein Besucher sinnvoll einwilligen kann, sodass `Privacy_Audit` es abschalten kann, statt es hinter einer Kategorie zu parken (wie die Absicherung unten ist jede Maßnahme **aus, bis der Administrator sie einschaltet**):

| Maßnahme | Hook |
|---|---|
| Die IP-Adresse des Kommentierenden erreicht `wp_comments` nicht | `pre_comment_user_ip` |
| Speculative Loading (Prefetch- und Prerender-Regeln) ist abgeschaltet; die Regeln laden nur URLs desselben Ursprungs vor | `wp_speculation_rules_configuration` |
| Das Dashboard ruft `api.wordpress.org` nicht mehr auf – News-Widget und Browser-Prüfung | `wp_dashboard_setup`, `pre_site_transient_browser_*` |
| Eine Dashboard-Warnung, wenn `siteurl` oder `home` nicht HTTPS ist | `admin_notices` |

Update-Prüfungen für Kern, Plugins und Themes werden bewusst **nicht** angefasst. Sie abzuschalten würde Sicherheits-Updates von der Website fernhalten, und keine Lesart des Datenschutzrechts macht das zu einem guten Tausch.

## Absicherung der Website

Dieselbe Klasse schaltet ab, was verrät, wer die Website betreibt, und was einem Angreifer eine zweite Tür öffnet. Jede Maßnahme ist eine eigene Einstellung, **standardmäßig aus** – nichts hier verändert eine Website, bis der Administrator es einschaltet:

| Einstellung | Maßnahme | Hook |
|---|---|---|
| `hide_rest_users` | `/wp/v2/users` und `/wp/v2/users/<id>` antworten ohne Anmeldung mit `rest_no_route` (404) | `rest_pre_dispatch`, nach der Authentifizierung |
| `disable_author_archives` | Autorenarchive und `?author=N` antworten mit 404, bevor `redirect_canonical()` den Slug verraten kann | `template_redirect` Priorität 1 |
| `strip_oembed_author` | kein `author_name` und `author_url` in oEmbed-Antworten | `oembed_response_data` |
| `disable_users_sitemap` | keine Benutzer-Sitemap | `wp_sitemaps_add_provider` |
| `disable_xmlrpc` | XML-RPC aus, seine Methoden geleert, kein `X-Pingback`-Header, kein RSD-Link | `xmlrpc_enabled`, `xmlrpc_methods`, `wp_headers`, `rsd_link` |
| `disable_application_passwords` | Anwendungspasswörter aus – Integrationen brauchen sie | `wp_is_application_passwords_available` |
| `auto_update_all` | jedes Plugin und Theme, auch später installierte, aktualisiert sich automatisch | `auto_update_plugin`, `auto_update_theme` mit `PHP_INT_MAX` |

`auto_update_all` registriert sich vor der Aufteilung nach `is_admin()`, weil automatische Updates aus WP-Cron laufen. Die Bildschirme Plugins und Themes zeigen „Auto-Updates aktiviert“ ohne Schalter, solange es an ist.

Die HTTPS-Warnung entfällt, wenn `wp_get_environment_type()` `local` zurückgibt. WordPress weiß das nur, wenn `WP_ENVIRONMENT_TYPE` gesetzt ist; ein Entwicklungsrechner unter `http://localhost` sieht die Warnung also, bis diese Konstante existiert.

## Zwei Klicks für eine Einbettung

Eine blockierte Einbettung ist keine Sackgasse. Ihr Platzhalter trägt zwei Schaltflächen:

- **Inhalt laden** fügt das `<template>` für diese eine Einbettung ein und speichert gar nichts.
- **Laden und „…“ immer erlauben** schreibt die Kategorie über den REST-Endpunkt, also dieselbe Entscheidung, die ein Banner aufzeichnen würde, und entblockt alles in dieser Kategorie auf der Seite.

## Datenschutz-Absicherung

`Hardening::run_privacy_hardening_bulk_action()` bringt die ganze Website in einem Durchgang in einen vertretbaren Standardzustand – über eine Schaltfläche im Einstellungs-Tab oder von der Kommandozeile:

```bash
wp baukasten harden
```

Es schließt Kommentare und Pings an jedem Eintrag, der nicht im Papierkorb liegt, mit einem einzigen `UPDATE`, schreibt die datenschutzrelevanten Kernoptionen (Registrierung aus, Suchmaschinen abgeraten, jede Diskussionsoption aus, Avatare aus), leert die Zugangsdaten unter **Einstellungen → Konnektoren**, trägt jedes installierte Plugin und Theme in die Website-Optionen `auto_update_plugins` / `auto_update_themes` ein (`Hardening::enable_auto_updates()`, öffentlich, damit es allein laufen kann) und schaltet jede Maßnahme oben ein, außer Speculative Loading und Anwendungspasswörtern.

**Die Absicherungsroutine läuft nie von allein – nicht bei der Aktivierung, nicht bei einem Update –, nur über die Schaltfläche im Einstellungs-Tab oder den WP-CLI-Befehl.** `blog_public` gehört dazu; eine Website, die gefunden werden will, darf sie also nicht erneut ausführen, nachdem sie „Suchmaschinen davon abhalten“ abgewählt hat.

Jeder Schritt vergleicht, bevor er schreibt, und meldet, ob er etwas geändert hat; deshalb ist sie gefahrlos wiederholbar, und der zweite Lauf sagt dir, dass nichts mehr zu tun war. Zugangsdaten, die über eine PHP-Konstante oder eine Umgebungsvariable geliefert werden, liegen außerhalb der Reichweite einer Datenbankroutine und werden im Bericht genannt, statt stillschweigend übersehen zu werden.

Sie ist mit Absicht grob, und sie verändert die Website, nicht das Plugin: Das Plugin zu deaktivieren macht nichts davon rückgängig. Darum fragt die Schaltfläche vorher nach.

## Warum es einen vollständigen Seiten-Cache übersteht

Der Server rendert den blockierten Zustand **immer**, für jeden Besucher identisch, und liest beim Rendern nie das Einwilligungs-Cookie. Dadurch ist das HTML als Ganzes cachebar, ohne die Gefahr, die Einwilligung eines Besuchers an einen anderen auszuliefern.

`assets/js/consent-bootstrap.js` läuft dann im Browser, liest das Cookie und stellt wieder her, was dieser Besucher erlaubt hat – es ersetzt blockierte `<script>`-Elemente durch lebendige Kopien, setzt `href` an Stylesheets zurück und verschiebt Einbettungs-Templates ins Dokument. Es läuft bei einem Ereignis `consentUpdated` erneut, sodass ein Banner die Entscheidung ohne Neuladen ändern kann.

## Die REST-API

```
GET  /wp-json/baukasten-consent/v1/consent-state
POST /wp-json/baukasten-consent/v1/consent      { "categories": ["functional"] }
```

`POST` hat mit Absicht keine Fähigkeitsprüfung – die Personen, auf deren Einwilligung es ankommt, sind nicht angemeldet. Ein `wp_rest`-Nonce würde hier nichts schützen: Der Kern prüft einen nur, wenn er gesendet wird, er ist für jeden abgemeldeten Besucher derselbe, und hinter einem Seiten-Cache veraltet er. Stattdessen bewacht die Route (`REST_Controller::is_same_origin()`):

- **Origin.** Der `Origin`-Header muss einer der eigenen Hosts der Website sein – `home_url()`, `site_url()` und was `baukasten/consent/allowed_hosts` hinzufügt (das Addon Multi-Domain fügt seine Domains hinzu). Ohne `Origin` wird `Sec-Fetch-Site: same-origin` akzeptiert. Alles andere ist ein 403, ebenso eine Anfrage ohne beide Header.
- **Nur JSON.** `Content-Type: application/json`. Ein HTML-Formular auf einer anderen Website kann das nicht senden, und ein Skript kann es nicht ohne Preflight über Domaingrenzen senden, den diese Route nie beantwortet.
- **Eine Positivliste** registrierter Kategorien, nie freier Text.
- **Eine Ratenbegrenzung** von 30 Schreibvorgängen je fünf Minuten, geschlüsselt mit `wp_hash( REMOTE_ADDR )`. Der Hash, nicht die Adresse, ist fünf Minuten lang Teil des Namens eines Transients in `wp_options`; die Adresse selbst wird nicht gespeichert.

## Das Protokoll

`{$wpdb->prefix}baukasten_consent_log`, nur Einfügen. Eine Entscheidung wird nie aktualisiert: Jede Änderung hängt eine Zeile an, sodass sich der Verlauf rekonstruieren lässt, was Artikel 7 Absatz 1 DSGVO verlangt.

| Spalte | Inhalt |
|---|---|
| `anonymous_id` | zufällige ID aus dem eigenen Cookie des Besuchers |
| `categories` | JSON-Array |
| `policy_version` | der Wortlaut, zu dem diese Kategorien vereinbart wurden |
| `created_at` | UTC-Zeitstempel |

Keine IP-Adresse, keine Benutzer-ID, kein User Agent. Export als CSV oder JSON aus dem Einstellungs-Tab.

`anonymous_id` ist weiterhin eine pseudonyme Kennung, deshalb leben Zeilen nicht ewig: Das tägliche Cron-Ereignis `baukasten/consent/purge_log` löscht Zeilen, die älter als `log_retention_months` sind (Standard 24, Minimum 13 – das Cookie lebt zwölf Monate, und eine Entscheidung muss nachweisbar bleiben, solange sie gilt), in Stapeln von 1.000.

## Wann die Frontend-Dateien laden

`consent-bootstrap.js` und `blocked.css` werden nicht auf jeder Seite geladen. `Frontend::maybe_enqueue()` läuft am Ende von `wp_enqueue_scripts` und lädt sie, wenn ein eingereihtes Skript oder Stylesheet, Abhängigkeiten eingeschlossen, von einem anderen Host kommt oder wenn der gezeigte Eintrag einen Einbettungsblock oder eine nackte URL in einer eigenen Zeile hat. Alles, was später blockiert wird – eine Einbettung im gerenderten Inhalt, ein aus einem Shortcode gedrucktes Skript –, ruft `Frontend::need()` aus dem Blockier-Filter auf, und die Dateien werden stattdessen im Footer gedruckt. `always_load_frontend` lädt sie überall, für ein Banner, das das Skript erwartet.

## Die Asset-Liste

`Inventory::collect()` zeichnet Handles an `wp_footer` nur für einen Benutzer mit `manage_options` auf oder für alle, solange ein Scan läuft. „Asset-Liste leeren und scannen“ im Tab startet einen 30-Minuten-Scan; seine Endzeit liegt in der automatisch geladenen Option `baukasten_consent_scan_until`, sodass die Prüfung keine Abfrage kostet.

## Bekannte Lücken

- **`<link rel="modulepreload">`.** `WP_Script_Modules::print_script_module_preloads()` druckt diese mit `printf()` und ohne Filter, sodass die statischen Abhängigkeiten eines blockierten Moduls trotzdem geholt werden können. Jedes Skriptmodul, das WordPress ausliefert, gehört dem Kern selbst, das kostet also eine Anfrage, statt an Dritte zu verraten – aber es ist eine Lücke.
- **Assets, die nicht über `wp_enqueue_script()`/`wp_enqueue_style()` gedruckt werden**, sind für jeden hier genutzten Hook unsichtbar. Ein Theme, das ein `<script src="https://…">` fest in `header.php` schreibt, kann von keinem Plugin blockiert werden.
- **`wp_oembed_get()`, direkt von einem Theme aufgerufen**, umgeht `embed_oembed_html` und wird nicht umhüllt. Stattdessen an `oembed_result` zu umhüllen würde es abdecken, aber dieser Filter läuft einmal beim Abruf, und WordPress speichert seinen Rückgabewert in Post-Meta – der Platzhalter würde mit Kategorie und Wortlaut des Abruftages in diesen Cache eingebrannt und bei der Ausgabe ein zweites Mal umhüllt.

## Filter und Actions

| Hook | Art | Zweck |
|---|---|---|
| `baukasten/consent/categories` | Filter | die Kategoriedefinitionen |
| `baukasten/consent/asset_category` | Filter | die Kategorie, in die ein Handle fällt |
| `baukasten/consent/first_party_hosts` | Filter | Hosts, die als eigene gelten |
| `baukasten/consent/allowed_hosts` | Filter | Hosts, von denen eine Einwilligung gesendet werden darf |
| `baukasten/consent/embed_notice` | Filter | der Text, der anstelle einer Einbettung gezeigt wird |
| `baukasten/consent/avatar_fallback` | Filter | der Platzhalter-Avatar |
| `baukasten/consent/recorded` | Action | nachdem eine Entscheidung geschrieben wurde |

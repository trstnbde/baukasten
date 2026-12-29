# Content Visibility

**Deutsch** · [English](README.en.md)

Ein Schalter öffentlich/privat an jedem Beitrag, jeder Seite und jedem öffentlichen eigenen Beitragstyp. Privater Inhalt ist nur für angemeldete Benutzer lesbar, gleich welcher Rolle.

Teil von [OwnPremises - Privacy and Business Tools](../../README.md), in `features/content-visibility/`. Bis zum Zusammenschluss war es das eigene Plugin `ownpremises-content-visibility`; Namensraum, Optionen und Hooks sind unverändert.

## Warum nicht der Status „Privat“ des Kerns

Der private Status des Kerns hängt an `read_private_posts`, sodass ihn nur Redakteure und Administratoren sehen. Ein Mitgliederbereich braucht die umgekehrte Regel: Jeder, der angemeldet ist, darf lesen, sonst niemand. Das ist eine andere Frage, deshalb ist dies ein eigenes Kennzeichen statt einer Umdeutung des Kerns.

## Was es hinzufügt

- Eine Schalter-Spalte in jeder Listentabelle, per Ajax gespeichert.
- Mehrfachaktionen, um viele Einträge auf einmal zu setzen.
- Eine Box in der Seitenleiste des Editors.
- Einen Tab **Content Visibility** unter *Einstellungen → OwnPremises*.

## Wie „privat“ durchgesetzt wird

Den Link zu verbergen ist keine Zugriffskontrolle; das Kennzeichen wird deshalb an diesen Stellen angewendet:

| Schicht | Hook |
|---|---|
| Einzelansichten | `template_redirect` mit Priorität 0 – Weiterleitung zum Login oder 403 |
| Embed-Ansicht (`/…/embed/`) | derselbe Hook – ein 404, mit geleerter Abfrage, sodass das Embed-Template nichts zu zeigen hat |
| oEmbed-Endpunkt | `oembed_request_post_id` gibt 0 zurück, sodass der Endpunkt mit `oembed_invalid_url` antwortet |
| Archive, Blog-Index, Suche, Nebenabfragen | `pre_get_posts`, `posts_where` |
| Inhalt und Auszüge | `the_content`, `the_content_feed`, `the_excerpt_rss` mit `PHP_INT_MAX` |
| Sitemaps | `wp_sitemaps_posts_query_args` |
| Links zum vorigen/nächsten Beitrag, `wp_get_archives()` | `get_next_post_where`, `get_previous_post_where`, `getarchives_where` |
| Kommentare | `comments_clauses` mit eigener `cache_domain`, `comment_feed_where` und ein 404 für `/wp/v2/comments/<id>` |
| REST-API | `rest_pre_dispatch` für einzelne Einträge, `rest_{$post_type}_query` für Sammlungen |

## Seiten-Caches

Die Spalte im Admin und die Mehrfachaktionen schreiben Post-Meta über `Visibility::set()`; `save_post` läuft nie, sodass nichts sonst eine zwischengespeicherte Kopie ungültig machen würde. `set()` ruft `clean_post_cache()` auf und leert, wenn ein Eintrag privat wird, den ganzen Seiten-Cache von WP Super Cache (`wp_cache_clear_cache()`), W3 Total Cache (`w3tc_flush_all()`), WP Rocket (`rocket_clean_domain()`) und LiteSpeed Cache (`litespeed_purge_all`). Den ganzen Cache, nicht die eine URL: Archive, Feeds und die Startseite können den Eintrag ebenfalls aufführen. Jeder andere Cache kann sich an `ownpremises/content_visibility/changed` hängen.

## Bekannte Lücken

- **Mediendateien.** An einen privaten Eintrag angehängte Uploads bleiben unter ihrer direkten URL erreichbar, weil der Webserver sie ausliefert, ohne PHP auszuführen. Content Visibility verbirgt den Eintrag, nicht die Dateien in `wp-content/uploads/`.
- **Fremder Code.** Ein Theme oder Plugin, das die Datenbank mit eigenem SQL liest oder Beiträge über eine eigene REST-Route ausgibt, läuft an diesen Hooks vorbei.

## Vorhandener Inhalt

Ein Eintrag ohne gespeichertes Kennzeichen gilt als privat, was bei der Aktivierung das Archiv einer laufenden Website vom Netz nähme. Deshalb markiert die Aktivierung jeden bereits vorhandenen Eintrag als öffentlich; nur später erstellter Inhalt ist standardmäßig privat. Eine Website, die vom eigenständigen Plugin kommt, hat diese Migration schon durchlaufen, sodass der Zusammenschluss sie nicht erneut ausführt (siehe `install()` in `bootstrap.php`). Dieselbe Migration lässt sich im Einstellungs-Tab erneut ausführen, nachdem ein Inhaltstyp hinzugekommen ist, der schon Einträge hat.

## Für Entwickler

```php
use function OwnPremises\ContentVisibility\is_private;
use function OwnPremises\ContentVisibility\get_visibility;
use function OwnPremises\ContentVisibility\viewer_may_see_private;

if ( is_private( $post ) ) {
	// …
}
```

| Filter | Zweck |
|---|---|
| `ownpremises/content_visibility/post_types` | Die Beitragstypen, für die der Schalter gilt |
| `ownpremises/content_visibility/viewer_may_see_private` | Wer als berechtigt gilt; Standard ist „angemeldet“ |
| `ownpremises/content_visibility/login_redirect` | Wohin ein gesperrter Besucher geht; `''` zurückgeben für ein 403 |
| `ownpremises/content_visibility/changed` | Action, nach einer Änderung des Kennzeichens ausgelöst: `( $post_id, $value, $before )`. Der Ort, um einen Cache zu leeren, den dieses Plugin nicht kennt |

Die Einstellungen werden *durch* den ersten und den dritten davon mit der Standardpriorität angewendet, sodass ein Filter der Website das letzte Wort behält.

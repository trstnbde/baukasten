# OwnPremises Addon: Multi-Domain Landingpage

**Deutsch** · [English](README.en.md)

Gib einer Seite ihre eigene Domain. Eine WordPress-Installation liefert unter jeder Domain, die du darauf zeigen lässt, eine andere Startseite aus.

Ein Addon für [OwnPremises - Privacy and Business Tools](../ownpremises).

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Benötigt PHP | 8.1 |
| Benötigt Plugin | `ownpremises` |
| Lizenz | GPLv2 oder neuer |

## Wo das Feld sitzt

In der Seitenliste, nicht auf einer eigenen Einstellungsseite. Eine Domain zuzuweisen ist eine Ein-Feld-Entscheidung über eine Seite, und ein Feld auf einem anderen Bildschirm ist ein Feld, das vergessen wird.

- `manage_page_posts_columns` – eine Spalte **Startseite für Domain**
- `display_post_states` – **Startseite (domain.tld)** neben dem Titel
- `quick_edit_custom_box` – aus der Zeile vorbelegt durch `assets/js/admin-quick-edit.js`, das `inlineEditPost.edit` so umhüllt, wie es die Skripte des Kerns selbst tun
- `add_meta_boxes_page` für den klassischen Editor und `register_post_meta( …, show_in_rest )` für den Block-Editor und alles andere, was die REST-API nutzt

Zum Schreiben braucht es `manage_options`, wie für die Startseite unter *Einstellungen → Lesen*; alle anderen sehen die Spalte ohne Feld. Die eigenen Hosts der Website werden mit und ohne `www.` abgelehnt, und auf eine unveröffentlichte Seite wird nicht geroutet: Ihre Domain leitet mit 302 auf die eigene Adresse der Website um.

## Wie die Daten gehalten werden

Die Post-Meta `_ownpremises_domain` ist die maßgebliche Quelle – sie ist es, was das Feld bearbeitet. Das Frontend darf sie nicht lesen: Die Frage „welche Seite gehört zu diesem Host?“ mit einer `meta_query` zu beantworten, würde vor jede Anfrage eine Datenbankabfrage setzen.

Deshalb wird dieselbe Information in `ownpremises_domain_map` gespiegelt, eine automatisch geladene Option der Form `[ 'domain.tld' => id, 'www.domain.tld' => id ]`. `Domain_Map` hängt sich an `added_post_meta`, `updated_post_meta` und `deleted_post_meta`, sodass **jeder** Schreibweg die Karte nachführt – Schnellbearbeitung, Meta-Box, REST – und nichts die Karte direkt beschreibt.

Die Eindeutigkeit wird an derselben Stelle durchgesetzt: Wer eine Domain nimmt, gibt sie anderswo ab, samt Meta, sodass Karte und Seiten nie uneins darüber sein können, wem eine Adresse gehört. Wird eine Seite in den Papierkorb gelegt, entfallen ihre Routen; wird sie wiederhergestellt, kommen sie zurück. `Domain_Map::rebuild()` liest alle Seiten neu ein, wenn ein Import oder ein anderes Plugin beide auseinanderlaufen ließ.

## Routing

`Domain_Router` besteht aus fünf Filtern und einem Nachschlagen in einem Array, das schon im Speicher liegt:

| Filter | Was er tut |
|---|---|
| `pre_option_show_on_front` | `'page'` |
| `pre_option_page_on_front` | die zugeordnete Seiten-ID |
| `option_home`, `option_siteurl` | Host durch den ersetzt, auf dem der Besucher ist |
| `content_url`, `plugins_url`, `includes_url` | dasselbe, für Asset-URLs |
| `script_loader_src`, `style_loader_src` | ein letzter Durchgang für Plugins, die ihre URL in einer Konstante zwischengespeichert haben |
| `redirect_canonical` | nur auf der Startseite aufgehoben |

Die letzten drei Zeilen sind keine Dekoration. `WP_CONTENT_URL` und Verwandte werden in `wp-settings.php` aus `siteurl` definiert, **bevor irgendein Plugin lädt**, sodass kein Filter sie erreicht; ein Plugin, das `plugin_dir_url( __FILE__ )` beim Einbinden in eine Konstante legt, ist sogar an diesen vorbei. Ohne sie würde eine Seite auf der Kundendomain ihre Stylesheets, Skripte und Schriften von der Hauptdomain der Installation holen – eine überflüssige Anfrage über Domaingrenzen hinweg und ein Datenschutzleck, weil die Hauptdomain dann jeden Besucher jeder Kundendomain sähe.

Der Host-Austausch berührt immer nur die eigenen Hosts dieser Website; eine URL auf ein CDN oder einen Dritten kommt unverändert zurück, und zweimal ausgeführt ändert er nichts.

Das Routing wird im Admin-Bereich, bei Ajax, in der REST-API, unter WP-CLI und im Cron übersprungen – der Editor muss weiter mit dem Host sprechen, von dem er geladen wurde.

## Was dieses Plugin nicht kann

Eine Domain zu dir führen. Das DNS muss auf den Server zeigen und der Webserver den Host annehmen; das Plugin entscheidet, was WordPress zeigt, sobald die Anfrage angekommen ist.

## Filter

| Filter | Zweck |
|---|---|
| `ownpremises/multi_domain/page_id` | die Seite, zu der ein Host geleitet wird; `0` zurückgeben, um nichts zu leiten |

Außerdem hängt es sich an `ownpremises/consent/allowed_hosts` des Kerns, sodass eine Einwilligung, die von einer zugeordneten Domain geschickt wird, vom Consent-Endpunkt angenommen wird.

## Entwicklung

```bash
composer install
composer lint
```

Das Domain-Routing lässt sich testen, ohne die hosts-Datei anzufassen:

```bash
curl -s -H "Host: kunde.test" http://localhost/
```

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

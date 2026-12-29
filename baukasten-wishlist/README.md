# Baukasten Addon: Wishlist

**Deutsch** · [English](README.en.md)

> **Zur Abspaltung in ein eigenes Repository vorgemerkt.** Dieses Addon verlässt das Repository OwnPremises zusammen mit Artifact Editor. Bis dahin behält es seinen Slug `baukasten-*` und braucht den Kern `ownpremises`.

Wunschlisten für Geburtstage und andere Anlässe: Wünsche mit Bild, Menge, Preis, Priorität und Shop-Link, in einer Seite oder einem Beitrag gezeigt, wo Gäste markieren, was sie gekauft haben.

Ein Addon für [OwnPremises - Privacy and Business Tools](../ownpremises).

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Benötigt PHP | 8.1 |
| Benötigt Plugin | `ownpremises` |
| Tab | `wishlist`, Position 90 |
| Lizenz | GPLv2 oder neuer |

## Daten

Zwei Beitragstypen, keiner öffentlich, beide mit klassischen Meta-Boxen (`show_in_rest` aus):

| Beitragstyp | Was | Meta (`_baukasten_wishlist_*`) |
|---|---|---|
| `baukasten_wishlist` | ein Anlass; Titel, Beitragsbild = Kopfbild | `person`, `occasion`, `date` (`Y-m-d`), `intro`, `accent`, `show_prices`, `close_after` |
| `baukasten_wish_item` | ein Wunsch; Titel, Beitragsbild = Produkt, `menu_order` = „Wie angeordnet“ | `list` (ID), `quantity` (1–99), `price` (`12.99`), `priority` (1 hoch, 2, 3 niedrig), `url`, `note` |

`Fields` ist das eine Schema: Typen, Standardwerte, `sanitize()`. Preise, die als `12,99`, `1.299,00` oder `1,299.00` eingegeben werden, werden normalisiert; das letzte Trennzeichen, auf das ein oder zwei Ziffern folgen, ist das Dezimalzeichen.

Beide Beitragstypen sind aus Content Visibility herausgenommen: Sie haben keine Adresse, die Seite, die sie zeigt, trägt die Sichtbarkeit.

## Gemeldete Käufe

`Claims`. Ein Kauf ist eine Meta-Zeile `_baukasten_wishlist_claim` am Wunsch, ihr Wert `hash_hmac( sha256, token, wp_salt( 'nonce' ) )`. Eine Zeile je Kauf statt eines Zählers: `add_post_meta()` ist ein einzelnes INSERT, sodass zwei gleichzeitige Meldungen einander nicht überschreiben können. Nach dem Einfügen werden die Zeilen direkt aus der Tabelle neu gezählt; eine Meldung, die die Zahl über die Menge hinaus getrieben hat, entfernt ihre eigene Zeile und antwortet mit 409.

Es wird kein Name, kein Konto, keine Adresse gespeichert. Das Token (32 Hex-Zeichen) geht an den Browser zurück, der es in `localStorage['baukastenWishlist']` unter der Wunsch-ID aufbewahrt. Nur dieses Token nimmt die Meldung zurück.

`Claims::is_open()` schließt eine Liste nach ihrem Datum, wenn `close_after` gesetzt ist; Filter `baukasten/wishlist/can_claim`.

## Routen

| | |
|---|---|
| `GET /wp-json/baukasten-wishlist/v1/lists/<id>` | `{ open, items: { <id>: { quantity, bought, remaining } } }` – nur Zahlen, keine Titel |
| `POST /wp-json/baukasten-wishlist/v1/items/<id>/claim` | 201 `{ token, id, quantity, bought, remaining }`; 409 vollständig gekauft; 403 geschlossen; 404 unbekannt, Entwurf oder Liste nicht veröffentlicht |
| `DELETE /wp-json/baukasten-wishlist/v1/items/<id>/claim` mit Header `X-Baukasten-Wishlist-Token: <token>` | 200 mit dem neuen Stand; 404 unbekanntes Token; 400 fehlt oder fehlerhaft. `?token=` wird weiter gelesen, wenn der Header fehlt (Seiten, die vor dem Header zwischengespeichert wurden) |

Öffentlich, ohne Nonce – eine zwischengespeicherte Seite würde einen abgelaufenen tragen, und Gäste sind nicht angemeldet. Der Browser sendet keine Cookies (`credentials: 'omit'`). POST und DELETE zählen in einem festen Zeitfenster je gehashter Adresse (`baukasten_wishlist_rate_limit`, Standard 20 je 10 Minuten, 0 aus) und antworten darüber hinaus mit 429. Der Adress-Hash stammt aus `Baukasten\LoginLegalPages\Rate_Limit::key()`, wenn der Kern ihn hat, sodass `baukasten/login/client_ip` auch hier gilt. Jede Antwort trägt `Cache-Control: no-store`. Die Seite ruft ihren eigenen Ursprung ohne Zugangsdaten auf, sodass der eigene Header keinen Preflight braucht; für eine Seite, die von einer anderen Domain ausgeliefert wird (Multi-Domain), wird der Header zu `rest_allowed_cors_headers` hinzugefügt.

## Ausgabe

`Renderer::render()` wird vom Block `baukasten/wishlist` (dynamisch, `render_callback`, Editor-Skript `assets/js/block-editor.js` gegen die `wp.*`-Globals ohne Build-Schritt, Vorschau über `ServerSideRender`) und vom Shortcode `[baukasten_wishlist id="" sort="" filter="" controls=""]` geteilt.

- Eine Liste beginnt gefiltert auf die noch gewünschten Wünsche (`Renderer::DEFAULT_STATUS = 'open'`, auch Standard des Block-Attributs und des Shortcodes), sodass ein gemeldeter Wunsch sie verlässt. Ein Block oder Shortcode, der `all` speichert, behält ihn. Wenn alle gezeigt werden, stehen gekaufte Wünsche in jeder Reihenfolge nach den offenen, auf dem Server und im Skript.
- Der Server druckt jeden Wunsch in der gewählten Reihenfolge mit seinem Stand, sodass die Liste auch ohne JavaScript lesbar ist. Schaltflächen und Bedienelemente tragen `hidden`, bis das Skript sie zeigt.
- In einem Beitrag, der noch nach seinem Passwort fragt, druckt der Shortcode nichts (Falle 28); WordPress hält den Inhalt eines solchen Beitrags ohnehin zurück, das hier deckt Widgets und Template-Teile ab.
- Eine unveröffentlichte Liste druckt für Besucher nichts und für Redakteure einen Hinweis.
- `assets/js/wishlist.js` sortiert und filtert anhand von `data-*`-Attributen, hält die Auswahl in der Adresse (`?wl<id>_sort=` …), aktualisiert beim Laden die Zahlen aus der Status-Route und meldet Ergebnisse in einer Live-Region.
- Eine Meldung, die der Filter verbirgt, blendet die Karte aus (sofort bei `prefers-reduced-motion`) und zeigt 10 s lang einen Toast mit „Rückgängig“-Knopf, angehalten bei Mauszeiger und Tastaturfokus. Der Fokus geht auf diesen Knopf; nach „Rückgängig“ auf „Habe ich gekauft“ der Karte. Er geht nie in eine verborgene Karte: Rückfall ist der Status-Filter, dann der Titel der Liste.
- Ein zurückkehrender Gast, dessen gemeldete, gekaufte Wünsche herausgefiltert sind, sieht über der Liste „Du hast hier n Wünsche als gekauft gemeldet. Anzeigen“; der Knopf schaltet auf „Schon gekauft“ und löscht die anderen Filter.
- `assets/css/wishlist.css` erbt Schrift und Farben des Themes, mischt Töne aus `currentColor` und nimmt den Akzent aus `--baukasten-wl-accent`. Keine Schriften, keine Anfragen an Dritte.
- Die Assets werden an `init` registriert und aus dem Rendern heraus eingereiht, sodass sie nur dort laden, wo eine Liste gezeigt wird – in einem Block-Theme vor `wp_head`, in einem klassischen im Footer.

## Layout und Smartphones

- Der Block ist standardmäßig breit (`align` ist `wide`); die Karten stehen in einem Raster aus `minmax(14rem, 1fr)`.
- Die Kopfangaben (Person, Anlass, Datum, Countdown) sind Listenpunkte, die nie innen umbrechen; die Zeile bricht zwischen ihnen um.
- Jede Karte endet im selben Fuß: der Shop-Link, dann ein Knopf. „Habe ich gekauft“ öffnet seine Frage **an Ort und Stelle** und scrollt sie mit `scroll-margin-bottom` samt Platz für den Toast vollständig ins Bild. Sie unter dem Bildschirmrand zu öffnen ließe den Knopf auf dem Handy verschwinden.
- Der Toast nimmt Berührungen nur auf seinem Knopf an und pausiert nur bei `pointerType === 'mouse'`; ein Finger hält ihn nie fest.
- Tippflächen sind mindestens 44 px, `touch-action: manipulation`, Hover-Stile nur unter `@media (hover: hover)`, Auswahlfelder mit 16 px, damit iOS nicht zoomt.
- Rückfälle für Safari vor 16.2 (`color-mix()`) und 15 (`aspect-ratio`).
- Ein Fehler erscheint auch in der Karte selbst (`.baukasten-wl-item__error`), nicht nur im Toast.
- Nur nützliche Bedienelemente: Der Prioritätsfilter braucht mehr als eine Priorität, „Wie angeordnet“ unterschiedliche Positionen (`Renderer::visible_sorts()`), Preise immer mit zwei Dezimalstellen, „Top-Wunsch“ nur bei hoher Priorität.

## Bilder

Die Karten nutzen eine eigene Größe `baukasten-wishlist-card` (480 × 480, nicht beschnitten) mit `sizes="(max-width: 640px) calc(100vw - 2rem), 320px"`; die erste Karte lädt sofort mit `fetchpriority="high"`. Vorhandene Bilder brauchen einmal `wp media regenerate <ids> --image_size=baukasten-wishlist-card`. `Items::of_list()` lädt die Anhänge aller Produktbilder in einer Abfrage vor.

## Hooks

| Hook | |
|---|---|
| `baukasten/wishlist/can_claim` | Filter, `( bool $open, int $list_id )` |
| `baukasten/wishlist/item_data` | Filter, `( array $data, WP_Post $item )` bevor ein Wunsch gedruckt wird |
| `baukasten/wishlist/sort_options` | Filter, Bezeichnungen der Sortierungen (Schlüssel lassen sich nur entfernen) |

## Admin

- Menü **Wunschlisten** mit den Listen (Spalten: Anlass, Wünsche und Zahl der Käufe, Shortcode) und **Wünsche** (Spalten: Bild, Liste, Priorität, Preis, gekauft; Filter nach Liste).
- Der Bildschirm einer Liste zeigt ihre Wünsche mit einem Link „Wunsch hinzufügen“, der die Liste vorauswählt, und den Shortcode zum Kopieren.
- Der Bildschirm eines Wunsches zeigt, wie oft er als gekauft gemeldet wurde, und eine Schaltfläche „Auf nicht gekauft zurücksetzen“ (`admin-post.php?action=baukasten_wishlist_reset_item`, Nonce je Wunsch).
- Wünsche: Priorität und Preis sortierbar (eine benannte `OR`-Meta-Klausel behält Wünsche ohne Preis), vollständig gekaufte Wünsche hervorgehoben, Schnellbearbeitung für Liste, Menge, Preis und Priorität (`admin/views/quick-edit.php`, `assets/js/admin-quick-edit.js`; gespeichert von `Meta_Boxes::save_item()` mit demselben Nonce).
- Die Boxen für Produkt- und Kopfbild stehen oben in der Seitenleiste.
- Jede Liste zeigt, wo sie erscheint (`Items::embedded_on()`: ein SQL-Vorfilter auf `post_content`, dann `parse_blocks()` und der Shortcode-Regex), in ihrer Box „Auf einer Seite zeigen“, einer Spalte „Gezeigt auf“ und im Tab.
- **Einstellungen → OwnPremises → Wunschliste**: Übersicht aller Listen, „Käufe zurücksetzen“ je Liste, Währungssymbol (`baukasten_wishlist_currency`), Ratenbegrenzung.

## Deinstallation

`uninstall.php` löscht beide Optionen sowie jede Liste und jeden Wunsch (mit ihren Meta-Daten, also jeder Meldung). Bilder bleiben in der Mediathek.

## Tests

`tests/integration/WishlistTest.php`.

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

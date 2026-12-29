# OwnPremises Addon: Form Privacy

**Deutsch** · [English](README.en.md)

Contact Form 7 und Flamingo ohne Datenlecks: Formular-Dateien nur dort, wo ein Formular ist, keine IP-Adresse, kein Adressbuch, eine Aufbewahrungsfrist, ein Exporter und Spam-Schutz ohne Dritte.

Ein Addon für [OwnPremises - Privacy and Business Tools](../ownpremises).

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Benötigt PHP | 8.1 |
| Benötigt Plugins | `ownpremises`, `contact-form-7` |
| Arbeitet zusammen mit | Flamingo (optional) |
| Einstellungs-Tab | Position 20 |
| Lizenz | GPLv2 oder neuer |

## Warum Flamingo bleibt

Flamingo wird behalten und eingehegt, nicht ersetzt. Contact Form 7 schreibt selbst hinein (`wpcf7_flamingo_submit()` an `wpcf7_submit`) und pflegt diesen Code; jede Lücke schließt sich mit Filtern, die beide ohnehin anbieten, bevor die Daten existieren; und ein Ersatz müsste Liste, Detailansicht, Suche, Spam-Behandlung, Export und Löschfunktion neu bauen, ohne etwas zu gewinnen. Das ist neu zu bewerten, wenn Flamingo nicht mehr gepflegt wird, wenn `wpcf7_flamingo_*` oder `flamingo_add_*` verschwinden oder wenn eine Anforderung sein Datenmodell sprengt (etwa verschlüsselte Speicherung).

## Was es tut

| | Klasse | Hooks |
|---|---|---|
| F1 Dateien nur, wo ein Formular ist | `Assets` | `wpcf7_load_js`, `wpcf7_load_css` → false; `wpcf7_shortcode_callback`; `wp_enqueue_scripts` bei 20 |
| F2 Keine IP-Adresse | `Remote_Ip` | `wpcf7_remote_ip_addr` → `''` |
| F3 Kein Adressbuch | `Address_Book` | `flamingo_add_contact` leert die Adresse; `flamingo_map_meta_cap` bildet `flamingo_edit_contact(s)` auf `do_not_allow` ab |
| F4 Weniger Metadaten | `Submissions` | `wpcf7_flamingo_inbound_message_parameters` bei 20; `wpcf7_flamingo_submit_if` |
| F5 Aufbewahrungsfrist | `Retention` | täglich `ownpremises/form_privacy/purge` |
| F6 Aufräumen | `Cleanup`, `CLI` | Schaltfläche im Tab, `wp ownpremises form-privacy clean` |
| F7 Exporter | `Exporter` | `wp_privacy_personal_data_exporters` |
| F8 Text für die Datenschutzerklärung | `Policy_Text` | `wp_add_privacy_policy_content()` an `admin_init` |
| F9 Honeypot und Ausfüllzeit | `Honeypot` | `wpcf7_form_elements`, `wpcf7_form_hidden_fields`, `wpcf7_spam` bei 8 |
| F10 Einstellungen | `Settings_Tab` | `ownpremises/register_addons` |

Filter werden bedingungslos registriert; nur Aufrufe in Flamingo sind mit `class_exists()` abgesichert.

### F1: wann das Formular bekannt ist

Contact Form 7 registriert seine Handles an `wp_enqueue_scripts` (Priorität 10). Ein Block-Theme wie Twenty Twenty-Five rendert das ganze Template vor `wp_head`, sodass sein `wpcf7_shortcode_callback` *vor* den Handles feuert und ein Einreihen dort stillschweigend ignoriert würde. `Assets::on_form()` merkt sich deshalb nur, und `match_assets_to_page()` reiht an `wp_enqueue_scripts` bei 20 ein. Ein Formular, das später auftaucht – ein klassisches Theme rendert nach dem Head –, wird auf der Stelle eingereiht und im Footer gedruckt. Klassische Themes werden außerdem vorab geprüft: `has_shortcode()` / `has_block( 'contact-form-7/contact-form-selector' )` am gerade angezeigten Eintrag.

Auf einer Seite ohne Formular werden `cloudflare-turnstile`, `google-recaptcha` und `wpcf7-recaptcha` ausgereiht. `wpcf7_load_js` deckt diese nicht ab.

`Assets::manages_cf7_assets()` ist die Schnittstelle für Business Cards, das das Ausreihen dann diesem Plugin überlässt, und `ownpremises/form_privacy/page_has_form` lässt ein Plugin, das ein Formular aus einem eigenen Template druckt – wieder Business Cards –, das mitteilen.

### F3: das Menü

Ist `flamingo_edit_contacts` untersagt, entfernt WordPress das Untermenü Adressbuch, und der Hauptpunkt „Flamingo“ führt zu den eingegangenen Nachrichten, dem ersten Untermenü, das der Benutzer öffnen darf (`wp-admin/includes/menu.php`). Ein direktes Öffnen von `admin.php?page=flamingo` endet in der „nicht erlaubt“-Meldung des Kerns. Kontakte zu löschen bleibt erlaubt, weil Flamingos eigene Löschfunktion `flamingo_delete_contact` prüft.

### F4: die Positivliste

Die speziellen Mail-Tags von Contact Form 7, ohne Unterstrich: `serial_number`, `remote_ip`, `user_agent`, `url`, `date`, `time`, `post_id`, `post_name`, `post_title`, `post_url`, `post_author`, `post_author_email`, `site_title`, `site_description`, `site_url`, `site_admin_email`, `user_login`, `user_email`, `user_display_name`. Standard: `date`, `time`, `url`, `post_id`, `post_title`. `akismet` und `recaptcha` werden geleert, und der Turnstile-Eintrag, den Contact Form 7 bei Priorität 10 ergänzt, steht nicht auf der Liste.

### F5: welche Nachrichten

`flamingo_inbound` mit `post_status` `publish`, `flamingo-spam` und `trash` – ausdrücklich genannt, weil `any` den Spam-Status überspringt, der mit `exclude_from_search` registriert ist. `date_query` auf `post_date_gmt`. Stapel von 100, `wp_delete_post( $id, true )` (die Felder liegen in `_field_*`, `_fields` und `post_content`, und nur das Löschen des Beitrags entfernt alle drei), etwa 20 Sekunden je Durchlauf.

### F9: die Prüfungen

`_op_hp` ist ein echtes Textfeld, per CSS außerhalb des Bildschirms, `tabindex="-1"`, `autocomplete="off"`, `aria-hidden` am Umschlag, beschriftet mit „Leave this field empty“. `_op_ts` ist `{time}.{wp_hash( time . '|' . form_id )}`, ohne Höchstalter, damit zwischengespeicherte Seiten und offen gelassene Tabs weiter funktionieren. `wpcf7_spam` bei 8 – vor den eigenen Prüfungen von Contact Form 7 bei 9 und 10 – protokolliert `honeypot`, `timestamp missing`, `timestamp invalid` oder `too fast` über `add_spam_log()`. Contact Form 7 lässt Felder, die mit einem Unterstrich beginnen, aus den gesendeten Daten heraus, sodass keines der beiden Felder in einer Mail oder in Flamingo erscheint.

## Einstellungen

Option `ownpremises_form_privacy_settings`:

| Schlüssel | Typ | Standard |
|---|---|---|
| `assets_on_demand` | bool | `true` |
| `strip_ip` | bool | `true` |
| `store_submissions` | bool | `true` |
| `store_spam` | bool | `false` |
| `meta_whitelist` | string[] | `date`, `time`, `url`, `post_id`, `post_title` |
| `retention_days` | int | `90` |
| `honeypot` | bool | `true` |
| `min_fill_seconds` | int | `3` |

## Bekannte Lücken

- Spam, den ein Mensch abschickt, wird nicht erkannt; dafür gibt es Dienste wie Turnstile, um den Preis eines Dritten.
- Die Aufbewahrungsfrist hängt von WP-Cron ab. Ohne Server-Cronjob läuft sie, wenn die Website das nächste Mal einen Besucher hat.
- `uninstall.php` entfernt nur die Option und das Cron-Ereignis. Die Nachrichten von Flamingo gehören Flamingo.

## Entwicklung

```bash
composer install
composer lint
```

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

# Login Legal Pages

**Deutsch** · [English](README.en.md)

Datenschutzerklärung, Nutzungsbedingungen und Impressum unter dem Login-Formular; kein WordPress-Kopf auf dem Bildschirm; eine Login-Adresse, die Menschen lesen können.

Teil von [OwnPremises - Privacy and Business Tools](../../README.md), in `features/login-legal-pages/`. Bis zum Zusammenschluss war es das eigene Plugin `ownpremises-login-legal-pages`; Namensraum, Optionen und Hooks sind unverändert.

## Was es tut

**Rechtliche Links unter dem Formular.** Datenschutzerklärung, Nutzungsbedingungen und Impressum, in dieser Reihenfolge, über den Filter `the_privacy_policy_link` gerendert, sodass sie in dem Umschlag landen, den der Kern ohnehin unter dem Formular druckt, statt in einem zweiten Block am Seitenende. Jeder Link ist nach der Seite benannt, die er öffnet, sodass eine Bedingungsseite namens „Haftungsausschluss“ genau so heißt; eine Seite ohne Titel fällt auf den allgemeinen Namen zurück. Eine Seite, die nicht existiert oder nicht veröffentlicht ist, wird weggelassen – ein toter Link auf dem Login-Bildschirm ist das Erste, was jeder Benutzer der Website sieht.

**Eine Karte.** Der Kern druckt das Formular, seine Login-Navigation (`<p id="nav">`, der Link „Passwort vergessen?“) und die rechtlichen Links als drei getrennte Geschwister in der Spalte `#login`. Sie werden als eine einzige Karte gestaltet: weißes Formular oben, darunter ein abgesetzter Fuß in `#f6f7f7` mit Trennlinie und 8 px runden Ecken. Kein Eingriff ins DOM und kein JavaScript – drei gestapelte Blöcke mit den richtigen Rändern sind eine Karte. Jeder Block wird um ein Pixel nach oben gezogen, damit sein eigener Hintergrund den Rand darüber überdeckt, weil CSS ohne `:has()` keinen Selektor für „ein Element, auf das ein anderes folgt“ hat.

Die Spalte behält die 320 px des Kerns. Alle vier Links erhalten dieselbe Behandlung – Farbe und Größe des Kerns für „Passwort vergessen?“ –, und die Zeile der rechtlichen Links bricht um, wenn die Beschriftungen nicht passen, mit dem Trennzeichen am nachfolgenden Eintrag, sodass eine umgebrochene Zeile mit einem senkrechten Strich endet statt mit einem zu beginnen.

**Kein WordPress-Kopf.** `login_header()` druckt `<h1 role="presentation" class="wp-login-logo">` und `login_footer()` druckt `<p id="backtoblog">`. Beides hängt an keinem Filter, also werden beide per CSS verborgen, auf `#login` beschränkt, damit das `<h1 class="screen-reader-text">` des Kerns darüber erhalten bleibt. Ihr Text wird vorher über `login_headertext` und `login_site_html_link` geleert, sodass überhaupt keine WordPress-Kennzeichnung ins Markup gelangt.

**Eine Adresse wie `/login/` statt `/wp-login.php`.** Aus, bis ein Administrator eine einträgt, weil `/login/` schon einer Seite oder einem anderen Plugin gehören kann; `Settings_Tab::is_slug_taken()` lehnt eine Adresse ab, die Inhalte, eine Datei oder eine Rewrite-Regel schon verwenden. Rewrite-Regeln lösen immer zu `index.php` auf und können deshalb nicht auf eine Datei zeigen. Stattdessen wird die Anfrage übernommen: `$pagenow` wird an `plugins_loaded` korrigiert, und `wp-login.php` wird an `wp_loaded` eingebunden – dem letzten Hook vor dem Parsen der Abfrage und demselben Punkt im Bootstrap, den `wp-login.php` von selbst erreicht. Jede Login-URL wird über den Filter `site_url` für die Schemata `login` und `login_post` umgeschrieben, woher `wp_login_url()`, `wp_logout_url()`, `wp_lostpassword_url()`, `wp_registration_url()` und jede Formular-Aktion kommen.

`wp-login.php` funktioniert weiter und leitet um. **Die Adresse ist keine Sicherheitsfunktion** – nichts wird dadurch blockiert, und niemand kann dadurch ausgesperrt werden. Die Ratenbegrenzung unten ist eine.

Ein angenehmer Nebeneffekt: `wp_redirect_admin_locations()` von WordPress schickt `/login/`, `/dashboard/` und `/admin/` an `wp_login_url()`, das dieses Plugin schon umgeschrieben hat – diese Abkürzungen funktionieren also, welchen Slug du auch wählst.

## Ratenbegrenzung

`Rate_Limit` zählt fehlgeschlagene Anmeldungen je IP-Adresse und weist jeden Versuch von einer gesperrten Adresse ab, auch mit dem richtigen Passwort. Es registriert sich beim Einbinden, neben `Login_URL`.

| Teil | Hook | Verhalten |
|---|---|---|
| Zählen | `wp_login_failed`, `application_password_failed_authentication` | Transient `ownpremises_login_rl_<hash>`, Fenster ab dem letzten Fehlversuch |
| Sperren | `authenticate` mit Priorität 100 | `WP_Error` mit Status 429, solange gesperrt. 100, weil `wp_authenticate_username_password()` bei 20 einen früheren Fehler ignoriert und den Benutzer zurückgibt, wenn das Passwort stimmt |
| Anwendungspasswörter sperren | `wp_authenticate_application_password_errors` | sie werden durch direkten Aufruf der Funktion geprüft, an `authenticate` vorbei |
| Zurücksetzen | `wp_login` | der Fehlerzähler der Adresse entfällt; die Zahl der Verstöße bleibt |
| Passwort-Zurücksetzungen | `lostpassword_post` | drei je Adresse und Stunde |

Fünf Fehlversuche innerhalb von fünfzehn Minuten sperren die Adresse für fünfzehn Minuten; jede weitere Sperre innerhalb von 24 Stunden verdoppelt das, bis zu einem Tag (`ownpremises_login_lock_<hash>`, `ownpremises_login_strikes_<hash>`). Schwelle, Fenster und erste Sperre sind Einstellungen, in `ownpremises_login_rate_limit`.

- Nur je Adresse, nie je Benutzername, sonst könnte jeder den Administrator aussperren, indem er dessen Namen eintippt.
- Die Meldung ist dieselbe, ob der Benutzername existiert oder nicht.
- Die Adresse ist `REMOTE_ADDR`. Hinter einem Reverse Proxy, den du kontrollierst, darf `ownpremises/login/client_ip` die weitergeleitete zurückgeben – vertraue nie `X-Forwarded-For` von irgendwem. Der Tab warnt, wenn eine Anfrage weitergeleitet wurde und weder Webserver noch Filter die Besucheradresse liefern. Die Begrenzungen des Consent-Endpunkts, von Two-Factor Approval, New Tab Page und Wishlist nutzen dieselbe Adresse.
- Die Adresse wird mit `wp_hash()` gehasht und ist immer nur Teil eines Transient-Namens; abgelaufene Transients entfernt die tägliche Bereinigung des Kerns.
- Kein `sleep()`: Es würde einen PHP-FPM-Worker blockieren.
- **Two Factor 0.16.0** löst `wp_login_failed` bei einem falschen Code des zweiten Faktors aus (`Two_Factor_Core::_login_form_validate_2fa()` und `_login_form_revalidate_2fa()`), sodass falsche Codes zum selben Limit zählen – zusätzlich zur eigenen Verzögerung je Benutzer von Two Factor.

Besuche von `wp-login.php` ohne etwas Gesendetes durchlaufen weiterhin die Authentifizierungskette; ein leerer Benutzername und ein leeres Passwort werden unberührt durchgereicht.

## Einstellungen

**Einstellungen → OwnPremises → Login & Rechtliches**: Seite für die Nutzungsbedingungen, Seite fürs Impressum, Login-Slug und die Ratenbegrenzung. Die Datenschutzerklärung bleibt dort, wo WordPress sie hält, unter Einstellungen → Datenschutz, und der Tab verlinkt dorthin.

Der Tab warnt, wenn eine gewählte Seite für abgemeldete Besucher nicht erreichbar ist – er fragt Content Visibility – und wenn eine veröffentlichte Seite den Login-Slug schon verwendet.

## Filter

| Filter | Zweck |
|---|---|
| `ownpremises/login_legal_pages/login_slug` | Der Pfad, auf dem der Login-Bildschirm antwortet |
| `ownpremises/login_legal_pages/links` | Die zusammengestellte Liste der rechtlichen Links |
| `ownpremises/login_legal_pages/terms_url` | Die URL der Nutzungsbedingungen |
| `ownpremises/login_legal_pages/imprint_url` | Die URL des Impressums |
| `ownpremises/login_legal_pages/page_is_public` | Ob eine gewählte Seite anonym erreichbar ist |
| `ownpremises/login/client_ip` | Die Adresse, gegen die die Ratenbegrenzung zählt |

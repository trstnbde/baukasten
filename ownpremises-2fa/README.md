# OwnPremises Addon: Two-Factor Approval

**Deutsch** · [English](README.en.md)

Ein zweiter Faktor, der einen anderen Browser fragt, statt einen Code zu verlangen.

Melde dich auf dem Handy an, und der Desktop, auf dem du schon angemeldet bist, zeigt eine Bestätigung in der Admin-Leiste. „Ja“ schließt die Anmeldung ab, „Nein“ bricht sie ab.

Benötigt [OwnPremises - Privacy and Business Tools](https://github.com/trstnbde/ownpremises) und das Plugin [Two Factor](https://wordpress.org/plugins/two-factor/).

## Wie alles zusammenpasst

Zwei voneinander unabhängige Einhängepunkte:

- **Two Factor** – `OwnPremises_Two_Factor_Approve` registriert sich am Filter `two_factor_providers` und erscheint im Profil jedes Benutzers als eine weitere Methode. Die Klasse hat bewusst keinen Namensraum; der Grund steht in ihrem Docblock.
- **OwnPremises** – ein Einstellungs-Tab an Position 50, registriert an `ownpremises/register_addons`, für die Zeit- und Datenschutzeinstellungen.

Keines hängt vom anderen ab. Das Plugin lässt sich ohne eines der beiden Host-Plugins aktivieren und prüfen und sagt, was fehlt.

## Entwurfsnotizen

**Herausforderungen liegen in einer eigenen Tabelle.** Ein Transient bietet kein Compare-and-Swap, sodass zwei Tabs, die gleichzeitig antworten, beide Erfolg hätten. Jeder Übergang ist hier ein einzelnes `UPDATE ... WHERE status = <alt>`, und die Zahl der betroffenen Zeilen entscheidet, wer gewonnen hat.

**Die Challenge-ID ist ein Inhaber-Token.** Die wartende Login-Seite ist noch nicht angemeldet und kann eine Abfrage deshalb nicht auf dem üblichen Weg beglaubigen. Sie hält 256 Bit aus `random_bytes()`, und die Tabelle speichert nur den SHA-256-Hash. Der Login-Nonce von Two Factor wäre die naheliegende Alternative gewesen, aber `verify_login_nonce()` löscht den Nonce, wenn die Prüfung scheitert – ein abfragbarer Endpunkt darauf gäbe jedem, der eine Benutzer-ID erraten kann, ein Mittel, fremde Anmeldungen zu beenden.

**Der Status-Endpunkt gibt ein einziges Wort zurück.** Keinen Benutzernamen, keine Adresse, keinen Browser. Alles, was eine Person vor der Antwort wissen muss, steht am angemeldeten Endpunkt, den die Admin-Leiste benutzt.

**Eine Sitzung kann sich nicht selbst bestätigen.** Die Neubestätigung von Two Factor läuft, während man schon angemeldet ist; ohne Sitzungsbindung könnte ein Benutzer seine eigene Challenge im Nachbar-Tab freigeben. Jede Challenge merkt sich den Hash der Sitzung, in der sie ausgelöst wurde, und diese Sitzung wird beim Lesen und beim Schreiben herausgefiltert.

**Das Formular wird nie automatisch abgeschickt, außer bei einer Freigabe.** Two Factor zählt jeden abgelehnten Versuch, bremst das Konto exponentiell aus und setzt nach dreißig das Passwort zurück. Ein vergessener Tab, der nach Ablauf erneut versucht, käme von selbst dorthin.

**Zwei Abfragegeschwindigkeiten.** Der Heartbeat läuft für jeden angemeldeten Benutzer ohnehin und kostet ein zusätzliches Feld; die Abfrage im Sekundentakt startet erst, wenn der Heartbeat meldet, dass etwas wartet, und endet, sobald geantwortet wurde.

## Einstellungen

Einstellungen → OwnPremises → Zwei-Faktor. Jeder Wert hat auch einen Filter: `ownpremises/2fa/expiry`, `ownpremises/2fa/poll_interval`, `ownpremises/2fa/rate_limit`, `ownpremises/2fa/rate_window`, `ownpremises/2fa/show_context`.

Bei jeder Entscheidung wird eine Action ausgelöst: `ownpremises/2fa/approved` und `ownpremises/2fa/denied`, beide mit der Benutzer-ID.

## Vorsicht beim Umbenennen

`OwnPremises_Two_Factor_Approve` ist nicht nur ein Klassenname. Two Factor schreibt ihn in die Benutzer-Meta, in die Sitzungs-Meta und in seine websiteweite Erlaubnisliste; die Klasse in einer späteren Version umzubenennen ist also eine Datenmigration, keine Umbenennung.

## Entwicklung

```
composer install
composer lint
```

Ein installierbares ZIP baust du im Repository-Wurzelverzeichnis:

```
php bin/build.php ownpremises-2fa
```

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

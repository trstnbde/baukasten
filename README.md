# OwnPremises

**Deutsch** · [English](README.en.md)

Datenschutz- und Business-Werkzeuge für WordPress, die auf dem eigenen Server laufen. Das Plugin **OwnPremises - Privacy and Business Tools** übernimmt den Datenschutz; Addons bringen Werkzeuge für die Arbeit mit der Website, etwa digitale Visitenkarten oder eine eigene Domain je Seite. Dazu gibt es ein Block-Theme.

Bis Dezember 2026 hieß das Projekt *Baukasten*. Seit Version 1.1.0 heißt alles `ownpremises`, auch die gespeicherten Daten; ein Update zieht sie einmalig um, siehe [Umstieg von älteren Versionen](#umstieg-von-älteren-versionen).

In diesem Repository liegen sechs Plugins und ein Theme, jedes mit eigenem Release. Sie werden gemeinsam entwickelt, weil sie Konventionen, Werkzeuge und eine Einstellungsseite teilen.

| Verzeichnis | Plugin | Tab | Was es tut |
|---|---|---|---|
| [`ownpremises`](ownpremises) | OwnPremises - Privacy and Business Tools | 10, 30, 40 | Der Kern mit drei eingebauten Funktionen: **Content Visibility** (ein Schalter öffentlich/privat für alle Inhalte), **Login Legal Pages** (rechtliche Links auf einem aufgeräumten Login-Bildschirm mit Rate-Limit) und die **Consent Blocking Engine** (Drittanbieter bleiben bis zur Einwilligung blockiert, ein prüfbares Log, Härtung der Website). Ein Bildschirm mit Tabs unter *Einstellungen → OwnPremises*. |
| [`ownpremises-multi-domain`](ownpremises-multi-domain) | OwnPremises Addon: Multi-Domain Landingpage | 60 | Gibt einer Seite ihre eigene Domain, sodass eine Installation unter jeder Domain eine andere Startseite ausliefert. |
| [`ownpremises-business-cards`](ownpremises-business-cards) | OwnPremises Addon: Business Cards | 70 | Eine digitale Visitenkarte unter einem eigenen kurzen Link, für das Handy gebaut und vom Theme abgekoppelt, mit vCard-Download, QR-Code und einem Kontaktformular, das an die Inhaberin oder den Inhaber der Karte geht. |
| [`ownpremises-2fa`](ownpremises-2fa) | OwnPremises Addon: Two-Factor Approval | 50 | Ein zweiter Faktor, bei dem eine andere, bereits angemeldete Sitzung die Anmeldung über ihre Adminleiste bestätigt. Braucht neben dem Kern das Plugin Two Factor. |
| [`ownpremises-form-privacy`](ownpremises-form-privacy) | OwnPremises Addon: Form Privacy | 20 | Contact Form 7 und Flamingo ohne Datenlecks: Dateien nur dort, wo ein Formular ist, keine IP-Adresse, kein Adressbuch, eine Löschfrist, ein Exporter und Spamschutz ohne Drittanbieter. |
| [`ownpremises-new-tab`](ownpremises-new-tab) | OwnPremises Addon: New Tab Page | 80 | Macht eine Seite zur Startseite des Browsers: Suche mit wählbarer Suchmaschine, Favoritenleiste, ein Gruß, der die Feiertage kennt, und ein Hintergrund aus der Mediathek oder, nach Einwilligung, von Unsplash. Wird in einem eigenen Tab gewählt. |

### Ausgelagert

Zwei frühere Addons sind seit 1.1.0 eigenständige Plugins mit eigenem Repository, weil sie weder Datenschutz- noch Business-Werkzeuge sind:

- [Wunschliste – Wishlists for Occasions](https://github.com/trstnbde/wunschliste), früher „Wishlist“
- [wp-Artifact-Editor](https://github.com/trstnbde/wp-artifact-editor), früher „Artifact Editor“, nur auf GitHub
### Theme

| Verzeichnis | Theme | Version | Was es tut |
|---|---|---|---|
| [`ownpremises-tt5-fork`](ownpremises-tt5-fork) | OwnPremises Theme: TT5 Fork | 1.1.0 | Ein eigenständiger Fork von Twenty Twenty-Five 1.5 mit drei Designsystemen als Stile: **Organic** (Standard), **Modernist** und **Nocturne**, dazu **Noto Sans** und **Noto Serif** als Schrift-Presets. Alle Schriften sind enthalten, das Theme sendet also keine Anfragen an Dritte. Einzelheiten in [`docs/theme/TT5-FORK.md`](docs/theme/TT5-FORK.md) (Englisch). |

Alles ist auf Englisch geschrieben und bringt eine vollständige deutsche Übersetzung (`de_DE`) mit.

## Warum die Aufteilung so ist

Der Kern bestand aus vier Plugins, bis die drei, die allein nicht laufen konnten, in ihn aufgenommen wurden: Wer eines will, will alle. Sie behalten ihre eigenen Verzeichnisse unter `ownpremises/features/`.

Die Addons bleiben getrennt, weil sie in unterschiedlichen Kombinationen gebraucht werden, von anderen Plugins abhängen (Contact Form 7, Two Factor) und in eigenem Rhythmus aktualisiert werden. Das kostet normalerweise verstreute Einstellungsseiten, deshalb sammelt der Kern sie: Ein Addon registriert einen Tab, der Kern zeigt ihn an.

Das Theme ist von den Plugins unabhängig: Es funktioniert ohne sie, und sie funktionieren mit jedem Theme. Zuerst war es ein Child-Theme von Twenty Twenty-Five. Als Fork braucht es kein Parent-Theme und trägt die drei Designsysteme nebeneinander, ausgewählt unter *Design → Editor → Stile*.

Der Kern wurde am 20. Dezember 2026 bei WordPress.org eingereicht und wird nach der ersten Prüfung vom 25. Dezember überarbeitet; die Addons folgen nacheinander, weil das Verzeichnis je Autor nur ein Plugin gleichzeitig prüft. Bis dahin installierst du alles aus den [Releases](https://github.com/trstnbde/ownpremises/releases); die Plugins tragen keinen `Update URI` und holen sich keine Updates von anderswo – ein neues ZIP wird einfach über das alte installiert.

Ein Addon ist ein gewöhnliches Plugin. Es deklariert `Requires Plugins: ownpremises` und ruft `OwnPremises\Addons::register()` in der Action `ownpremises/register_addons` auf. Nichts wird geerbt, nichts implementiert, und ein Addon, das den Aufruf mit `class_exists()` absichert, funktioniert auch ohne den Kern weiter.

Ein Addon kann in diesem Header auch andere Plugins nennen und sich unabhängig davon in sie einhängen: Business Cards braucht Contact Form 7, Two-Factor Approval das Plugin Two Factor. Der OwnPremises-Tab und die fremde Integration bleiben getrennt.

Neu hier? Anfangen mit [`docs/DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md). Etwas ausliefern? [`docs/RELEASING.md`](docs/RELEASING.md). Die Dokumentation unter `docs/` ist auf Englisch.

## Releases

Ein Tag, ein ZIP, ein GitHub-Release je Plugin oder Theme:

| Tag | ZIP |
|---|---|
| `ownpremises-1.1.0` | `ownpremises-1.1.0.zip` |
| `ownpremises-multi-domain-1.1.0` | `ownpremises-multi-domain-1.1.0.zip` |
| `ownpremises-business-cards-1.1.0` | `ownpremises-business-cards-1.1.0.zip` |
| `ownpremises-2fa-1.1.0` | `ownpremises-2fa-1.1.0.zip` |
| `ownpremises-form-privacy-1.1.0` | `ownpremises-form-privacy-1.1.0.zip` |
| `ownpremises-new-tab-1.1.0` | `ownpremises-new-tab-1.1.0.zip` |
| `ownpremises-tt5-fork-1.1.0` | `ownpremises-tt5-fork-1.1.0.zip` |

Ältere Releases (bis 1.0.x) tragen noch die früheren Namen `baukasten-*`.

Plugins: *Plugins → Neues Plugin hinzufügen → Plugin hochladen*. Theme: *Design → Themes → Theme hinzufügen → Theme hochladen*.

### Umstieg von älteren Versionen

1. Sicherung von Datenbank und `wp-content` anlegen.
2. Den Kern `ownpremises-1.1.0.zip` über die vorhandene Fassung installieren. Beim nächsten Aufruf zieht er einmalig alle gespeicherten Daten der Familie auf die neuen Namen um: Einstellungen, Tabellen, Sichtbarkeit, Visitenkarten, geplante Aufgaben, Capability, Cookie und die Daten des Themes. Ein noch aktives Plugin unter dem früheren Namen (`baukasten`, `baukasten-<addon>`) wird abgeschaltet.
3. Die Addons ebenso über ihre Fassung installieren.
4. Das Theme `ownpremises-tt5-fork-1.1.0.zip` installieren. Ist der Kern aktiv und war das frühere Theme `baukasten-tt5-fork` aktiv, wechselt die Website von selbst; Anpassungen und Änderungen im Website-Editor ziehen mit.
5. Wunschliste und wp-Artifact-Editor aus ihren eigenen Repositorys installieren; sie ziehen ihre Daten selbst um.
6. Alte Ordner (`baukasten*`) per FTP oder SSH entfernen, **nicht über den Plugins-Bildschirm**: Die Deinstallation eines alten Plugins würde Daten löschen. Der Kern verhindert das, solange er aktiv ist.
## Entwicklung

Jedes Plugin hat sein eigenes `composer.json` und `phpcs.xml.dist`:

```bash
cd ownpremises          # oder eines der anderen Plugins
composer install
composer lint
```

Aus dem Wurzelverzeichnis des Repositorys:

```bash
php -d extension=zip bin/build.php --all                 # build/<slug>-<version>.zip für jedes Plugin und das Theme
php -d extension=zip bin/build.php ownpremises-tt5-fork    # nur eines
php -d extension=gd  bin/make-assets.php ownpremises     # Icon und Banner für das Verzeichnis
```

Die CI führt PHPCS je Plugin aus, `php -l` über alles mit PHP 8.0 bis 8.4 und Integrationstests gegen die WordPress-Testsuite in `wp-env` (`tests/`).

## Dokumentation

- [`docs/DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md) – wie die Teile zusammenpassen, die Konventionen und die Fallen
- [`docs/RELEASING.md`](docs/RELEASING.md) – Tags, Releases und der einmalige Slug-Schritt für eine spätere Einreichung bei WordPress.org
- [`docs/theme/TT5-FORK.md`](docs/theme/TT5-FORK.md) – das Theme: Token-Mapping für Organic, Modernist und Nocturne, Kontrast, Grenzen
- [`docs/WORDPRESS-ORG-COMPLIANCE.md`](docs/WORDPRESS-ORG-COMPLIANCE.md) – Bereitschaft für das Plugin-Verzeichnis, Richtlinie für Richtlinie 
- [`docs/briefings/`](docs/briefings) – die Briefings hinter Form Privacy und der Änderungsrunde 2026-09
- [`docs/acceptance/`](docs/acceptance) – Abnahmeprotokolle von der Live-Website

## KI-Offenlegung

**Teilweise KI-verändert (Partially AI-Modified).**

Teile dieses Repositorys wurden mit KI-Unterstützung geschrieben oder geändert, auf Grundlage von Code, den Menschen geschrieben haben, und nach Vorgaben, die Menschen formuliert haben. Jede Änderung wurde vor dem Commit geprüft und getestet.

Die Kennzeichnung folgt den [EU-Symbolen zur Kennzeichnung KI-generierter Inhalte](https://digital-strategy.ec.europa.eu/en/policies/eu-icons-labelling-ai-generated-content) der Europäischen Kommission. Sie unterscheiden drei Stufen: *Basic*, *Fully AI-Generated* und *Partially AI-Modified*. Die letzte gilt für bereits bestehende, von Menschen erstellte Inhalte, die teilweise mit KI verändert wurden. Die Symbole selbst dürfen ohne Namensnennung verwendet werden.

## Lizenz

GPLv2 oder später. Siehe die Datei `LICENSE` im Wurzelverzeichnis und in jedem Plugin. Das Theme basiert auf Twenty Twenty-Five (GPLv2 oder später, WordPress.org und Mitwirkende); seine Schriften stehen unter der SIL Open Font License 1.1.

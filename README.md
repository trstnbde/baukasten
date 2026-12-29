# OwnPremises

**Deutsch** · [English](README.en.md)

Datenschutz- und Business-Werkzeuge für WordPress, die auf dem eigenen Server laufen. Das Plugin **OwnPremises - Privacy and Business Tools** übernimmt den Datenschutz; Addons bringen Werkzeuge für die Arbeit mit der Website, etwa digitale Visitenkarten oder eine eigene Domain je Seite. Dazu gibt es ein Block-Theme.

Bis Dezember 2026 hieß das Projekt *Baukasten*. Namespaces, Optionen, Tabellen, Hooks und REST-Routen heißen weiter `baukasten`, damit bestehende Websites ihre Daten behalten; siehe [Umstieg von Baukasten](#umstieg-von-baukasten).

In diesem Repository liegen acht Plugins und ein Theme, jedes mit eigenem Release. Sie werden gemeinsam entwickelt, weil sie Konventionen, Werkzeuge und eine Einstellungsseite teilen.

| Verzeichnis | Plugin | Tab | Was es tut |
|---|---|---|---|
| [`ownpremises`](ownpremises) | OwnPremises - Privacy and Business Tools | 10, 30, 40 | Der Kern mit drei eingebauten Funktionen: **Content Visibility** (ein Schalter öffentlich/privat für alle Inhalte), **Login Legal Pages** (rechtliche Links auf einem aufgeräumten Login-Bildschirm mit Rate-Limit) und die **Consent Blocking Engine** (Drittanbieter bleiben bis zur Einwilligung blockiert, ein prüfbares Log, Härtung der Website). Ein Bildschirm mit Tabs unter *Einstellungen → OwnPremises*. |
| [`ownpremises-multi-domain`](ownpremises-multi-domain) | OwnPremises Addon: Multi-Domain Landingpage | 60 | Gibt einer Seite ihre eigene Domain, sodass eine Installation unter jeder Domain eine andere Startseite ausliefert. |
| [`ownpremises-business-cards`](ownpremises-business-cards) | OwnPremises Addon: Business Cards | 70 | Eine digitale Visitenkarte unter einem eigenen kurzen Link, für das Handy gebaut und vom Theme abgekoppelt, mit vCard-Download, QR-Code und einem Kontaktformular, das an die Inhaberin oder den Inhaber der Karte geht. |
| [`ownpremises-2fa`](ownpremises-2fa) | OwnPremises Addon: Two-Factor Approval | 50 | Ein zweiter Faktor, bei dem eine andere, bereits angemeldete Sitzung die Anmeldung über ihre Adminleiste bestätigt. Braucht neben dem Kern das Plugin Two Factor. |
| [`ownpremises-form-privacy`](ownpremises-form-privacy) | OwnPremises Addon: Form Privacy | 20 | Contact Form 7 und Flamingo ohne Datenlecks: Dateien nur dort, wo ein Formular ist, keine IP-Adresse, kein Adressbuch, eine Löschfrist, ein Exporter und Spamschutz ohne Drittanbieter. |
| [`ownpremises-new-tab`](ownpremises-new-tab) | OwnPremises Addon: New Tab Page | 80 | Macht eine Seite zur Startseite des Browsers: Suche mit wählbarer Suchmaschine, Favoritenleiste, ein Gruß, der die Feiertage kennt, und ein Hintergrund aus der Mediathek oder, nach Einwilligung, von Unsplash. Wird in einem eigenen Tab gewählt. |

### Zur Abspaltung vorgemerkt

Wishlist und Artifact Editor passen nicht zu Datenschutz- und Business-Werkzeugen und ziehen später in ein eigenes Repository um. Bis dahin liegen sie hier, brauchen den Kern `ownpremises` und behalten ihre Slugs `baukasten-*`, damit sie nicht zweimal umbenannt werden. Was die Trennung verlangt, steht im [`DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md#marked-for-a-repository-of-their-own).

| Verzeichnis | Plugin | Tab | Was es tut |
|---|---|---|---|
| [`baukasten-wishlist`](baukasten-wishlist) | Baukasten Addon: Wishlist | 90 | Wunschlisten für Geburtstage und andere Anlässe: Wünsche mit Bild, Menge, Preis, Priorität und Shop-Link, per Block oder Shortcode in einer beliebigen Seite oder einem Beitrag, wo Gäste sortieren, filtern und anonym markieren, was sie gekauft haben. |
| [`baukasten-artifact-editor`](baukasten-artifact-editor) | Baukasten Addon: Artifact Editor | 100 | Veröffentlicht KI-Artefakte als HTML oder Markdown, jedes unter einer Adresse aus sechs zufälligen Wörtern: HTML unverändert, ohne Theme und in einer Sandbox, Markdown als Leseseite in Noto Serif. Geschrieben in einem Frontend-Editor mit Verzeichnisbaum auf einer passwortgeschützten Seite. |

### Theme

| Verzeichnis | Theme | Version | Was es tut |
|---|---|---|---|
| [`baukasten-tt5-fork`](baukasten-tt5-fork) | Baukasten Theme: TT5 Fork | 1.0.0 | Ein eigenständiger Fork von Twenty Twenty-Five 1.5 mit drei Designsystemen als Stile: **Organic** (Standard), **Modernist** und **Nocturne**, dazu **Noto Sans** und **Noto Serif** als Schrift-Presets. Alle Schriften sind enthalten, das Theme sendet also keine Anfragen an Dritte. Einzelheiten in [`docs/theme/TT5-FORK.md`](docs/theme/TT5-FORK.md) (Englisch). |

Alles ist auf Englisch geschrieben und bringt eine vollständige deutsche Übersetzung (`de_DE`) mit.

## Warum die Aufteilung so ist

Der Kern bestand aus vier Plugins, bis die drei, die allein nicht laufen konnten, in ihn aufgenommen wurden: Wer eines will, will alle. Sie behalten ihre eigenen Verzeichnisse unter `ownpremises/features/`, ihre Namespaces, Optionen und Hooks.

Die Addons bleiben getrennt, weil sie in unterschiedlichen Kombinationen gebraucht werden, von anderen Plugins abhängen (Contact Form 7, Two Factor) und in eigenem Rhythmus aktualisiert werden. Das kostet normalerweise verstreute Einstellungsseiten, deshalb sammelt der Kern sie: Ein Addon registriert einen Tab, der Kern zeigt ihn an.

Das Theme ist von den Plugins unabhängig: Es funktioniert ohne sie, und sie funktionieren mit jedem Theme. Zuerst war es ein Child-Theme von Twenty Twenty-Five. Als Fork braucht es kein Parent-Theme und trägt die drei Designsysteme nebeneinander, ausgewählt unter *Design → Editor → Stile*.

Der Kern wurde am 20. Dezember 2026 bei WordPress.org eingereicht und wird nach der ersten Prüfung vom 25. Dezember überarbeitet; die Addons folgen nacheinander, weil das Verzeichnis je Autor nur ein Plugin gleichzeitig prüft (Wishlist und Artifact Editor gehören nicht dazu). Bis dahin installierst du alles aus den [Releases](https://github.com/trstnbde/ownpremises/releases); die Plugins tragen keinen `Update URI` und holen sich keine Updates von anderswo – ein neues ZIP wird einfach über das alte installiert.

Ein Addon ist ein gewöhnliches Plugin. Es deklariert `Requires Plugins: ownpremises` und ruft `Baukasten\Addons::register()` in der Action `baukasten/register_addons` auf. Nichts wird geerbt, nichts implementiert, und ein Addon, das den Aufruf mit `class_exists()` absichert, funktioniert auch ohne den Kern weiter.

Ein Addon kann in diesem Header auch andere Plugins nennen und sich unabhängig davon in sie einhängen: Business Cards braucht Contact Form 7, Two-Factor Approval das Plugin Two Factor. Der OwnPremises-Tab und die fremde Integration bleiben getrennt.

Neu hier? Anfangen mit [`docs/DEVELOPER-GUIDE.md`](docs/DEVELOPER-GUIDE.md). Etwas ausliefern? [`docs/RELEASING.md`](docs/RELEASING.md). Die Dokumentation unter `docs/` ist auf Englisch.

## Releases

Ein Tag, ein ZIP, ein GitHub-Release je Plugin oder Theme:

| Tag | ZIP |
|---|---|
| `ownpremises-1.0.0` | `ownpremises-1.0.0.zip` |
| `ownpremises-multi-domain-1.0.0` | `ownpremises-multi-domain-1.0.0.zip` |
| `ownpremises-business-cards-1.0.0` | `ownpremises-business-cards-1.0.0.zip` |
| `ownpremises-2fa-1.0.0` | `ownpremises-2fa-1.0.0.zip` |
| `ownpremises-form-privacy-1.0.0` | `ownpremises-form-privacy-1.0.0.zip` |
| `ownpremises-new-tab-1.0.0` | `ownpremises-new-tab-1.0.0.zip` |
| `baukasten-wishlist-1.0.1` | `baukasten-wishlist-1.0.1.zip` |
| `baukasten-artifact-editor-1.0.1` | `baukasten-artifact-editor-1.0.1.zip` |
| `baukasten-tt5-fork-1.0.0` | `baukasten-tt5-fork-1.0.0.zip` |

Plugins: *Plugins → Neues Plugin hinzufügen → Plugin hochladen*. Theme: *Design → Themes → Theme hinzufügen → Theme hochladen*.

### Umstieg von Baukasten

1. Sicherung von Datenbank und `wp-content` anlegen.
2. `ownpremises-<version>.zip` hochladen und aktivieren, während das alte Plugin noch aktiv ist. Der nächste Aufruf im Adminbereich schaltet „Baukasten - Privacy Toolkit“ ab; Einstellungen, Sichtbarkeit und Einwilligungsprotokoll bleiben.
3. Mit jedem Addon genauso verfahren. Danach Wishlist und Artifact Editor ab Version 1.0.1 über die alte Fassung installieren.
4. Die alten Ordner `baukasten*` der ersetzten Plugins per FTP oder SSH entfernen. **Nicht über den Plugins-Bildschirm löschen**, solange OwnPremises nicht aktiv ist: Die Deinstallation des alten Plugins löscht dieselben Daten. Ist OwnPremises aktiv, verhindert es das.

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
php -d extension=zip bin/build.php baukasten-tt5-fork    # nur eines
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

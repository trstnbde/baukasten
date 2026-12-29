# OwnPremises - Privacy and Business Tools

**Deutsch** · [English](README.en.md)

Der Datenschutz-Kern von OwnPremises: einwilligungsbasiertes Blockieren von Dritten mit prüfbarem Protokoll, Absicherung der Website, ein Schalter öffentlich/privat für alle Inhalte und rechtliche Links auf einem aufgeräumten, ratenbegrenzten Login-Bildschirm. Alles wird unter *Einstellungen → OwnPremises* eingerichtet, und eigenständige Addons, darunter die Business-Werkzeuge, fügen demselben Bildschirm eigene Tabs hinzu.

[![Lint](https://github.com/trstnbde/ownpremises/actions/workflows/lint.yml/badge.svg)](https://github.com/trstnbde/ownpremises/actions/workflows/lint.yml)

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Getestet bis | 7.2 |
| Benötigt PHP | 8.1 |
| Lizenz | GPLv2 oder neuer |

## Was eingebaut ist

| Funktion | Tab | Was sie tut |
|---|---|---|
| [Content Visibility](features/content-visibility/README.md) | 40 | Ein Schalter öffentlich/privat an jedem Beitrag, jeder Seite und jedem öffentlichen eigenen Beitragstyp. Privater Inhalt ist nur für angemeldete Benutzer lesbar, unabhängig von der Rolle. |
| [Login Legal Pages](features/login-legal-pages/README.md) | 30 | Auswahl der Seiten für Nutzungsbedingungen und Impressum, alle drei rechtlichen Links auf dem Login-Bildschirm, eine optionale Login-Adresse wie `/login/` und eine Ratenbegrenzung für fehlgeschlagene Anmeldungen. |
| [Consent Blocking Engine](features/consent-blocking-engine/README.md) | 10 | Blockiert nicht notwendige Skripte, Stile, Einbettungen, Resource Hints, Gravatar und Emoji, bis der Besucher einwilligt, führt ein prüfbares Einwilligungsprotokoll und bietet Maßnahmen zur Absicherung der Website, die nichts ändern, bis du sie einschaltest. |

Die drei Funktionen sind immer aktiv, aber jede Maßnahme, die die Website als Ganzes verändern würde (die Login-Adresse, XML-RPC, die REST-Benutzerliste, Autorenarchive und mehr), ist aus, bis ein Administrator sie einschaltet. Sie waren getrennte Plugins, bis sie in dieses zusammengeführt wurden: Wer das Toolkit will, will alles davon, und drei Plugins, die ohne ein viertes nicht laufen konnten, waren vier Dinge zu installieren und aktuell zu halten für eine Entscheidung. Jede liegt weiterhin in einem eigenen Verzeichnis unter `features/` mit eigenem Namensraum, eigenen Optionen und Hooks, sodass sich an den Daten einer Website nichts geändert hat.

`includes/class-features.php` lädt sie und behandelt eine Website, die noch eines der alten Plugins hat: WordPress lädt `baukasten-consent-blocking-engine/…` vor `ownpremises/ownpremises.php`, sodass die Funktion bei einem noch aktiven alten Plugin für diese Anfrage übersprungen wird, statt jede Klasse doppelt zu deklarieren. Die nächste Admin-Anfrage deaktiviert das alte Plugin still und bittet darum, seinen Ordner von Hand zu entfernen – **nie über den Bildschirm Plugins**, weil die eigene `uninstall.php` des alten Plugins die Daten löschen würde, die die Funktion jetzt nutzt. Die Option `baukasten_structure` hält fest, dass die Funktionen installiert wurden; sie ersetzt eine Versionserhöhung, die der Zusammenschluss nicht bekam.

## Die Addons

Getrennte Plugins, die `Requires Plugins: ownpremises` angeben und einen Tab hinzufügen:

| Plugin | Tab | Was es tut |
|---|---|---|
| [`ownpremises-form-privacy`](../ownpremises-form-privacy) | 20 | Contact Form 7 und Flamingo ohne Datenlecks. |
| [`ownpremises-2fa`](../ownpremises-2fa) | 50 | Ein zweiter Faktor, der von einer anderen angemeldeten Sitzung freigegeben wird. |
| [`ownpremises-multi-domain`](../ownpremises-multi-domain) | 60 | Eine Domain je Seite. |
| [`ownpremises-business-cards`](../ownpremises-business-cards) | 70 | Eine digitale Visitenkarte unter einem eigenen kurzen Link. |
| [`ownpremises-new-tab`](../ownpremises-new-tab) | 80 | Eine Seite, die als Startseite des Browsers arbeitet. |
| [`baukasten-wishlist`](../baukasten-wishlist) | 90 | Wunschlisten, bei denen Gäste anonym markieren, was sie gekauft haben. |
| [`baukasten-artifact-editor`](../baukasten-artifact-editor) | 100 | KI-Artefakte als HTML oder Markdown veröffentlicht (nur auf GitHub, nicht auf WordPress.org). |

## Was der Kern bereitstellt

- **Einen Einstellungsbildschirm mit Tabs** unter *Einstellungen → OwnPremises*. Ein Tab je Funktion und je aktivem Addon, dazu eine Übersicht, die die eingebauten Funktionen und jedes Addon auflistet, das es gibt – aktiv, installiert, aber ausgeschaltet oder gar nicht installiert. Sie ist aufgebaut wie der Plugin-Bildschirm: Addons werden dort einzeln oder gemeinsam aktiviert, deaktiviert und gelöscht, und die fehlenden sind ausgegraut und verlinken auf GitHub. Installieren von dort aus folgt, sobald alle im Plugin-Verzeichnis stehen. Deaktiviere ein Addon, und sein Tab verschwindet mit ihm.
- **Einen fest eingetragenen Katalog** in `includes/class-catalog.php`. Er ist es, der der Übersicht erlaubt, ein Addon zu nennen, das die Website nicht hat. Ein Addon in die Familie aufzunehmen heißt, dort eine Zeile zu ergänzen; zur Laufzeit wird nichts aus dem Plugin-Verzeichnis geholt.
- **Die Fähigkeit `manage_baukasten`**, bei der Aktivierung an Administratoren vergeben. Nicht an `manage_options` gebunden, sodass sie delegiert werden kann. Addons können zusätzlich eine Fähigkeit verlangen, die zu ihren Daten passt.
- **`Baukasten\Admin`-Helfer**, die Addons für ihre eigenen Formulare nutzen: `page_url()`, `add_notice()` und `redirect_to_tab()`.

## Installation

Lade `ownpremises-<version>.zip` von den [Releases](https://github.com/trstnbde/ownpremises/releases) herunter und lade es unter *Plugins → Installieren → Plugin hochladen* hoch. Updates kommen wie bei jedem Plugin, das nicht auf WordPress.org liegt: das neue ZIP herunterladen und über das alte installieren.

Das Plugin bringt seinen eigenen Autoloader mit und läuft ohne `composer install`. Composer wird nur für die Prüfwerkzeuge gebraucht.

## Ein Addon schreiben

Ein Addon ist ein gewöhnliches WordPress-Plugin. Zwei Dinge machen es zu einem OwnPremises-Addon.

**1. Die Abhängigkeit angeben**, im Plugin-Header, damit WordPress die Aktivierung ohne den Kern verweigert:

```
Requires Plugins: ownpremises
```

**2. Einen Tab registrieren**, an `baukasten/register_addons`:

```php
add_action( 'baukasten/register_addons', static function (): void {
	Baukasten\Addons::register( array(
		'id'          => 'my-addon',                       // Tab-Slug
		'title'       => __( 'My Addon', 'my-addon' ),     // Tab-Beschriftung
		'plugin_file' => MY_ADDON_FILE,                    // für Version und Beschreibung
		'capability'  => 'manage_options',                 // optional, schränkt den Zugriff ein
		'position'    => 20,                               // optional, Sortierung
		'render'      => 'my_addon_render_tab',            // gibt den Tab aus
	) );
} );
```

Nichts wird vererbt, und nichts ist zu implementieren. Sichere den Aufruf mit `class_exists( 'Baukasten\Addons' )` ab, und das Addon läuft auch bei fehlendem Kern-Plugin – es hat dann nur keinen Ort für seine Einstellungen.

### Das Formular eines Tabs speichern

Tabs werden innerhalb der Seite des Kerns gerendert, senden also an `admin-post.php` und kommen mit einer Meldung zurück:

```php
add_action( 'admin_post_my_addon_save', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'my-addon' ), 403 );
	}

	check_admin_referer( 'my_addon_save' );

	// … bereinigen und speichern …

	Baukasten\Admin::redirect_to_tab( 'my-addon', 'success', __( 'Settings saved.', 'my-addon' ) );
} );
```

## Hooks

| Hook | Art | Wird ausgelöst |
|---|---|---|
| `baukasten/register_addons` | Action | einmal je Anfrage, an `init` mit Priorität 20, wenn der Kern die Addons einsammelt, die einen Tab wollen |

Die Funktionen haben viele weitere; siehe ihre READMEs.

## Entwicklung

```bash
composer install
composer lint       # PHPCS mit den WordPress Coding Standards
composer lint:fix   # PHPCBF
```

Vom Repository-Wurzelverzeichnis aus verpackt `php -d extension=zip bin/build.php --all` jedes Plugin nach `build/`.

Klassendateien folgen der Dateibenennung von WordPress (`includes/class-addons.php` für `Baukasten\Addons`) und werden vom mitgelieferten Autoloader in `includes/class-autoloader.php` aufgelöst. Composer bildet sie mit einer Classmap ab statt mit PSR-4, weil PSR-4 andere Dateinamen verlangen würde.

## Mitmachen

Issues und Pull Requests sind willkommen. Bitte führe vor einem Pull Request `composer lint` aus und halte Code und Kommentare auf Englisch.

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

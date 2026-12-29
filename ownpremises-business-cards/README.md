# OwnPremises Addon: Business Cards

**Deutsch** · [English](README.en.md)

Eine digitale Visitenkarte unter einem eigenen kurzen Link, für das Handy gebaut und vom Theme gelöst.

Ein Addon für [OwnPremises - Privacy and Business Tools](../ownpremises).

| | |
|---|---|
| Benötigt WordPress | 6.5 |
| Benötigt PHP | 8.1 |
| Benötigt Plugin | `ownpremises` |
| Lizenz | GPLv2 oder neuer |

## Was eine Karte ist

Ein Beitrag vom Typ `ownpremises_card` mit etwa fünfzig optionalen Meta-Feldern, ohne Inhalt, ohne Editor und mit einem eigenen Template. Sie wird unter `/{base}/{slug}` ausgeliefert; die Basis ist standardmäßig `card`, der Slug besteht aus acht zufälligen Zeichen.

## Die drei Designs

Modernist, Industry und Nocturne sind **ein Layout in drei Oberflächen**, nicht drei Layouts. Sie unterscheiden sich in Schrift, Palette, Abständen, Radien, in der Behandlung eines Fotos, darin, ob ein Abschnitt als gerahmte Platte gezeichnet wird, und ob das Design hell oder dunkel beginnt. Nichts davon ist Struktur; deshalb gibt es ein `templates/layouts/card.php` und eine Tabelle in `Skins` statt dreier fast gleicher Template-Dateien, die auseinandergelaufen wären.

Eine Oberfläche ist `assets/css/skins/<id>.css`: `@font-face`-Blöcke, ihre zwei Paletten, ihre Tokens und die wenigen Regeln, die ihr eigen sind. `assets/css/card.css` ist das Skelett und für jede Karte einer Website byte-identisch, sodass ein Besucher, der zwei Karten unterschiedlicher Designs öffnet, es einmal lädt. Zwei Stylesheets, und eine Skin-Datei ist die Einheit, die eine Website abspaltet.

**Das `src` im `@font-face` einer Oberfläche ist relativ zum Stylesheet**, also `url("../../fonts/…")` – zwei Ebenen hoch, nicht eine.

## Hell und dunkel

Zwei unabhängige Achsen – welches Design und welcher seiner zwei Gründe – plus eine dritte Eingabe, nämlich der Ausgangspunkt des Designs selbst. CSS kann nicht nach dem Wert einer benutzerdefinierten Eigenschaft verzweigen; der Ausgangspunkt ist deshalb ein Attribut, das der Server schreibt.

Jede Oberfläche deklariert einen hellen und einen dunklen Grund als **benannte Paare** (`--opbc-light-*`, `--opbc-dark-*`) und weist sie nie zu. `card.css` besitzt die einzige Zuweisungsebene, fünf Regeln, deren Reihenfolge das ganze Design ist:

1. hell, für alle
2. der Ausgangspunkt des Designs, wenn er dunkel ist
3. die Karte, wenn sie auf hell oder dunkel festgelegt ist
4. die Systemeinstellung des Lesers, wenn die Karte ihr folgt und er den Schalter nicht angefasst hat
5. der Schalter

Nur vier Tokens kippen jemals – Hintergrund, Fläche, Text, Trennlinie –, was es bei fünf kurzen Regeln hält. Die Regeln 3 und 5 gibt es mit Absicht getrennt: 5 schreibt das blockierende Head-Snippet, und **3 sorgt dafür, dass eine festgelegte Karte auch ohne JavaScript funktioniert**. Ohne Regel 3 kommt eine auf dunkel festgelegte Karte auf einem hellen Handy hell heraus, und das einzige Symptom ist, dass sie falsch aussieht.

Ein Design, das dunkel beginnt, folgt dem System **nicht** zurück ins Helle. Dass Nocturne dunkel ist, ist eine Eigenschaft des Designs wie die Tinte eines Plakats; der Schalter ist für jeden da, der anderer Meinung ist, und er gewinnt in beide Richtungen.

Alle 54 Kombinationen – drei Designs × drei Karteneinstellungen × drei Schalterstände × zwei Systemeinstellungen – werden durch Auslesen des berechneten Hintergrunds geprüft, nicht nach Augenmaß.

## Passwortschutz

Die WordPress-Sichtbarkeit „Passwortgeschützt“ funktioniert bei einer Karte. Eine Karte rendert ihre Felder selbst, außerhalb des Themes, sodass der Inhaltsfilter des Kerns nie zum Zuge kommt; `Renderer::is_locked()` (`is_card_route() && post_password_required()`) übernimmt das:

- `templates/card-locked.php`: das Design der Karte (`card.css`, Oberfläche, hell/dunkel), eine Überschrift, das Passwortformular des Kerns mit seiner Fehlermeldung nach einem falschen Passwort und die rechtlichen Links. Nichts von der Karte: kein Name, kein Foto, keine Felder, kein QR-Code, kein Skript. Allgemeiner Titel, `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private`.
- `?action=vcf` und `?action=pkpass` liefern für eine gesperrte Karte keine Datei; die Anfrage fällt auf die Sperrseite durch.
- `Forms::refuse_locked_card()` lässt eine Contact-Form-7-Übermittlung scheitern, deren `_wpcf7_container_post` eine gesperrte Karte ist: keine Mail, kein Flamingo-Eintrag.
- Ein angemeldeter Benutzer, gleich welcher Rolle, kommt durch (Filter `post_password_required`, nur Karten). Karten sind außerhalb von Content Visibility, sodass *Privat* nicht gilt.

Das Formular sendet an `/login/?action=postpass`, das OwnPremises ratenbegrenzt. Der Kern setzt das Cookie `wp-postpass_…` für zehn Tage.

## Die Adresse

Der Slug wird einmal in `wp_insert_post_data` vergeben und nie umgeschrieben. Zwei Dinge machen das möglich:

`wp_unique_post_slug()` läuft **vor** der Anwendung von `wp_insert_post_data`, nicht danach, sodass der Wert, den der Filter zurückgibt, in die Datenbank gelangt – nichts weiter unten kann ein `-2` anhängen. Und weil immer ein nicht leerer `post_name` zurückkommt, greift der vom Titel abgeleitete Rückfall später in `wp_insert_post()` nie, was eine interne Bezeichnung wie „Vertrieb, Berlin“ aus der URL heraushält.

Das Alphabet ist kleingeschriebenes Base36, **nicht** Base62, und das ist keine Abkürzung. `WP_Query::parse_query()` schickt den gesuchten Namen durch `sanitize_title_for_query()`, das bedingungslos kleinschreibt; ein gespeichertes `Ab3Kf9Zq` würde als `ab3kf9zq` gesucht: Die Karte wäre ein 404, während die Admin-Liste einen Permalink direkt darauf zeigte. 36⁸ sind etwa 2,8 × 10¹², jedes Zeichen mit `random_int()` gezogen, damit es keine Modulo-Verzerrung gibt.

## Routing

Die Route ist die Permastruct des Beitragstyps selbst – `'rewrite' => array( 'slug' => $base, 'with_front' => false )` – statt eines eigenen `add_rewrite_rule()`. `get_permalink()` liest `WP_Rewrite::get_extra_permastruct()`, und nur `WP_Post_Type::add_rewrite_rules()` füllt sie; eine handgeschriebene Regel würde die schöne URL ausliefern, und `redirect_canonical()` würde sie dann auf `?ownpremises_card=…` zurückleiten, weil `get_permalink()` das weiter zurückgäbe.

Die Regeln werden bei der Aktivierung, bei der Deaktivierung und einmal bei der ersten Anfrage nach einer Änderung von Basis oder Plugin-Version neu geschrieben – ein Stempel in einer Option, bei `init` verglichen, sodass auch eine Basis erkannt wird, die per WP-CLI oder Migration geändert wurde.

Kartenadressen tragen nur dann einen abschließenden Schrägstrich, wenn ihn die Permalink-Struktur der Website hat. **Jede Karten-URL mit `get_permalink()` bauen**, nie durch Verkettung.

Mit einfachen Permalinks gibt es gar keine Permastruct, und Karten sind unter `?ownpremises_card=…` erreichbar; das Basisfeld auf dem Bildschirm Permalinks ist deaktiviert und sagt das.

## Das Theme lösen

`template_include` gibt `templates/card-view.php` zurück, ein vollständiges HTML-Dokument. `wp_head()` und `wp_footer()` laufen weiter, weil sich ein Kontaktformular und sein Captcha dort registrieren.

Das Theme zu entfernen braucht zwei Durchgänge, weil keiner allein genügt:

- **Per Callback.** Alles, was direkt in den Head druckt – Feed-Links, oEmbed- und REST-Erkennung, Emoji, `wp_enqueue_global_styles`, der Block-Template-Sprunglink. Der, der beißt: In einem Block-Theme hängt `wp_enqueue_global_styles()` `wp_custom_css_cb` selbst aus; entfernt man diese Funktion, hängt es niemand mehr aus, sodass das Customizer-CSS auf einer Karte landet, von der sonst nichts vom Theme übrig ist.
- **Per Warteschlange.** Ein später Durchgang über `wp_styles()->queue` und `wp_scripts()->queue` wirft eine feste Liste von Block-Handles des Kerns hinaus – `global-styles` und Verwandte sind mit `src === false` registriert und liefern ihre Nutzlast inline, sodass kein URL-Test sie findet – sowie alles, dessen `src` unter einem Theme-Wurzelverzeichnis liegt. **Alles andere bleibt mit Absicht**: Eine Karte kann ein Formular und ein Captcha von Plugins tragen, deren Handles nicht vorab bekannt sein können, und diese stillschweigend zu verlieren wäre schlimmer als ein verirrtes Stylesheet.

Bekannte Grenze: `wp_enqueue_block_support_styles()` hängt eine anonyme Closure an `wp_head`, die weder `remove_action` noch ein Dequeue erreicht. Sie feuert nur aus Block-Render-Callbacks, und das Karten-Template ruft nie `the_content()` oder `do_blocks()` auf – und darf damit nicht anfangen.

## Adressen und Nummern

E-Mail-Adressen und Telefonnummern laufen durch `Obfuscate`: Jedes Zeichen wird als `&#NN;` geschrieben, sodass der Klartext nie im Quelltext steht und die regulären Ausdrücke, die Adress-Sammler benutzen, leer zurückkommen.

Es ist eine Bremsschwelle, kein Schloss. Alles, was die Seite rendert, liest sie problemlos, und nichts auf einer öffentlichen Seite kann das verhindern; es hält das billige, massenhafte Ende auf. Es sind Entitäten statt eines JavaScript-Zusammenbaus, weil eine Visitenkarte ohne JavaScript funktionieren muss – der HTML-Parser dekodiert sie, sodass der Link funktioniert, der Text erscheint und Kopieren und Einfügen den echten Wert liefert. Es wird jedes Zeichen kodiert statt einer zufälligen Hälfte, wie es `antispambot()` des Kerns tut, sodass nichts mehr im String zu maskieren ist und kein „maskiert, außer wo nicht“ zu bedenken ist.

Die vCard wird nicht verschleiert: Sie ist eine Datei, die jemand herunterladen wollte, und ein Kontaktdatensatz voller Zeichenreferenzen wäre nutzlos.

## Wallet

**Apple.** Die Karte nennt einen Anhang; das Plugin liefert ihn aus. `upload_mimes` lässt eine `.pkpass` durch – mehr ist nicht nötig, weil der Kern sie als `application/zip` erkennt, was in seinen eigenen `$nonspecific_types` steht, und dieser Zweig verlangt nur, dass der Hauptteil des deklarierten Typs `application` ist. Die Route liest die Anhangs-ID von der gerade betrachteten Karte und von nirgendwo sonst, sodass ein Aufrufer eine Karte nennen, aber nie eine Datei; sie prüft dann den gespeicherten Medientyp und dass die Datei wirklich im Uploads-Baum liegt.

Sie wird ausgeliefert statt verlinkt, weil der Medientyp alles ist: iOS öffnet Wallet bei `application/vnd.apple.pkpass` und sonst nicht, und ein Webserver, der die Endung nie gesehen hat, sendet `application/octet-stream`. Die Datei bleibt unter ihrer Uploads-URL für jeden erreichbar, der sie errät – das kann das Plugin nicht beheben, ohne die Mediathek zu verlassen –, aber die Karte druckt diese Adresse nie.

**Google.** Es gibt keine Pass-Datei auszuliefern: Ein Google-Wallet-Pass existiert nur als signiertes JWT hinter `pay.google.com/gp/v/save/…`. Deshalb speichert die Karte das Token und baut die Adresse selbst. Die Bereinigung akzeptiert eine ganze Speicher-URL und nimmt das Token heraus und prüft die Form – drei base64url-Segmente mit lesbarem Header. **Die Signatur wird nicht geprüft**, weil dafür der öffentliche Schlüssel des Ausstellers nötig ist, und eine Prüfung, die nicht scheitern kann, ist schlechter als keine.

Die Schaltfläche ist die des Plugins, nicht Googles Asset. Das ist ein anderer Fall als bei den Netzwerk-Schaltflächen, die die Logos der Netzwerke tragen: Ein Netzwerk-Zeichen neben einem Link auf dein eigenes Profil ist die Nutzung, die die Richtlinien dieser Marken erlauben, während eine Wallet-Schaltfläche eigene Abzeichen-Regeln hat, denen ein schlichter Link nur halb folgen würde.

## Die vCard

`template_redirect`, unter `/{base}/{slug}?action=vcf`, abhängig vom eigenen Feld `enable_vcf` der Karte. `action` ist keine registrierte Query-Variable und wird deshalb direkt aus `$_GET` gelesen – `get_query_var( 'action' )` gibt hier einen leeren String zurück, wie auch immer die URL gebaut wurde. `?bkcard=vcf` wird als weniger allgemeiner Alias akzeptiert.

RFC 2426 ist an zwei Stellen unnachgiebig, beide werden behandelt statt erhofft. Textwerte maskieren `\`, `;`, `,` und Zeilenumbrüche in dieser Reihenfolge, während die Semikolons zwischen den Teilen von `N` und `ADR` Struktur sind und unmaskiert bleiben. Inhaltszeilen werden bei 75 **Oktetten** gefaltet, je UTF-8-Zeichen mit `preg_split( '//u' )` getrennt, sodass eine Faltung nie in eine Mehr-Byte-Folge fällt und keine Abhängigkeit von `ext-mbstring` entsteht.

Die Anrede bleibt mit Absicht aus `N` und `FN` heraus: Kontakt-Apps zeigen sie als Teil des Namens, und „Frau Dr. Änne …“ liest sich in einer Kontaktliste schlecht. Sie bleibt auf der HTML-Karte.

## Was dieses Plugin nicht kann

- **Einen Apple-Wallet-Pass signieren.** Dafür braucht es ein Apple-Zertifikat, das ein Plugin nicht halten kann. Baue den Pass anderswo und lade ihn hoch.
- **Eine Postadresse in ein richtiges `ADR` zerlegen.** Das Feld ist Freitext, und keine Heuristik zum Zerlegen in sieben Bestandteile stimmt für Deutschland, Österreich, die Schweiz, das Vereinigte Königreich und die USA zugleich. Die ganze Adresse kommt mit maskierten Zeilenumbrüchen in den Straßenteil, dazu ein passendes `LABEL`, wohin RFC 2426 eine ungeparste Darstellungsadresse legt. Fünf getrennte Adressfelder würden das beheben und wären ein besseres Datenmodell.
- **Ein Google-Wallet-Token signieren oder sagen, ob eines taugt.** Siehe oben.
- **Eine freie Basis garantieren.** `Settings::sanitize_base()` prüft Query-Variablen des Kerns, Rewrite-Basen, jeden Beitragstyp und jeden Taxonomie-Slug sowie Seiten und Beiträge der obersten Ebene. Es kann keine wörtliche Regel prüfen, die ein anderes Plugin über `add_rewrite_rule()` ergänzt hat – das sind reguläre Ausdrücke, keine Slugs. Das Feld sagt das.

## Zusammenleben mit den anderen Addons

**Login Legal Pages**, seit dem Zusammenschluss im Kern eingebaut, ist die einzige Quelle für Impressum, Datenschutzerklärung und Nutzungsbedingungen – die Felder je Karte werden gar nicht angeboten, weil ein Feld, das einen Wert speichert, den nichts liest, eine Falle ist. `Legal_Links` liest seine drei einzelnen Getter statt seines `get_links()`: Dieses wendet `ownpremises/login_legal_pages/links` an, dessen eigener Docblock sagt, dass es die Links *im Login-Fuß* filtert, und wer dort einen ergänzt, hat ihn nicht für jede Visitenkarte bestellt.

`Meta_Boxes::save()` überspringt die drei Seitenfelder, solange diese Box verborgen ist. Ohne das würde das Speichern irgendeines anderen Feldes „nichts gesendet“ als „geleert“ lesen und die rechtlichen Seiten der Website wegwerfen.

**Content Visibility** setzt jeden neuen Beitrag eines unterstützten Typs standardmäßig auf privat, was für eine Visitenkarte genau verkehrt ist: Der ganze Sinn ist ein Link, den man jemandem gibt, der nicht angemeldet ist. Karten werden über den dokumentierten Filter `ownpremises/content_visibility/post_types` aus der Liste genommen. Mit `ownpremises/business_cards/respect_content_visibility` bringst du sie zurück.

**Form Privacy** ist die Stelle, an der der Spam-Schutz herkommen soll: ein Honeypot und eine Mindest-Ausfüllzeit, ohne Dritte. Wenn es aktiv ist und die Dateien von Contact Form 7 steuert (`\OwnPremises\FormPrivacy\Assets::manages_cf7_assets()`), überlässt `match_assets_to_card()` ihm das Ausreihen auf Karten ohne Formular, und `card_has_form()` beantwortet seinen Filter `ownpremises/form_privacy/page_has_form`, sodass eine Karte mit Formular als Seite mit Formular zählt. Ohne Form Privacy bleibt das alte Ausreihen als Rückfall, Turnstile eingeschlossen.

**Consent Blocking Engine** behandelt jeden Host außer dem eigenen als Dritten, Cloudflare eingeschlossen, und schreibt ein Turnstile-Skript-Tag zu `type="text/plain"` um. Eine Karte bietet keine Möglichkeit zur Einwilligung, sodass ein durch Turnstile geschütztes Formular auf einer Karte nie ein Token erzeugen könnte und jede Übermittlung als Spam abgelegt würde, ohne dass etwas auf dem Bildschirm sagt, warum.

`Forms::defer_turnstile()` nimmt stattdessen Turnstile aus der Seite – nur relevant auf einer Website, die Turnstile-Schlüssel eingerichtet und damit einen Dritten eingeführt hat. Das Skript wird ausgereiht, und `assets/js/form.js` – von der Website ausgeliefert, sodass die Engine keinen Anlass hat, es anzufassen – lädt das Skript von Cloudflare im expliziten Modus, sobald der Besucher das Einwilligungsfeld `[acceptance email-consent]` ankreuzt (oder, falls es den Namen nicht gibt, das erste Zustimmungsfeld des Formulars). Die Engine schreibt keine Skripte um, die im Browser hinzugefügt werden. Vier Dinge in dieser Datei tragen:

- Eine Übermittlung mit nicht angekreuztem Feld geht unberührt durch: Contact Form 7 validiert, bevor es auf Spam prüft, sodass der Besucher erfährt, dass die Einwilligung fehlt, und Cloudflare nie gefragt wird;
- ein `submit`-Listener am Dokument in der Capture-Phase hält eine Übermittlung zurück, die vor dem Token eintrifft, und sendet sie mit `requestSubmit()` erneut, sobald eines da ist, weil Ankreuzen und Absenden dicht aufeinander folgen können;
- der `error-callback` gibt zurückgehaltene Formulare frei, statt die Schaltfläche tot zu lassen, sodass Contact Form 7 mit seiner eigenen Meldung antwortet;
- `wpcf7submit` setzt das Widget zurück, was Contact Form 7 normalerweise aus einem Inline-Skript tut, das an dem ausgereihten Handle hing.

Eine Karte ohne Kontaktformular wirft die Dateien von Contact Form 7 und Turnstile ganz hinaus und stellt damit überhaupt keine Anfrage an Dritte.

**Contact Form 7** füllt `_wpcf7_container_post` nur dann aus `get_the_ID()`, solange `in_the_loop()` wahr ist, und der Filter für versteckte Felder kann es nicht überschreiben (`+=`). Das Karten-Template ist keine Schleife, weshalb `Forms::render()` `in_the_loop` für die Dauer von `do_shortcode()` setzt. Das lässt `require_consent()` nur für Kartenübermittlungen gelten; vorher hing es an `wpcf7_validate` für jedes Formular der Website und ließ jedes Formular ohne Einwilligungsfeld scheitern. Es bedeutet auch, dass sich `[_post_title]` und `[_post_url]` in einer Mail auf die Karte beziehen.

Dieselbe ID entscheidet, wohin die Mail geht. `[_opbc_card_email]` löst zur `email` der Karte auf, sonst zur `email_2` – die Reihenfolge der E-Mail-Schaltfläche der Karte – und `[_opbc_card_title]` zu ihrem Titel. Die ID kommt vom Browser, sodass `Forms::verified_card()` nur eine veröffentlichte Karte akzeptiert, deren `cf7_form_id` das gesendete Formular ist und die Content Visibilitys `Frontend_Guard::is_blocked()` vor dem Absender nicht verbirgt – das heißt, Karten werden nicht von ihm verwaltet (Standard), oder die Karte ist öffentlich, oder der Absender ist angemeldet. Alles andere, oder eine Karte ohne Adresse, schickt die Mail an `get_bloginfo( 'admin_email' )`: Nichts bleibt unzugestellt, und eine gefälschte ID erreicht nur den Admin. Der Tag-Name endet auf `_email`, sodass die Konfigurationsprüfung von Contact Form 7 ihn im Empfängerfeld akzeptiert.

Die Mail wird von `[_site_title] <[_site_admin_email]>` gesendet. Contact Form 7 warnt, wenn diese Adresse nicht auf der Domain der Website liegt, und empfangende Server können die Mail dann ablehnen; unter Einstellungen, Allgemein eine Adresse der Domain zu setzen, ist Sache des Website-Betreibers.

Der Einwilligungssatz trägt die Platzhalter `/privacy` und `/terms`. Auf einer Karte tauscht `localise_consent_links()` sie gegen die Seiten der Karte aus; anderswo fasst es nur das eigene Formular des Plugins an, mit den Seiten der Website aus Login Legal Pages oder der Datenschutz-Einstellung des Kerns. Ein Platzhalter ohne Seite wird entlinkt, sodass kein Formular je auf ein nicht vorhandenes `/privacy` zeigt.

## Filter

| Filter | Zweck |
|---|---|
| `ownpremises/business_cards/base` | Das URL-Segment, unter dem Karten ausgeliefert werden. |
| `ownpremises/business_cards/card` | Die Felder einer Karte, nach dem Laden und vor dem Rendern. |
| `ownpremises/business_cards/template` | Das Template, mit dem eine Karte gerendert wird. |
| `ownpremises/business_cards/discourage_indexing` | `false`, um Karten in Sitemap und Suchergebnisse zu lassen. |
| `ownpremises/business_cards/respect_content_visibility` | `true`, damit Content Visibility Karten verwaltet. |
| `ownpremises/business_cards/skins` | Die Designs, in denen eine Karte gerendert werden kann. |
| `ownpremises/business_cards/legal_links` | Die drei Links am Fuß einer Karte. |

## Die Schnellaktionen sind keine Felder

Die vier Kacheln oben – Anrufen, E-Mail, WhatsApp, Website – sind die Kontaktdaten, die die Karte ohnehin trägt, hervorgehoben. Zwei Stellen für dieselbe Telefonnummer sind zwei Stellen, an denen sie veralten kann, und die vergessene ist immer die oben auf der Karte.

Die Reihenfolge ist: `phone`, sonst `mobile`, für Anrufen; `email`, sonst `email_2`, für E-Mail; `contact_website` für Website; und `mobile` für WhatsApp, weil WhatsApp ein Mobil-Dienst ist und es für einen Festnetzanschluss anzubieten eine Schaltfläche ergibt, die ins Leere geht.

## Code Dritter

Die Netzwerk-Logos in `includes/class-icons.php` sind eingebettete Pfaddaten. LinkedIn, GitHub, Mastodon, Facebook, Instagram, Threads und Discord stammen aus dem Social-Links-Block von WordPress (GPL); der Kern hat kein Xing und kein Signal, daher kommen diese beiden von [Simple Icons](https://simpleicons.org) (CC0 1.0). Simple Icons und Mastodon des Kerns zeichnen bis an den Rand der 24-Einheiten-Box, während die anderen Zeichen des Kerns Luft lassen; diese drei werden deshalb mit einer `viewBox` von `-2 -2 28 28` gerendert statt mit einem bearbeiteten Pfad.

`assets/js/lib/qrcode.js` ist [QR Code Generator for JavaScript](https://github.com/kazuhikoarase/qrcode-generator) 1.4.4 von Kazuhiko Arase, MIT, unverändert und unminifiziert.

`assets/fonts/` enthält neun woff2-Dateien unter der SIL Open Font Licence 1.1, auf Latin beschränkt – Archivo, Barlow, Barlow Condensed und Inter –, mit jedem Lizenztext daneben. Sie werden von der Website ausgeliefert und nie von einem Schriftdienst, und eine Karte lädt nur die zwei Schnitte, mit denen ihr Design zeichnet.

`docs/WORDPRESS-ORG-COMPLIANCE.md` hält beides fest.

## Entwicklung

```bash
composer install
composer lint
```

## Lizenz

GPLv2 oder neuer. Siehe [LICENSE](LICENSE).

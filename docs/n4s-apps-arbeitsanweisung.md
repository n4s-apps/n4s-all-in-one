# Arbeitsanweisung: n4s Apps (WordPress-Plugin)

Stand: 09.11.2026 · Plugin-Version 2.8.3
Gilt für jede Installation, auf der n4s Apps läuft (bisher netsensation.de, elco-systemloesungen.de, weitere folgen). Die maßgebliche Fassung liegt in diesem Repository (`docs/`). Seitenspezifisches (z. B. netsensation.de, ELCO) steht nicht hier, sondern in den Projekten der jeweiligen Seite.

**Name (23.12.2026):** Sichtbar heißt das Plugin seit 2.75.0 „n4s All in One“ (Funktion `n4s_apps_brand()`). In Beschreibungen stehen die Funktionen im Vordergrund (Sicherheit, Backup, SEO, Datenschutz …), die Module sind ein Teil davon. Die früheren Apps heißen „n4s Module“ (englisch „n4s Modules“, Menü: `n4s_apps_modules_label()`), aus App wird in allen Texten für Benutzer Modul (module); die schaltbaren Teile von WP-Customize heißen „Theme-Funktionen“. Technische Namen bleiben: Ordner und ZIP `n4s-apps`, Präfix `n4s_apps_`, `n4s_register_app()`, Shortcode `[n4s_app]`, Filter, REST `n4s-apps/v1`, Dateikopf `App Name:`, KI-Werkzeuge (`n4s_list_apps`, `n4s_set_theme_modules`), GitHub-Organisation. Der Dateikopf `Plugin Name: n4s Apps` muss bleiben, solange Seiten mit Plugin bis 2.73.1 laufen: Diese lehnen beim Update ein ZIP mit anderem Namen ab (`build.sh` prüft das).

## 1. Zweck
Rahmen-Plugin für eigene PHP-Apps. Jede App ist eine PHP-Datei, wird im Admin-Menü **n4s Apps** verwaltet und per Shortcode `[n4s_app name="..."]` auf einer Seite eingebunden.

## 2. Aufbau
```
wp-content/plugins/n4s-apps/        wird bei Plugin-Updates komplett ersetzt
├── n4s-apps.php                    Rahmen: Registry, Loader, Shortcode, Übersetzung n4s_t()
├── includes/admin.php              Verwaltungsbereich (Menü n4s, Tabs, Upload, Update, Löschen)
├── includes/security.php           Funktion Sicherheit (Anmeldeschutz, Härtung)
├── includes/tools.php              Funktionen Seite duplizieren und Mediendatei ersetzen
├── includes/login.php              Funktion Eigenes Login-Design
├── includes/snippets.php           Snippets: Shortcodes n4s_login, n4s_link, n4s_button, n4s_menue (immer geladen, Tab Snippets)
├── includes/colors.php             Farben des aktiven Themes (Login-Design und Snippets)
├── includes/appfiles.php           Prüfung und Dateikopf der Apps (immer geladen)
├── includes/catalog.php            App-Katalog: Updates, Installation, Signatur, Cron (immer geladen)
├── includes/trust.php              vertrauenswürdige öffentliche Signaturschlüssel
├── assets/icon.svg                 Icon in der WordPress-Aktualisierungsliste
├── includes/updater.php            Update über WordPress, Quelle GitHub-Releases
└── apps/hello.php                  mitgelieferte Beispiel-App

wp-content/n4s-apps-data/apps/      EIGENE Apps, überstehen Plugin-Updates
```
- `n4s_register_app( $slug, $render, $login = false )` registriert eine App. `$login = true` = nur für angemeldete Benutzer.
- Der Loader lädt erst mitgelieferte, dann eigene Apps. Eine Datei, die beim Laden einen schweren Fehler auslöst, wird automatisch deaktiviert.
- Unbekannte oder deaktivierte Apps zeigt der Shortcode nur Administratoren als Hinweis an.
- REST-Namespace aller Apps: `n4s-apps/v1`
- `n4s_t( 'Deutsch', 'English' )` liefert den Text passend zur Sprache (Benutzer im Admin, Website im Frontend; Deutsch bei `de_*`, sonst Englisch).

## 3. Verwaltungsbereich (Menü „All in One“ mit n4s-Logo, bis 2.75.0 „Plugin“)
- Menüeintrag „All in One“ (`n4s_apps_menu_label()`) mit n4s-Logo als Icon, Unterpunkte **Funktionen**, **Apps**, **Sicherheit**. Im Plugin sind dieselben drei Bereiche als Tabs dargestellt. Menü und alle Meldungen sind zweisprachig (DE/EN).
- **Tab Funktionen (ab 2.7.0):** Apps und Sicherheit einzeln ein-/ausschalten (Option `n4s_features`). Ausgeschaltet verschwinden Tab und Menüpunkt und die Funktion ist inaktiv (Apps: keine App geladen, Shortcodes leer; Sicherheit: Schutz aus, Einstellungen und Protokoll bleiben). Standard: Apps an; Sicherheit an, wenn die frühere Security-App schon lief, sonst aus. Hier steht auch das Plugin-Update.
- **Funktionen Seite duplizieren und Mediendatei ersetzen (ab 2.10.0):** im Tab Funktionen einzeln einschaltbar (Optionen `dup`, `mediareplace`, Standard aus). Seite duplizieren: Zeilenaktion „Duplizieren“ in der Seitenliste, Kopie als Entwurf mit Inhalt, Vorlage, Elternseite, Taxonomien und allen Metafeldern. Mediendatei ersetzen: Aktion „Datei ersetzen“ in der Mediathek; entweder Datei tauschen (Name und Adresse bleiben, gleicher Dateityp) oder mit neuem Dateinamen (Verweise in Seiteninhalten und nicht serialisierten Metafeldern werden angepasst, Bildgrößen neu erzeugt).
- **Funktion Eigenes Login-Design (ab 2.11.0):** im Tab Funktionen einschaltbar (Option `login`, Standard aus). Gestaltet wp-login.php per Inline-CSS neu (kein eigenes Formular, daher bleiben Anmeldeschutz, Zwei-Faktor-Plugins und Weiterleitungen funktionsfähig). Logo (ab 2.11.2): zuerst das Header-Logo des Themes (Neve `logo_logo`, Divi, Avada, Enfold, Blocksy), dann WordPress-Logo (`custom_logo`, `site_logo`), Elementor-Kit, Website-Icon, sonst Website-Name als Text. Farben: Neve (ab 2.11.1), theme.json/globale Stile, Divi, Elementor-Kit, Astra, GeneratePress, Customizer, sonst WordPress-Standard; Kontrast wird geprüft. Filter `n4s_login_colors` (bg, text, primary) und `n4s_login_logo` zum Überschreiben.
- **Tab Snippets (ab 2.12.0):** kleine Funktionen per Shortcode, einzeln aktivierbar (Option `n4s_snippets`, Standard aus; ausgeschaltet bleibt der Shortcode leer). Aktiv: der Tab zeigt den Shortcode (bei Link und Button mit Einstellhilfe), sonst nur die Beschreibung. Die Snippets bringen kein eigenes Design mit, sondern nutzen das Theme (wp_login_form, Block-Button-Klassen). `[n4s_login]` (Standard: nur Button, die Maske klappt per details/summary auf; Attribute anzeige="formular" für sofort sichtbar, text, titel, weiterleitung, angemeldet), `[n4s_link]` und `[n4s_button]` (url, text, neu, titel, klasse, stil; nur für angemeldete Besucher), `[n4s_menue]` (stil links/buttons/umrandet, ausrichtung, eintraege="Text|Adresse|neu; …"; Reihe aus Links oder Buttons, nur für Angemeldete). Button-Design: eigene Klasse `n4s-sbtn` mit Farben aus dem Theme (Neve-Variablen `--primarybtnbg`, sonst `n4s_login_colors()`); wp-block-button-Klassen werden nicht mehr genutzt, weil klassische Themes sie nicht gestalten. Jeder Shortcode hat eine Kopieren-Schaltfläche. Neue Snippets in `n4s_snippets_defs()` ergänzen.
- **Tab Sicherheit:** Anmeldeschutz (Sperren nach Fehlversuchen, Protokoll, Blacklist, IP-Quelle), Härtung (Benutzernamen verbergen, neutrale Login-Meldung, XML-RPC, Sicherheits-Header, Version verbergen), Optionen „Beiträge deaktivieren" und „Admin-Meldungen ausblenden" (ab 2.9.0, Standard aus: entfernt Meldungs-Hooks `admin_notices`, `all_admin_notices`, `user_admin_notices`, `network_admin_notices` von Plugins und Themes kurz vor der Ausgabe; Funktionen aus wp-admin, wp-includes, n4s und n4s-Apps bleiben; Ausnahmen per Filter `n4s_sec_keep_notice`; direkt in eine Plugin-Seite geschriebene Meldungen bleiben), Dashboard-Widget. Die Mail bei vielen abgelehnten Anmeldungen enthält eine Zusammenfassung der gesperrten IPs und der häufigsten Anmeldenamen der letzten 24 Stunden. Die frühere App `security.php` wird nicht mehr geladen (Optionen `n4s_lla_settings`/`n4s_lla_state` bleiben, nichts geht verloren); die Datei kann im Tab Apps gelöscht werden.
- Liste aller Apps: Name, Shortcode, Version, Datei, Quelle, Zugriff, Status, Änderungsdatum
- **Neu:** App-Datei hochladen (Name: Kleinbuchstaben, Ziffern, `-`, `_`, Endung `.php`; `index.php` ist reserviert). Ein Versionssuffix im Dateinamen (`_V2_1_2`) entfernt der Upload, installiert wird unter `slug.php`. Ein App-Name (Slug), der schon in einer anderen Datei registriert ist, wird abgelehnt.
- **Update:** Datei einer eigenen App ersetzen. Zuerst Abgleich installiert ↔ Update, dann Bestätigungsseite; erst danach wird geschrieben, die vorherige Version bleibt als `.bak`.
  - Anderer App-Name (Slug) im Update: Abbruch, nichts wird verändert.
  - Warnung (Häkchen nötig): abweichender Anzeigename oder Dateiname, gleiche oder ältere Version, Update ohne Version bei versionierter App.
  - Hinweis (kein Häkchen): ältere App ohne Version, dann wird nur der Name verglichen.
- **Update-Buttons:** Der Button „Update" einer App erscheint erst, wenn eine Datei ausgewählt wurde (gilt auch für „App hochladen" und das Plugin-ZIP). Gibt es ein Update aus dem Katalog, steht bei genau dieser App „Update verfügbar: x.y.z" mit Button „Aktualisieren".
- **App-Katalog (ab 2.8.0):** Abschnitt im Tab Apps. Apps mit Dateikopf `Update URI: https://n4s.one` werden stündlich geprüft („Updates jetzt prüfen" sofort). Je App lässt sich „Automatisch" einschalten (Standard aus). „Katalog laden" zeigt die Apps der Quelle, „Installieren" holt eine neue App. Die Quelle ist fest https://n4s.one (nicht einstellbar, nur per Konstante `N4S_APPS_CATALOG_SOURCE` änderbar); der Zugangsschlüssel für private Apps steht im selben Abschnitt. Installiert wird nur mit gültiger Signatur; ist in `includes/trust.php` kein Schlüssel hinterlegt, sind Katalog-Updates und -Installationen aus. Protokoll: `docs/n4s-katalog-protokoll.md`.
- **Tab-Erweiterung:** Apps können per Filter `n4s_apps_tabs` einen eigenen Tab und Menüpunkt einhängen (Schlüssel, `page`, `label`, `render`). Ab 2.83.0 zeigt das Plugin dort Modul-Updates selbst an (hinter der Version mit Button „Aktualisieren“, roter Hinweis im Menü „n4s Module“ und hinter dem Modul). Bedingung: `render` ist eine Funktion aus der Moduldatei, daran erkennt das Plugin das Modul.
- **Deaktivieren/Aktivieren:** für alle Apps, auch mitgelieferte
- **Löschen:** erst möglich, wenn die App deaktiviert ist (Button ausgegraut, serverseitig erzwungen). Gilt auch für mitgelieferte Apps; die kommen nach einem Plugin-Update deaktiviert zurück.
- **Plugin-Update über WordPress (ab 2.6.0):** Neue Versionen erscheinen wie bei jedem Plugin unter Plugins und Dashboard → Aktualisierungen (auch automatische Updates). Quelle: neueste Release im GitHub-Repository `n4s-apps/n4s-all-in-one` mit der Datei `n4s-apps-plugin.zip`. Im Tab Funktionen stehen die neueste Version, „Jetzt prüfen" und bei neuer Version der Button „Jetzt aktualisieren" (startet das normale WordPress-Update). Das Repository ist öffentlich, ein Token ist nicht nötig (ein Eingabefeld ist bewusst nicht vorhanden; kommt ggf. in n4s-plugin-admin). Das ZIP wird vor der Installation wie beim manuellen Update geprüft.
- **Plugin-Update manuell:** neues `n4s-apps-plugin.zip` hochladen, das Plugin ersetzt sich selbst und bleibt aktiv (Datei `n4s-apps-plugin.zip`; im ZIP nur der Ordner `n4s-apps/`, höchstens 5 MB). Es wird nur eine **höhere** Version installiert; gleiche oder ältere werden abgelehnt (Rollback nur über Plugins → Installieren).
- Prüfung vor dem Speichern, ohne Ausführung: PHP-Syntax, `n4s_register_app` mit festem App-Namen als Zeichenkette, `defined( 'ABSPATH' )`-Schutz vorhanden, höchstens 2048 KB
- Hochladen, Ersetzen, Löschen und Plugin-Update brauchen das Recht „Plugins installieren"; bei `DISALLOW_FILE_MODS` sind sie aus.
- Erscheint „Sicherheitsprüfung abgelaufen", Seite neu laden und Aktion wiederholen.

## 3a. Versionen und Versionsanzeige
Zwei getrennte Versionen, beide im Schema `Version: 1.2.0 by n4s` (kein Datum; „n4s" unsichtbar auf https://n4s.one verlinkt; klein und dezent):

- **Plugin-Version** (`N4S_APPS_VERSION`): oben hinter dem n4s-Logo auf allen Tabs im Admin-Bereich (ab 2.8.2, vorher unten rechts auf der Seite „Apps").
- **App-Version** (Dateikopf `Version:` der App): rechtsbündig als kleine Zeile unter jeder App. Der Shortcode hängt sie automatisch an (ab 2.5.1); Apps bauen sie nicht selbst ein. Ohne Version im Dateikopf keine Anzeige.
- Dateiname gelieferter Apps immer mit Version: `slug_V<Major>_<Minor>_<Patch>.php`, z. B. `waermepumpen_V2_1_2.php` für 2.1.2 (muss zum Dateikopf passen).

## 4. Neue App bauen (Ablauf)
1. Anforderungen klären: Zweck, wer darf sie nutzen, welche Daten.
2. Claude schreibt **eine einzelne App-Datei** (Vorlage unten), prüft sie mit `php -l` und liefert sie als Datei.
3. Benutzer lädt sie unter n4s Apps → „Neue App hinzufügen" hoch.
4. Claude legt per MCP eine **Entwurfsseite** mit `[n4s_app name="<slug>"]` an.
5. Claude prüft das Rendering per MCP. Ist ein Wartungsmodus aktiv, scheitert das; dann prüft der Benutzer die Vorschau als angemeldeter Admin.
6. Nach Freigabe veröffentlichen und ggf. ins Menü einhängen.

Änderung an einer vorhandenen App: neue Datei mit **gleichem App-Namen und höherer Version** über „Update" in der Liste hochladen und auf der Bestätigungsseite prüfen. Dateiname und Version beim Bauen immer mitliefern und die Version bei jeder Änderung erhöhen.

Vorlage:
```php
<?php
/**
 * App Name: Meine App
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'n4s-apps/v1', '/meine-app', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
		'callback'            => function () { return array( 'ok' => true ); },
	) );
} );

n4s_register_app( 'meine-app', function ( $atts ) {
	return '<div class="n4s-meine-app">' . esc_html( n4s_t( 'Hallo', 'Hello' ) ) . '</div>';
}, true );
```
Für JavaScript mit REST-Zugriff: Nonce per `wp_create_nonce( 'wp_rest' )` ins HTML schreiben und als Header `X-WP-Nonce` senden.

## 5. Regeln für Apps
- **Schutz vor Reverse-Engineering:** Berechnungen, Bewertungslogik, Schwellenwerte und Entscheidungsregeln nur serverseitig in PHP über einen REST-Endpunkt (`n4s-apps/v1`). Das Browser-JavaScript schickt nur Eingaben und zeigt das Ergebnis an; keine Formeln, Konstanten oder Zwischenwerte in JavaScript, `data-`-Attributen oder Inline-Skripten. Der Endpunkt prüft Rechte und Nonce und liefert nur das Ergebnis. Bei öffentlichen Apps Massenabfragen bremsen (Rate-Begrenzung per Transient je IP).
- **PDF-Export:** immer serverseitig in PHP (eigener kleiner Generator ohne Bibliothek, A4, Helvetica, WinAnsi-Kodierung; Vorlage siehe Apps `anfragequalitaet`, `waermepumpen`, `alion-wohnungsstation`, `frischwasserstation`), nie über `window.print()` oder ein Druckfenster. Eigener REST-Endpunkt `n4s-apps/v1/<slug>/pdf` mit Rate-Begrenzung (30 Aufrufe/Minute je IP, per Filter änderbar); Antwort `{filename, data}` (Base64), das JavaScript lädt per Blob herunter. Dateiname nur ASCII. Fußzeile mit Version und Seitenzahl.
- Apps, die über einen Katalog verteilt werden, tragen zusätzlich `Update URI: https://n4s.one` im Dateikopf (Opt-in; ohne diese Zeile gibt es keine Verbindung) und werden vor der Veröffentlichung mit `tools/n4s-sign.php` signiert.
- Jede App hat im Dateikopf `App Name:` und `Version:` (Schema `1.0.0`, bei jeder Änderung erhöhen); der App-Name (Slug) in `n4s_register_app()` steht als feste Zeichenkette und ändert sich nie, sonst greift der Update-Abgleich nicht.
- Alle sichtbaren Texte zweisprachig (Deutsch, Englisch) über `n4s_t()`; JavaScript-Texte als `data-`-Attribute übergeben.
- Datei beginnt nach dem Kopf mit `defined( 'ABSPATH' ) || exit;` (wird beim Upload geprüft) und kommt ohne weitere Dateien aus: CSS/JS inline per `wp_add_inline_*`.
- Funktionen, Klassen und Hooks mit Präfix `n4s_` bzw. `N4S_`; Dateiname = App-Slug; eine App pro Datei, klein halten.
- Eingaben mit `sanitize_*` bereinigen, Ausgaben mit `esc_*` maskieren, DOM-Ausgabe in JS über `textContent`.
- Schreibende REST-Endpunkte nie mit `__return_true`: Rechte prüfen und Nonce verwenden.
- Eigene Datenbanktabellen nur über `dbDelta` beim ersten Aufruf anlegen, Tabellenname mit `$wpdb->prefix`.
- Keine externen Schriften oder Skripte laden (DSGVO), keine seitenspezifischen IDs hart codieren.
- Vor größeren Änderungen ein Backup auslösen (UpdraftPlus).
- Autoptimize kann App-Skripte zusammenfassen oder verschieben: beim ersten Test prüfen.
- Block-Themes (ab 2.74.1): WordPress verändert dort Inline-Skripte und Anführungszeichen in der fertigen Seite (`wptexturize`). Das Plugin gibt Inline-Skripte aus dem Shortcode deshalb im Footer aus; Module mit Ausgabe ohne Shortcode rufen dafür `n4s_apps_inline_scripts( $html )` auf. In HTML-Attributen kein rohes `<` oder `>` (also `value="&gt;5"`). Module mit Block-Theme und klassischem Theme testen.

## 6. Alte Apps und Kompatibilität
- Die Schnittstelle (`n4s_register_app`, Shortcode `[n4s_app]`, Namespace `n4s-apps/v1`) ist seit 2.0.0 unverändert. Apps ab 2.0.x laufen ohne Anpassung, sofern sie den `ABSPATH`-Schutz enthalten (nötig für neue Uploads und Updates über das Menü).
- Ein Plugin-Update ab 2.4.0 macht **kein** App-Update nötig. Apps ohne Dateikopf funktionieren weiter, ihr Update zeigt nur einen Hinweis statt Versionsabgleich. Beim nächsten Update der App `App Name:`, `Version:` und `n4s_t()` ergänzen.
- Mitgelieferte App `hello` ist ab 2.4.0 versioniert (1.1.0) und zweisprachig.
- Mitgelieferte App `hello`: Beispiel mit öffentlichem REST-Endpunkt. Auf Produktivseiten im Menü deaktivieren und löschen.
- Reste des früheren Namens „ns" (`[ns_app]`, `ns_register_app`) gibt es nicht mehr.
- Wer Version 2.1.0 installiert hatte, hat noch die leere Tabelle `n4s_verwaltungen` und die Option `n4s_verw_db`; unschädlich, kann entfernt werden.

## 7. Updates des Plugins
1. Version erhöhen (zwei Stellen in `n4s-apps.php`), Änderungsprotokoll ergänzen, auf `main` bringen. Der GitHub-Workflow „Release" baut `n4s-apps-plugin.zip` und legt die Release `v<Version>` an (Notiz aus dem Änderungsprotokoll).
2. Die Seiten zeigen das Update innerhalb einer Stunde (WordPress-Prüfung, Release-Cache 6 Stunden) oder sofort nach „Jetzt prüfen" im Menü Apps; installiert wird über Plugins bzw. Dashboard → Aktualisierungen.
3. Alternativ weiterhin manuell: `n4s-apps-plugin.zip` (Ordner im ZIP bleibt `n4s-apps`, Version höher als die installierte) im Menü n4s Apps → „Manuell per ZIP" hochladen (oder über Plugins → Installieren → Hochladen).
4. Eigene Apps bleiben erhalten, mitgelieferte Apps werden mit dem Plugin ersetzt.
- Erstinstallation und Wechsel von Versionen unter 2.2.0 gehen nur über Plugins → Installieren → Hochladen.

## 8. Was Claude per MCP kann und nicht kann
- Kann: Seiten und Beiträge anlegen und ändern, Menüs, Medien, freigegebene Optionen, Vorschau-Links, Rendering prüfen, Seiten in den Papierkorb legen.
- Kann nicht: Plugins installieren, aktivieren oder deaktivieren, PHP- oder Server-Dateien schreiben, Apps hochladen, n4s.one direkt aufrufen (die Sandbox erreicht die Domain nicht; Rendern nur über die MCP-Prüfung der Seite).
- Kann zusätzlich über GitHub: Branches, Pull Requests und Merge auf Zuruf in `n4s-apps/n4s-all-in-one` und `n4s-apps/n4s-plugin-admin`, Releases und Workflow-Läufe ansehen.
- Die Seitenvorlage (`_wp_page_template`) ist per MCP geschützt und nicht änderbar. Die Vorlage „Hero" hat keinen Header und Footer. Neue Seiten deshalb per `wp_clone_post_as_draft` von einer Seite mit Standardvorlage anlegen und danach Titel und Inhalt ersetzen.
- Theme-Schreibrechte (Custom CSS) sind in Royal MCP gesperrt, solange „Allow AI to modify theme appearance" aus ist; CSS dann als Style-Block in die Seite legen.
- Solange ein Wartungsmodus aktiv ist, kann Claude Seiten nicht rendern und prüfen.

## 8a. Apps über den Katalog verteilen (erprobter Ablauf)
Getestet am 09.11.2026 mit der Test-App `n4s-test` (1.0.0 → 1.0.1), bis zum Update-Button auf netsensation.de. Betrieb der Admin-App: `docs/n4s-admin.md` im Repository n4s-plugin-admin, Protokoll: `docs/n4s-katalog-protokoll.md`.

**Einmalig eingerichtet:** Schlüsselpaar mit `tools/n4s-keygen.html` (Browser, ohne PHP), öffentlicher Schlüssel in `n4s-apps/includes/trust.php`, privater nur als GitHub-Secret `N4S_SIGNING_KEY` in n4s-plugin-admin; Plugin ab 2.8.1 und Admin-App `n4s-admin_V1_0_0.php` (manuell hochgeladen, Updates der Admin-App ebenfalls manuell) auf n4s.one; GitHub-Token (fine-grained, nur n4s-plugin-admin, „Contents: Read-only“, mit Ablaufdatum) im Tab Admin.

**Pro App-Version:**
1. App bauen (Abschnitt 4 und 5, Dateikopf mit `Update URI: https://n4s.one`), im Repository n4s-plugin-admin unter `apps/<slug>/app.php` und `app.json` ablegen, Version erhöhen, Protokollzeile ergänzen, Pull Request. **Protokoll (Pflicht):** `apps/<slug>/PROTOKOLL.md` mit der Tabelle `| Datum | Version | Änderung |`, neueste Version zuerst; bei jeder Versionserhöhung im selben Pull Request eine Zeile ergänzen (einfache Worte, darf ausführlicher sein als der öffentliche `changelog`); das Release-Werkzeug lehnt eine Version ohne Protokollzeile ab. `app.json`: `license` immer `MIT`; `description` (de und en) nur Funktionen für Benutzer, keine technischen Hintergründe; `changelog` (öffentlich auf der Katalogseite sichtbar) nur Änderungen, die Benutzer betreffen, ohne Technikbegriffe. Der Katalog übernimmt Beschreibung und Lizenz nur, solange sie leer sind (spätere Änderungen im Tab Admin unter „Texte bearbeiten“). Bei Pull Requests läuft nur die Syntaxprüfung, der Release-Job wird übersprungen.
2. Nach dem Merge auf `main` signiert der Workflow (etwa 30 Sekunden) und legt die Release `app-<slug>-v<Version>` an. Eine geänderte Datei bei gleicher Version bricht den Workflow ab. Prüfen: Releases im Repository ansehen.
3. n4s.one: Tab Admin → „Jetzt abgleichen“ (sonst stündlich) → Version „Freigeben“. Neue Apps sind zuerst privat, „Öffentlich schalten“ ist ein bewusster Klick.
4. Seiten mit dem n4s Plugin: Tab Apps → „Updates jetzt prüfen“ (sonst stündlich) → „Aktualisieren“, oder „Automatisch“ je App. Neue Apps: „Katalog laden“ → „Installieren“; private nur mit Zugangsschlüssel.

**Fehlerbilder:**
| Meldung oder Symptom | Ursache und Abhilfe |
|---|---|
| Abgleich: „GitHub HTTP 401/404“ | Token fehlt, abgelaufen oder falsches Repository. Neues Token im Tab Admin eintragen. |
| „Signatur stimmt nicht mit einem vertrauenswürdigen Schlüssel überein“ | Secret `N4S_SIGNING_KEY` und öffentlicher Schlüssel in `trust.php` gehören nicht zusammen, oder die Datei wurde nach dem Signieren verändert. |
| „Kein Signaturschlüssel hinterlegt“ | `trust.php` ist leer oder das Plugin zu alt (unter 2.8.0). |
| Workflow: „Version nicht erhöht“ | Datei geändert, Version im Dateikopf gleich geblieben. Version erhöhen. |
| Seite: „Zugriff verweigert“ | Zugangsschlüssel falsch oder widerrufen, oder die App ist privat und es ist keiner eingetragen. |
| Kein Update-Button | „Updates jetzt prüfen“ klicken (Cache); App ohne `Update URI` im Dateikopf; Version nicht freigegeben; nur manuell hochgeladene (unsignierte) Versionen werden nicht verteilt. |
| Schlüssel kommt nicht an | Manche Server entfernen den Header `Authorization`. Seit 2.8.1 sendet das Plugin zusätzlich `X-N4S-Key`. |

## 9. Arbeitsweise
- Antworten kurz, Rückfragen nur als Text im Chat, Umsetzungsdetails selbst entscheiden.
- Auf Firmenseiten nur auf ausdrückliche Anweisung ändern, Neues als Entwurf.

**Quelle in der App-Liste (ab 2.8.4):** „n4s“ für Apps, deren Dateikopf `Update URI: https://n4s.one` enthält (Katalog), „eigene“ für andere hochgeladene Apps, „mitgeliefert“ für Apps im Plugin-Ordner. Ältere Apps ohne `Update URI` zeigen „eigene“, bis sie als Katalog-Version aktualisiert wurden.

## Rechte (ab 2.13.1)

- Administratoren (`manage_options`, `install_plugins`): alles.
- Redakteure (`edit_pages`): Menü Plugin mit Funktionen, Sicherheit, Snippets nur zum Einsehen (Felder deaktiviert, Server prüft zusätzlich); der Tab Apps ist voll nutzbar (`n4s_apps_can_files()`: hochladen, löschen, (de)aktivieren, Automatik, Katalog laden/installieren/aktualisieren). Gesperrt: Zugangsschlüssel (Katalog speichern), Einstellungen, Plugin-Update per ZIP/WordPress (`n4s_apps_can_plugin()`), Erweiterungs-Tabs (Admin).
- Hinweis: Wer eigene PHP-Dateien hochladen darf, kann Code auf der Seite ausführen; die Redakteur-Rolle sollte deshalb nur vertrauenswürdigen Personen gegeben werden.

## Theme-Engine (ab 2.21.0, Tab „Theme“)

- Datei `n4s-apps/includes/theme.php`, Option `n4s_theme` (`on` je Modul, `menus`, `default`, `schemes`); alles nur über Hooks, kein Eingriff in Theme-Dateien; nur Administratoren (Erweiterungs-Tab).
- Module: `menus` (Filter `wp_nav_menu_args`, Priorität 1000: Besucher, Angemeldete, je Rolle, Reihenfolge der Rollen wie in WordPress), `items` (Meta `_n4s_vis`, Filter `wp_nav_menu_objects`), `loginout` (Menüpunkt mit Adresse `#n4s-login`, `#n4s-logout` oder `#n4s-loginout`, Titel `Besucher|Angemeldete`), `page` (Meta `_n4s_hide_header|footer|title`, CSS und Überschreiben der Neve-Felder `neve_meta_disable_*` per `get_post_metadata`), `schemes` (Meta `_n4s_scheme`, Körper-Klasse `n4s-scheme-N`, CSS-Variablen von Neve `--nv-*`, `--primarybtncolor`, `--headingcolor`).
- Farbschemen: Neve setzt Kopf- und Fußzeile über `var(--nv-…)`; das Überschreiben der Variablen am `body` genügt. Bei anderen Themes gelten Hintergrund und Text der Seite (und Block-Buttons).
- Gesamtschalter: Funktion `theme` im Tab Funktionen (`n4s_feature_on( 'theme' )`); theme.php wird nur dann geladen. Modul `widget`: Widget `N4S_Theme_Nav_Widget` und Shortcode `[n4s_nav]` (`n4s_theme_nav_html()`).
- Grenzen: Die Menü-je-Rolle-Funktion greift bei klassischen Menüpositionen (`wp_nav_menu`, z. B. Neve). Block-Themes mit Navigation-Block (Twenty Twenty-Four/Five) nutzen `wp_navigation`; dort stattdessen Widget oder Shortcode `[n4s_nav]` einsetzen. Die Farbschemen gelten für Neve (Variablen `--nv-*`) und für Standardthemes (Blocktheme-Variablen `--wp--preset--color--*`, Twenty Twenty-One).
- Modul `above`: Menüposition `n4s-above` (per `register_nav_menus`), Ausgabe über `wp_body_open` (Priorität 1) mit `wp_nav_menu`; Einstellungen `n4s_theme['above']` (align, bg, text). Menü je Rolle greift hier über das Modul `menus`.
- Ab 2.24.0: Module `above` (Headermenü, `wp_body_open`) und `abovefooter` (Footermenü, `neve_before_footer_hook` oder `wp_footer` + Skript), Funktion `n4s_theme_bar_html()`; Farben automatisch aus dem Header/Footer (Skript setzt `--n4s-bar-bg-auto`/`--n4s-bar-tx-auto`), eigene Farben in `n4s_theme['above'|'abovefooter']`. Seitenfelder `_n4s_hide_header|footer|title|mainmenu|hmenu|fmenu`; Hauptmenü ausblenden über Filter `pre_wp_nav_menu` (Positionen per Filter `n4s_theme_main_locations`). Der Tab speichert Einstellungen einer Funktion nur, wenn ihr Feld im Formular war (Marker `has[...]`).
- Ab 2.25.0: Menüwahl `-1` = kein Menü (`n4s_theme_menu_choice()`, Filter `pre_wp_nav_menu` Priorität 9; Widget und Shortcode: `-1`/`kein`/`none`).
- Ab 2.26.0: Zurücksetzen über Button `n4s_reset=<Funktion>` im Speichern-Formular (Handler `admin_post_n4s_theme_save`); Farbwerkzeuge `n4s_theme_read_colors()`, `n4s_theme_proposals()`, `n4s_theme_zip_colors()` (nur theme.json und CSS, ZipArchive, keine Entpackung, Größen- und Anzahlgrenzen) und Upload-Handler `admin_post_n4s_theme_import` (Ergebnis als Transient je Benutzer).
- Ab 2.27.0: Farbschema-Felder `hdrbg`, `hdrtext`, `ftrbg`, `ftrtext` (`n4s_theme_scheme_header_footer_css()`; Neve setzt `--bgcolor`/`--color` auf `.header-top|main|bottom` und `.footer-top|main|bottom`).
- Ab 2.28.0: Block `n4s/nav` (dynamisch, Editor-Skript inline über `wp_add_inline_script`, Vorschau per ServerSideRender), gemeinsame Funktion `n4s_theme_nav_from_atts()` für Shortcode und Block; Panel „Zusatzmenü“ mit `n4s_theme_widget_panel()`.
- Ab 2.30.0: Zusatzmenü-Darstellung `stil` = `liste`, `zeile`, `button` (gefüllt), `umrandet` (Button umrandet); Buttons nutzen `.n4s-sbtn` / `.n4s-sbtn-outline` aus den Snippets (Klassen per `nav_menu_link_attributes`), immer eine Ebene.
- Ab 2.31.0: `includes/mcp.php` (nur bei Funktion `mcp`): Werkzeuge `n4s_*` über die Filter `royal_mcp_tools` und `royal_mcp_execute_tool_external` von Royal MCP (eigener Code, keiner aus Royal MCP wegen GPL). Lesende Werkzeuge mit `annotations.readOnlyHint`; schreibende nur bei Hauptschalter plus Gruppe (Option `n4s_mcp`, Standard aus), jeder Handler prüft `manage_options` und liefert Vorher/Nachher. Feldnamen wie `key` vermeiden: Royals Geheimnis-Filter schwärzt sie in Ergebnissen. Tab `ki` über `n4s_apps_tabs`.
- Ab 2.32.0: Shortcode-Generator im Tab Theme liest einen vorhandenen `[n4s_nav …]` ein (Feld „Einlesen“, Auswertung im Browser, Werte per Auswahl gesetzt; nicht vorhandene Menüs werden gemeldet). Tab KI enthält die Anleitung `n4s_mcp_guide()`.
- Ab 2.33.0: Oberfläche in `includes/adminui.php` (Stil nur unter `.n4s-ui`, Schalterzeile `n4s_apps_ui_toggle()`, Übersicht `n4s_apps_tab_overview()`). Tabs zentral in `n4s_apps_tabs_list()` (Menü und Navigation): Übersicht (`n4s`), Funktionen (`n4s-features`), Apps, Katalog (`n4s-catalog`), Sicherheit, Snippets, Erweiterungs-Tabs, Update (`n4s-update`). Die Admin-App liefert nur den Inhalt ihres Tabs, den Rahmen setzt das Plugin.
- Ab 2.33.1: Checkboxen im Bereich `.n4s-main` erscheinen per CSS als Schalter (kein eigenes Markup nötig). Die Schalterzeile heißt `.n4s-set` (nicht `.n4s-row`: diesen Namen nutzt die Admin-App). Der Rahmen setzt je Tab die Klasse `n4s-t-<tab>`; die erste Überschrift des Tab-Inhalts entfällt, der Rahmen zeigt Titel und Untertitel. Neue Tab-Inhalte in Karten (`.n4s-card`) setzen.
- Ab 2.34.0: Tabs: Übersicht (`n4s`, mit Update unten), Funktionen (`n4s-features`), Apps (mit Katalog unten), Sicherheit, Snippets, Erweiterungs-Tabs. Zeilen mit Schalter über `n4s_apps_ui_row()` / `n4s_apps_ui_toggle()` / `n4s_apps_ui_switch()` (Schalter rechts mittig); Schalter mit Sofortaktion `n4s_apps_ui_switch_action()`; Tabellen mit Schalter-Spalte per Klasse `n4s-swtable`. `n4s_apps_refresh_updates()` prüft Apps und Plugin bei jedem Aufruf von Übersicht und Apps (Drosselung 60 Sekunden, Transient `n4s_apps_refresh`).
- Ab 2.35.0: `includes/themecolors.php` (immer geladen): `n4s_theme_read_colors()`, `n4s_theme_proposals()`, `n4s_theme_zip_colors()`, `n4s_theme_hex/hsl/from_hsl` für Apps nutzbar (mit `function_exists` prüfen). Farbschemen-Sicherung: `admin_post_n4s_scheme_export` (GET mit Nonce) und `admin_post_n4s_scheme_import` (JSON-Datei mit Schlüssel `n4s_theme_schemes`, höchstens 200 KB).
- Ab 2.28.1: `n4s_theme_proposals( $base, $label )` (mit Label: 1 = Farben des Themes, 2 = Gegenstück, 3 = Komplementär); aufgeklappte Felder (`details[data-n4s-p]`) merkt das Skript im `localStorage` (`n4s_theme_open`).

## Datenschutz (ab 2.70.0, Cookie-Banner und Scanner ab 2.77.0, Tab „Datenschutz“)

- Sichtbarer Name immer „Cookie-Banner“ (Vorgabe Michael, 24.12.2026), nicht „Einwilligungsbanner“ oder „Banner“ allein.
- Dateien: `includes/consent.php` (Dienste, Texte, Blocker, Protokoll), `includes/consent-scan.php` (Scanner), `includes/consent-admin.php` (Speichern, Tab), `assets/consent.js` und `assets/consent.css` (Darstellung im Browser).
- Funktion `consent` (Standard aus). Optionen: `n4s_consent` (Einstellungen, nur Abweichungen je Dienst), `n4s_consent_found` (gefundene Dienste), `n4s_consent_scan` (letztes Ergebnis), `n4s_consent_scan_run` (laufender Scan), `n4s_consent_scan_skip` (ausgeschlossene Seiten). Tabelle `{prefix}n4s_consent_log` (Anlage über `dbDelta` im Admin, Version `n4s_consent_db`), Cookie `n4s_consent` (`Version:Kategorien`).
- Blocker: `template_redirect` puffert die Seite, `n4s_consent_rewrite()` macht Skripte, iFrames und Bilder bekannter Dienste unwirksam. Unabhängig vom Cookie, damit Seiten-Caches funktionieren; aktiviert wird im Browser nach Einwilligung. Dienste erweiterbar mit Filter `n4s_consent_templates` oder im Tab (Zeile „Fundstelle | Kategorie | Name“).
- Erkennung: Der Blocker meldet Treffer beim Seitenaufruf, der Scanner beim Durchlauf (`n4s_consent_note()`). Neue Dienste erhöhen die Bannerversion, Besucher werden dann erneut gefragt. Text und Kategorien kommen aus den gefundenen Diensten. Ohne vollständigen, sauberen Scan zeigt das Cookie-Banner alle Kategorien; nach sauberem Scan ohne Fund erscheint es nicht.
- Scanner: ruft nur die eigene Adresse ab, eine Seite je Aufruf, mit Einmal-Schlüssel im Kopf `X-N4S-Scan` (liefert die Seite ohne Blocker und an der Wartungsseite vorbei). Er sieht nicht, was erst JavaScript nachlädt oder als Cookie setzt.
- Einwilligungsregeln, die bleiben müssen: Ablehnen gleich sichtbar wie Zustimmen (beide Buttons ohne Scrollen, gleiche Farbe), nichts vorausgewählt, Widerruf über den Knopf „Cookie-Einstellungen“, `[n4s_consent_settings]` oder einen Link auf `#n4s-consent`.
- Farben (Vorgabe Michael, 24.12.2026: Theme-Farben): Hauptfarbe aus eigener Farbe, Farbschema der Seite oder Theme (`n4s_consent_colors()`); Hintergrund, Text und Überschrift liest `consent.js` von der angezeigten Seite, Flächen und Linien sind daraus gemischt. Schwache Kontraste werden angehoben.
- Anderes Consent-Plugin aktiv (Ordnername in `n4s_consent_other_plugin()`): kein Cookie-Banner, kein Blocker.
- Nicht enthalten: Blockieren von Stylesheets (Google Fonts gehören lokal eingebunden), Geo-Steuerung.
- Rechtstexte lesen (`includes/consent-legal-read.php`, ab 2.79.0): `n4s_legal_page_text()` ruft die Seite über den eigenen Server ab (Transient `n4s_legal_read` lässt den Abruf an der Wartungsseite vorbei, Rückfall: gespeicherter Inhalt), `n4s_legal_parse()` liest Angaben, `n4s_legal_check()` merkt sich in `n4s_legal_state`, welche Dienste genannt sind. Regel: lieber nichts vorschlagen als etwas Falsches; Treffer werden nie ohne „Speichern“ übernommen. Neue Muster in `tools/test-tabs.sh` mit einem Beispiel absichern.
- Verantwortliche Person (ab 2.84.0): `n4s_legal_editor_need()` ist wahr, wenn veröffentlichte Beiträge existieren und `no_editor` nicht gesetzt ist. Das Feld `editor` bleibt freiwillig (nicht in `n4s_legal_missing()`), weil n4s nicht erkennen kann, ob Beiträge redaktionell sind; deshalb nur Hinweise.
- Impressum und automatische Ergänzung (ab 2.80.0): `n4s_consent_imprint_url()` liefert den Link (Transient `n4s_imprint_page`, geleert beim Speichern einer Seite), `n4s_legal_compare_imprint()` vergleicht Text und Angaben. `n4s_legal_auto()` hängt über `the_content` an die Datenschutzerklärung, was fehlt; dabei liefert `n4s_legal_todo()` nichts, Platzhalter dürfen nie öffentlich erscheinen. Nur bei laufendem Cookie-Banner, sonst wären die Aussagen falsch.
- Warnung beim Verlassen ohne Speichern: Formular mit `data-n4s-warn` ausgeben (vierter Parameter von `n4s_apps_form_head()`, lädt das Skript mit). Setzt ein Skript einen Wert, danach ein `change`-Ereignis auslösen. Schalter in `.n4s-auto` speichern sofort und zählen nicht.
- Rechtstexte (`includes/consent-legal.php`, ab 2.78.0): Karte und Dialog im Tab „Datenschutz“. Angaben in der Option `n4s_legal`, zuletzt angelegte Entwürfe und bekannte Dienste in `n4s_legal_state` (beide ohne Autoload). Regeln: immer neue Seite im Status „Entwurf“, nie eine vorhandene Seite ändern; nichts behaupten, was nicht angegeben oder erkannt ist, sonst Platzhalter `n4s_legal_todo()`; Texte nur auf Deutsch, Oberfläche DE/EN; Hinweis „ersetzt keine Rechtsberatung“ in Karte, Dialog und Entwurf behalten. Neuer bekannter Dienst in `n4s_consent_services()`: auch in `n4s_legal_providers()` eintragen. Rechtsstand der Texte: 24.12.2026 (§ 5 DDG, § 25 TDDDG, kein Link zur eingestellten OS-Plattform).
- Hilfsmittel, keine Rechtsberatung: Datenschutzerklärung muss zu den genutzten Diensten passen und das Protokoll erwähnen.

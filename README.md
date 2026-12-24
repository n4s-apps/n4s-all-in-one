# n4s Plugin for WordPress

**n4s All in One** – Sicherheit, Backup, SEO, Datenschutz, Wartungsmodus, Menüs und Farben, Snippets, Medien-Werkzeuge und KI-Anbindung in einem Plugin. Jede Funktion ist einzeln schaltbar, dazu lassen sich Module aus einem Katalog ergänzen. Module sind einzelne PHP-Dateien, die per Shortcode `[n4s_app name="..."]` in Seiten eingebunden werden. Öffentliches Repository. Lizenz: GPL-2.0-or-later (siehe `LICENSE`), kostenlose gewerbliche Nutzung erlaubt; die Marke „n4s“ (Name und Logo) ist ausgenommen.

## Funktionen
- Menü „All in One“ (n4s-Logo) mit Übersicht und einem Tab je Bereich; jede Funktion lässt sich im Tab **Funktionen** einzeln ein-/ausschalten
- **Sicherheit:** Anmeldeschutz (Sperren, Protokoll, Mail mit Zusammenfassung gesperrter IPs und häufigster Anmeldenamen) und Härtung
- **Backup:** Datenbank und Dateien, zeitgesteuert, mehrere Speicherziele, Wiederherstellung und Umzug
- **SEO:** Titel, Beschreibung, noindex, Vorschau beim Teilen, strukturierte Daten, Weiterleitungen
- **Datenschutz:** Cookie-Banner mit Texten aus den gefundenen Diensten, Scanner für alle Seiten, Blocker für eingebettete Dienste, Protokoll der Einwilligungen, Entwürfe für Datenschutzerklärung und Impressum, auf Wunsch mit Angaben aus vorhandenen Seiten (ersetzt keine Rechtsberatung)
- **Wartungsmodus:** eigene Wartungsseiten, Zeitplan, Ausnahmen, Freigabelinks
- **Customize:** Menüs je Anmeldestatus und Rolle, Header- und Footermenü, Farbschemen, Login-Design, Dashboard-Farben, Seitenzugriff je Rolle, Seite duplizieren, Mediendatei ersetzen
- **Snippets:** Shortcodes für Anmeldung, Link, Button und Menü
- **KI-Anbindung:** Werkzeuge für KI-Assistenten über Royal MCP, Schreibzugriff nur nach Freigabe

### Module
- Verwaltung im Admin-Menü „Module": Upload, Update mit Versionsabgleich und Bestätigung, (De)aktivieren, Löschen
- Eigene Module liegen in `wp-content/n4s-apps-data/apps/` und überstehen Plugin-Updates
- Fehlerhafte Module werden automatisch deaktiviert
- Statische Prüfung von Uploads (Syntax, ABSPATH-Schutz, Größe bis 2048 KB)
- Plugin-Update über den normalen WordPress-Update-Prozess, Quelle GitHub-Releases (kein Token nötig; Update-Button im Tab Funktionen)
- Modul-Katalog: Module mit `Update URI` werden gegen einen Katalog (z. B. n4s.one) geprüft und per Button oder automatisch aktualisiert, neue Module lassen sich aus dem Katalog installieren; Dateien werden signiert (Ed25519) und vor dem Schreiben geprüft ([Protokoll](docs/n4s-katalog-protokoll.md))
- Plugin-Selbstupdate per ZIP weiterhin möglich (nur höhere Version)
- Zweisprachig Deutsch/Englisch (`n4s_t()`), Versionsanzeige „Version: x.y.z by n4s"

## Aufbau
```
n4s-apps/            Plugin (Ordnername im ZIP muss n4s-apps bleiben)
├── n4s-apps.php     Registry, Loader, Shortcode
├── includes/admin.php
├── includes/updater.php   Update über WordPress (GitHub)
├── includes/security.php  Funktion Sicherheit
├── includes/appfiles.php  Prüfung und Dateikopf der Apps
├── includes/catalog.php   App-Katalog (Client, Signatur, Cron)
├── includes/trust.php     vertrauenswürdige Signaturschlüssel
└── apps/hello.php   Beispiel-App
tools/               Schlüssel erzeugen (n4s-keygen.html im Browser oder n4s-keygen.php), Apps signieren (n4s-sign.php)
docs/                Arbeitsanweisung, Entscheidungen, Änderungsprotokoll, Katalog-Protokoll
.claude/skills/      Skill für Claude Code
```

## Build
```
./build.sh   # prüft php -l und erzeugt dist/n4s-apps-plugin.zip
```
Installation: ZIP unter Plugins → Installieren → Hochladen. Updates danach über Plugins / Dashboard → Aktualisierungen oder manuell im Menü „Module".

Release: Version in `n4s-apps/n4s-apps.php` erhöhen und nach `main` mergen; der Workflow `Release` legt `v<Version>` mit `n4s-apps-plugin.zip` an.

## Dokumentation
[Arbeitsanweisung](docs/n4s-apps-arbeitsanweisung.md) · [Entscheidungen](docs/n4s-apps-entscheidungen.md) · [Änderungsprotokoll](docs/n4s-apps-aenderungsprotokoll.md) · [CLAUDE.md](CLAUDE.md)

© n4s – https://n4s.one

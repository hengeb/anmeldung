# Anmeldung zur Anmeldung

Webanwendung, mit der Eltern einen Termin für das Anmeldegespräch an der Schule buchen.
Die Erprobungsstufenleitung verwaltet Termine, Buchungen und Texte selbst.
Produktiv: https://anmeldung.gymnasium-broich.de · Repo: github.com/hengeb/anmeldung

**Status: in Umsetzung.** Abschnitt 11 (Arbeitspakete) nach der Umsetzung löschen.

## 1. Grundsätze

- PHP 8.6, MariaDB, serverseitiges HTML. Kein Framework, kein Build-Schritt.
- Elternbereich funktioniert vollständig ohne JavaScript. JS nur im Admin-Bereich und nur als Ergänzung.
- Smartphone zuerst (ab 320 px), barrierearm (WCAG 2.2 AA).
- Datenschutz: keine externen Ressourcen, kein Tracking, keine Cookies für Eltern, nur nötige Daten, automatische Löschung.
- Schulneutral: nichts Schulspezifisches im Repo. Name, Farbe und Links stehen in `config.php`, Logo und Favicon liegen in
  `public/branding/` (nicht im Repo, ohne Logo erscheint der Schulname), Inhalte in der Datenbank.
- Codebezeichner und Kommentare Englisch, Oberfläche und Dokumentation Deutsch.

## 2. Altsystem (Referenz)

Blazor-WASM mit PHP-API. Ablauf: Willkommenstext → Klassentyp (Regelzweig/Bilingualzweig) → Name, E-Mail,
Telefon, Name des Kindes/der Kinder → Tag → Uhrzeit mit Raum → Übersicht → Abschluss. Termine dauern 20 Minuten,
jeder gehört zu einem Klassentyp und einem Raum. Die Jahrgangsstufe hat nur den Wert „5“ und entfällt daher.
Bekannte Schwächen: keine E-Mail-Prüfung, vergangene Termine bleiben sichtbar, Export nur durch geheime URL geschützt.

## 3. Ablauf für Eltern

E-Mail zuerst, Termin danach. So kann niemand ohne funktionierendes Postfach einen Termin blockieren,
und es gibt keine „vergessenen Bestätigungen“, bei denen Eltern sich fälschlich für angemeldet halten.

1. **Startseite** `/`: Logo, Sprachwahl, Willkommenstext, Statusmeldung, Übersicht freier Tage (nur lesend), E-Mail-Feld.
   Statusmeldungen (`BookingPhase`):
   - vor dem Buchungszeitraum: „Die Buchung beginnt am … um … Uhr.“
   - im Zeitraum, nichts frei: „Es sind aktuell alle Termine belegt, bitte schauen Sie später noch einmal.“
     Falls Termine mit späterer Freischaltung existieren, zusätzlich: „Weitere Termine ab …“
   - danach: „Der Buchungszeitraum ist beendet.“ · pausiert: „Die Buchung ist vorübergehend nicht möglich.“
   Das E-Mail-Feld bleibt immer nutzbar, damit Eltern ihre Buchungen auch außerhalb des Zeitraums ansehen und stornieren können.
2. **Link anfordern** `POST /link`: Antwort immer gleich, egal ob die Adresse bekannt ist.
3. **Zugangslink** `GET /t/{token}`: GET ändert nie Daten (Mailscanner rufen Links vorab auf).
   Zeigt die Buchungen der Adresse (jeweils stornierbar, mit Rückfrage) und „Termin buchen“, solange das Limit nicht erreicht ist.
   Buchen: Klassentyp → Tag → Uhrzeit → Angaben → Übersicht → `POST` bucht verbindlich.
4. **Bestätigungsmail** mit Tag, Uhrzeit, Raum, Infotext und Verwaltungslink, gültig bis zum Terminende.
5. **Erinnerungsmail** 24 Stunden vor dem Termin.

Einzelheiten:
- Der Token ist zustandslos: E-Mail, Sprache und Ablaufzeit, verschlüsselt und authentifiziert (XChaCha20-Poly1305 mit
  Schlüssel aus `app_key`). Vor der Buchung wird nichts über die Eltern gespeichert, und die Adresse steht nicht lesbar in
  URL oder Server-Log. Link aus Schritt 2: 24 Stunden gültig.
- Ohne eingerichtete Klassentypen entfällt der Schritt, bei nur einem wird er übersprungen.
- Gleiche Uhrzeit in mehreren Räumen erscheint einmal. Der Server vergibt einen freien Raum.
- Auswahl steckt in der URL bzw. in versteckten Feldern, keine Session. Alles wird beim Buchen neu geprüft.
- Ist der Termin inzwischen vergeben: zurück zur Uhrzeitwahl mit Hinweis, eingegebene Daten bleiben erhalten.
- Pflichtfelder: Name Erziehungsberechtigte/r, Telefon, Name des Kindes/der Kinder. E-Mail kommt aus dem Token.
  Weitere Felder kommen voraussichtlich später dazu, daher alle Feldregeln an einer Stelle (`Domain\BookingData`).
- Geschwister werden getrennt gebucht, deshalb mehrere Buchungen pro Adresse.

## 4. Schutz vor Massenbuchung

| Maßnahme | Standardwert (Konfiguration) |
|---|---|
| Buchung nur mit Link aus dem eigenen Postfach | immer |
| Künftige Buchungen pro normalisierter Adresse (`+tag` entfernt, bei Gmail auch Punkte) | 4 |
| Link-Mails pro Adresse und Stunde | 3 |
| Link-Anfragen pro IP und Stunde (IPv6: /64, großzügig wegen Mobilfunk-NAT) | 40 |
| Buchungen pro IP und Tag | 30 |
| Honeypot-Feld und signierter Zeitstempel (mindestens 2 s) im Link-Formular | immer |
| „Buchung pausieren“ und Sammellöschung im Admin-Bereich | manuell |

IP- und Mailadressen werden für diese Grenzen nie im Klartext gespeichert, nur als HMAC mit Tagesdatum, Löschung nach 24 Stunden.
Bewusst kein Captcha und kein Proof-of-Work: Beides bringt nach der E-Mail-Prüfung wenig und schließt Menschen aus.
Restrisiko: Wer viele echte Postfächer bei großen Anbietern und viele IPs besitzt, kann weiterhin mehrere Termine buchen.

## 5. Admin-Bereich `/admin` (nur Deutsch)

- **Termine** (Startseite): eine Tabelle aus Terminen und Buchungen, nach Tagen gruppiert. Filter: Tag, Klassentyp,
  frei/gebucht/noch nicht freigeschaltet, Suche nach Name. Auf dem Handy als Karten.
  - Termin: bearbeiten, Löschen-Knopf direkt in der Zeile. Ist er gebucht, erst Warnung mit Namen, dann Absage per Mail und Löschung.
  - Buchung: bearbeiten, absagen (Zeitslot bleibt und wird frei), auf freien Termin verschieben, von Hand anlegen
    (E-Mail optional, für telefonische Anmeldungen). Absage und Verschieben lösen immer eine Mail aus, wenn eine Adresse
    vorliegt, mit optionaler Nachricht der Schule. Die Absage enthält einen Link für eine neue Buchung.
  - Sammelaktionen: löschen (gleiche Warnung und Mails), „buchbar ab“, Raum oder Klassentypen setzen.
- **Termine anlegen**, auf derselben Seite: Datum, Startzeit, Endzeit, Dauer, Raum, Klassentypen (mehrere möglich),
  „buchbar ab“ (optional). Alles mit der letzten Eingabe vorbelegt. Knopf oder Eingabetaste legt sofort alle Termine im
  Zeitraum an, ein kürzerer Rest entfällt. Keine Pausen: Zeiträume getrennt anlegen oder Termine löschen.
  Überschneidungen im selben Raum werden übersprungen und gemeldet.
- **Export**: CSV (UTF-8 mit BOM, Semikolon, Schutz vor Formel-Injektion) und druckbare Tagesliste.
- **Texte**: Willkommenstext, Zusatztext der Bestätigungsmail, Datenschutzhinweise, je Sprache. WYSIWYG mit Trix
  (fett, Link, Listen, Absätze). Leere Sprache fällt auf Deutsch zurück und wird als „nicht übersetzt“ markiert.
- **Einstellungen**: Buchungszeitraum (Beginn, Ende), Buchung pausieren, Vorlauf in Stunden (Vorgabe 2), Löschfrist in Tagen (Vorgabe 60),
  Klassentypen mit Namen je Sprache (bei uns Regelzweig und Bilingualzweig).
- **Benutzer**: anlegen, Passwort ändern, löschen (nicht sich selbst). Alle sind Admins. Passwort mindestens 12 Zeichen.
  Eine Passwortänderung beendet alle Sitzungen dieses Kontos.
- **Ersteinrichtung** `/admin/setup`: nur ohne vorhandene Benutzer und nur mit `setup_token` aus `config.php`.

## 6. Verzeichnisse und Deployment

```
composer.json          vendor-dir = public/app/vendor
compose.yaml           Entwicklung: PHP 8.6 + Apache, MariaDB, Mailpit
docker/  tests/  README.md
public/                ← Inhalt dieses Ordners auf den Server kopieren
  index.php            Front-Controller
  .htaccess            Rewrite auf index.php, Security-Header für statische Dateien
  branding/            logo.*, favicon.* (Inhalt in .gitignore)
  cron.php             nur Kommandozeile: Erinnerungen und Aufräumen
  config.example.php   Vorlage. config.php ist in .gitignore und wird nie überschrieben
  assets/              css/, js/, icons/, trix/, img/
  app/
    .htaccess          Require all denied
    src/               PSR-4 Anmeldung\
    templates/         *.php
    lang/              de.php en.php tr.php ar.php uk.php pl.php
    migrations/        001_init.php … (geben SQL-Anweisungen als Array zurück)
    vendor/            Composer, in .gitignore
```

- Deployment: `composer install --no-dev -o`, dann den Inhalt von `public/` kopieren. Keine Kommandozeile auf dem Server nötig.
- Lokal nie eine `public/config.php` anlegen (würde beim Kopieren die des Servers überschreiben). Entwicklung: `docker/config.php`.
- `config.php` gibt ein Array zurück. Unter `app/` liegen eigene Dateien nur als `.php` ohne Ausgabe bei Direktaufruf,
  weil nginx (z. B. unter Plesk) statische Dateien an `.htaccess` vorbei ausliefern kann.
- Migrationen laufen beim ersten Aufruf nach einem Update automatisch, geschützt durch `GET_LOCK`.
- Regelmäßige Aufgaben (`Service\Maintenance`: Erinnerungen, Löschfristen, alte Zähler): Cronjob alle 15 Minuten über
  `php cron.php` oder `GET /cron/{cron_token}`. Ohne Cronjob stoßen normale Aufrufe sie höchstens alle 15 Minuten an, dann
  ist der Zeitpunkt der Erinnerungen nicht garantiert.
- Nötige PHP-Erweiterungen: pdo_mysql, intl, mbstring, dom, sodium.

## 7. Datenbank (InnoDB, utf8mb4)

```
users          id, username UNIQUE, password_hash, session_version, created_at, last_login_at
settings       name PK, value
content_texts  text_key, lang, html, updated_at             PK(text_key, lang)
categories     id, position, names JSON {"de": "Regelzweig", …}
slots          id, starts_at, ends_at, room, bookable_from NULL (= ab Beginn des Buchungszeitraums)
               UNIQUE(room, starts_at), INDEX(starts_at)
slot_categories slot_id → slots, category_id → categories   PK(slot_id, category_id), ON DELETE CASCADE
bookings       id, slot_id UNIQUE → slots, category_id NULL, guardian_name, email NULL, email_normalized NULL,
               phone, child_names, lang, note, reminded_at NULL, created_at, updated_at
rate_limits    bucket, window_start, hits                    PK(bucket, window_start)
```

- `UNIQUE(slot_id)` verhindert Doppelbuchungen, auch bei gleichzeitigen Anfragen. Das Limit pro Adresse wird unter
  `GET_LOCK` auf die normalisierte Adresse geprüft.
- Zeiten sind lokale Zeiten in der konfigurierten Zeitzone (`DATETIME`).
- Erinnerung: `reminded_at` wird vor dem Versand atomar gesetzt (kein Doppelversand) und beim Verschieben zurückgesetzt.
  Wer weniger als 24 Stunden vorher bucht, bekommt keine Erinnerung.
- Buchbar heißt: frei, Buchungszeitraum läuft, nicht pausiert, `bookable_from` leer oder erreicht,
  `starts_at > jetzt + Vorlauf`, gewählter Klassentyp ist dem Termin zugeordnet (sofern Klassentypen eingerichtet sind).
  Diese Bedingung steht genau einmal im Code (`SlotRepository`).
- Buchungen und Termine werden nach Ablauf der Löschfrist hinter dem Terminende gelöscht.

## 8. Code

- Namensraum `Anmeldung\`: `Http` (Request, Response, Router), `Controller\Family`, `Controller\Admin`, `Repository`,
  `Domain` (readonly Klassen, Enums), `Service` (BookingService, SlotGenerator, Mailer, RateLimiter, Translator,
  HtmlSanitizer, LinkToken, Csrf, Auth, Maintenance), `App` (Verdrahtung per Hand, kein DI-Container).
- `declare(strict_types=1)` überall. SQL nur in Repositories und nur mit Prepared Statements.
- Templates sind PHP mit `e()` zum Escapen und `$t('key', […])` zum Übersetzen. Unescaped nur bereinigtes HTML.
- `App` ist der Einstieg: `$app->slots`, `->bookings`, `->settings`, `->booking` (BookingService), `->now` … Nie `new DateTime()`
  für „jetzt“, immer `$app->now`. Admin-Texte stehen direkt in den Templates, Elterntexte nur in `lang/`.
- Controller erweitern `Controller\Controller`. Aktionen: `aktion(Request $request, …Pfadparameter): Response`. Routen stehen in
  `Http\Router`. Login und CSRF prüft `App` zentral, Admin-Formulare enthalten nur `<?= $csrf->field() ?>`.
  Nach jedem erfolgreichen POST weiterleiten (`Response::redirect`), Fehler im Formular mit Status 422 anzeigen.
- Gemeinsame Template-Variablen: `$t`, `$url`, `$render` (Teiltemplates), `$config`, `$request`, `$csrf`, `$auth`, `$now`, `$nonce`.
- Neue Sprachfeatures (Pipe, Partial Application, Property Hooks, `clone with`) dort, wo sie den Code klarer machen.
- Abhängigkeiten: `phpmailer/phpmailer`, `symfony/html-sanitizer`; Entwicklung: PHPUnit, PHPStan (Level 8).
  Trix 2 und einzelne Tabler-Icons (beide MIT) liegen im Repo. Weitere Abhängigkeiten nur nach Rücksprache.
- CSS: eine Datei mit Nesting, `@layer`, Custom Properties, logischen Eigenschaften (wegen Arabisch) und Dark Mode.
  Schrift: `system-ui`, deckt alle Schriftsysteme ohne Download ab. Akzentfarbe aus der Konfiguration (Broich: `#2B5CBC`).

### Gestaltungsbausteine
Semantisches HTML zuerst, keine `style`-Attribute (CSP). Klassen, die alle Templates verwenden und Paket E gestaltet:
- `card`, `actions` (Knopfreihe), `button` auf Links, `button-secondary`, `button-danger`, `badge` mit `data-kind`
- `notice` mit `data-kind="info|success|warning|error"`, `visually-hidden`, `honeypot`, `icon`
- Formularfeld: `<div class="field"><label><input><p class="hint"><p class="error">`, Fehler per `aria-describedby` und
  `aria-invalid`. Gruppe: `<fieldset class="field">` mit `<legend>`. Nebeneinander: `fields`
- Auswahl für Eltern: `<ul class="choices"><li><a>Titel<small>Zusatz</small></a></li></ul>`, kompakt für Uhrzeiten: `choices times`
- Übersicht: `<dl class="summary">`, jedes Paar in `<div>`. Fortschritt: `<p class="step">`
- Tabellen: `<table class="cards">`, jede `<td data-label="…">` wird auf dem Handy zur Karte
- Werkzeugleiste und Filter: `toolbar`. Text aus dem Editor: `prose`
- Icons (`icon('name')`): alert, arrow-left, arrow-right, calendar, check, clock, download, edit, language, logout, mail,
  map-pin, plus, printer, settings, text, trash, user, users, x

### Sprachen
de (Fallback), en, tr, ar (RTL), uk, pl. Reihenfolge: `?lang=` → `Accept-Language` → de. Die Wahl wandert in den Links
mit, daher kein Cookie. Datumsangaben über `IntlDateFormatter`. Eltern-Mails in der Sprache der Eltern.
Eine weitere Sprache ist eine weitere Datei in `lang/`.

### Sicherheit
- CSP ohne `unsafe-inline`: `default-src 'none'`, sonst nur `'self'`; Nonce für Trix und die Akzentfarbe.
- `Referrer-Policy: no-referrer` (Token in URLs), `X-Robots-Tag: noindex` außer auf der Startseite, `Cache-Control: no-store`.
- Admin: Session-Cookie `HttpOnly; Secure; SameSite=Strict`, Session-ID nach Login erneuern, CSRF-Token in jedem Formular,
  Login-Limit pro IP und Benutzername, `password_hash(PASSWORD_DEFAULT)`.
- `REMOTE_ADDR` verwenden. `X-Forwarded-For` nur, wenn der Absender in `trusted_proxies` steht.
- Fehler ohne Details anzeigen. Personenbezogene Daten nie ins Log schreiben.
- E-Mails: Klartext und HTML, über SMTP aus der Konfiguration.

## 9. Entwicklung

```
docker compose up -d                        # App http://localhost:8086, Mailpit http://localhost:8087
docker compose exec app composer install
docker compose exec app composer test:unit
docker compose exec app composer test:db
docker compose exec app composer stan
```

Lokal ist nur PHP 8.5 ohne pdo_mysql installiert, daher alles im Container ausführen. Ports nur an 127.0.0.1 binden.
Die drei Prüfungen sind voneinander unabhängig und laufen parallel. Parallele DB-Testläufe brauchen eigene Datenbanken:
`docker compose exec -T -e TEST_DB=anmeldung_test_b app composer test:db`.
DB-Tests erweitern `tests/DbTestCase.php` (Hilfen: `slot()`, `booking()`, `openBooking()`, `login()`, `get()`, `post()`, `at()`).

## 10. Abnahme

- Zwei gleichzeitige Buchungen desselben Termins: genau eine gelingt.
- Jede Grenze aus Abschnitt 4 greift. GET auf Token-Links ändert nichts.
- Absage, Löschung und Verschieben durch die Schule lösen je genau eine Mail aus, die Erinnerung ebenso.
- Vor, während und nach dem Buchungszeitraum erscheint die richtige Meldung.
- „buchbar ab“ in der Zukunft: Termin für Eltern unsichtbar und auch per direktem POST nicht buchbar.
- Alle Admin-Routen leiten ohne Login um, alle Admin-POSTs scheitern ohne CSRF-Token.
- Texteditor: `<script>`, `onclick` und `javascript:`-Links werden entfernt.
- Alle Sprachdateien haben dieselben Schlüssel und Platzhalter.
- Kompletter Ablauf im Browser bei 320 px und 1280 px, zusätzlich auf Arabisch, ohne externe Requests.

## 11. Arbeitspakete

Der Koordinator (Hauptsitzung) baut das Fundament selbst, weil alle Pakete von dessen Schnittstellen abhängen.
Danach laufen B bis E parallel. Jede Datei hat genau einen Besitzer.

| Paket | Inhalt | Dateien | Modell |
|---|---|---|---|
| A Fundament (fertig) | Docker, Composer, Http, App, Migration, Domain, Repositories, Auth, Csrf, Session, Crypto, LinkToken, RateLimiter, Translator, SmtpMailer, Layouts, `de.php`, Routen, Signaturen der übrigen Services | alles Gemeinsame | Koordinator |
| B Eltern | Ablauf, BookingService, Notifications, alle Mail-Templates (auch Absage, Verschiebung, Erinnerung), Tests | `Controller/Family`, `templates/family`, `templates/mail`, genannte Services | Sonnet |
| C Termine | Terminliste, SlotGenerator, Buchungen verwalten, Export, Druck, Tests | `Controller/Admin/{Slot,Booking,Export}*`, `templates/admin/{slots,bookings}` | Sonnet |
| D Verwaltung | Login, Setup, Benutzer, Texte mit Trix, Einstellungen, Maintenance und Cron, Tests | `Controller/Admin/{Auth,User,Text,Setting,Cron}*`, zugehörige Templates und Services, `assets/{js,trix}` | Sonnet |
| E Gestaltung | CSS für alle Komponenten anhand einer statischen Musterseite, Icons | `assets/{css,icons}` | Sonnet |
| F Übersetzung | en, tr, ar, uk, pl aus der fertigen `de.php` | `lang/` außer `de.php` | Sonnet |
| G README | Installation, Update, Anpassung für andere Schulen | `README.md` | Haiku |
| H Prüfung | Sicherheit, Nebenläufigkeit, Datenschutz: nur lesen und Befunde melden | – | Opus |

Reihenfolge: A → (B, C, D, E parallel) → (F, G, H parallel) → Koordinator behebt Befunde und nimmt nach Abschnitt 10 ab.

Regeln für Agenten:
- Auftrag = Paketbuchstabe + diese Datei. Nicht das Altsystem untersuchen, keine eigenen Unteragenten.
- Nur eigene Dateien ändern. Fehlende Schnittstellen, Klassen oder Textschlüssel im Abschlussbericht nennen, nicht selbst einbauen.
- Vor Abschluss die eigenen Tests (eigene `TEST_DB`, Endung = Paketbuchstabe) und PHPStan ausführen. Fremde Fehler ignorieren. Bericht höchstens 15 Zeilen, kein Code.
- Nicht committen, das macht der Koordinator pro Paket.

## 12. Nicht in Version 1

Kalenderdatei (.ics), CSV-Import von Terminen, Rollen und Rechte, Passwort-Reset per Mail, Warteliste.

Lizenz: MIT (Logo und Favicon der Schule gehören nicht zum Repo).

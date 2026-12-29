# Anmeldung zur Anmeldung

Webanwendung, mit der Eltern einen Termin für das Anmeldegespräch an der Schule buchen.
Die Erprobungsstufenleitung verwaltet Termine, Buchungen und Texte selbst.
Produktiv: https://anmeldung.gymnasium-broich.de · Repo: github.com/hengeb/anmeldung

**Status: Version 1 ist in Betrieb** (seit Dezember 2026).

## 1. Grundsätze

- PHP 8.6, MariaDB, serverseitiges HTML. Kein Framework, kein Build-Schritt.
- Elternbereich funktioniert vollständig ohne JavaScript. JS nur im Admin-Bereich und nur als Ergänzung (nur mit JS: Filter und Sammelaktionen).
- Smartphone zuerst (ab 320 px), barrierearm (WCAG 2.2 AA).
- Datenschutz: keine externen Ressourcen, kein Tracking, keine Cookies für Eltern, nur nötige Daten, automatische Löschung.
- Schulneutral: nichts Schulspezifisches im Repo. Name, Farbe und Links stehen in `config.php`, Logo und Favicon liegen in
  `public/branding/` (nicht im Repo, ohne Logo erscheint der Schulname), Inhalte in der Datenbank.
- Geschlechtsneutrale Sprache in Oberfläche, Mails und Dokumentation, in allen Sprachen: neutrale Wörter (Konto, Person, Familie), keine Sternchen,
  Doppelpunkte oder Schrägstriche.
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
   Mit der Adresse eines Verwaltungskontos lässt sich zum Testen auch vor und nach dem Buchungszeitraum buchen, mit Hinweis auf jeder Seite
   (`BookingService::isTest`). Pause, „buchbar ab“ und alle Grenzen gelten auch dann.
   Das E-Mail-Feld bleibt immer nutzbar, damit Eltern ihre Buchungen auch außerhalb des Zeitraums ansehen und stornieren können.
2. **Link anfordern** `POST /link`: Antwort immer gleich, egal ob die Adresse bekannt ist.
3. **Zugangslink** `GET /t/{token}`: GET ändert nie Daten (Mailscanner rufen Links vorab auf).
   Zeigt die Buchungen der Adresse (jeweils stornierbar, mit Rückfrage) und „Termin buchen“, solange das Limit nicht erreicht ist.
   Buchen: Klassentyp → Termin (alle Tage aufklappbar mit Uhrzeiten auf einer Seite) → Angaben → Übersicht → `POST` bucht verbindlich.
4. **Bestätigungsmail** mit Tag, Uhrzeit, Raum, Infotext und Verwaltungslink, gültig bis zum Terminende.
5. **Erinnerungsmail** 24 Stunden vor dem Termin.

Einzelheiten:
- Der Token ist zustandslos: E-Mail, Sprache und Ablaufzeit, verschlüsselt und authentifiziert (XChaCha20-Poly1305 mit
  Schlüssel aus `app_key`). Vor der Buchung wird nichts über die Eltern gespeichert, und die Adresse steht nicht lesbar in
  URL oder Server-Log. Link aus Schritt 2: 24 Stunden gültig.
- Ohne eingerichtete Klassentypen entfällt der Schritt, bei nur einem wird er übersprungen.
- Gleiche Uhrzeit in mehreren Räumen erscheint einmal. Der Server vergibt einen freien Raum.
- Auswahl steckt in der URL bzw. in versteckten Feldern, keine Session. Alles wird beim Buchen neu geprüft.
- Ist der Termin inzwischen vergeben: zurück zur Terminwahl mit Hinweis, eingegebene Daten bleiben erhalten.
- Pflichtfelder: Name der erziehungsberechtigten Person, Telefon, Name des Kindes/der Kinder. E-Mail kommt aus dem Token.
  Weitere Felder kommen voraussichtlich später dazu, daher alle Feldregeln an einer Stelle (`Domain\BookingData`).
- Eltern ändern ihre Angaben und den Klassentyp bis zum Terminbeginn selbst (`/t/{token}/aendern/{id}`). Der Termin bleibt dabei gebucht,
  es geht keine Mail raus, die Notiz der Schule bleibt unberührt. Erlaubt der gebuchte Termin den Klassentyp nicht, wechselt die Buchung in einen
  anderen Raum zur selben Zeit, wenn dort ein für Eltern buchbarer Termin frei ist. Dann geht eine Mail mit dem neuen Raum raus.
  Klassentypen, für die es Termine gibt, die aber im gebuchten Zeitfenster nicht möglich sind, stehen deaktiviert mit Erläuterung in der Auswahl.
- Belegt eine Buchung den letzten für Eltern freien Termin eines Klassentyps, bekommen alle Verwaltungskonten eine Mail
  (`BookingService::reportSoldOut`, nach der Antwort, höchstens einmal pro Stunde und Klassentyp).
- Keine Einwilligung und kein Häkchen: Rechtsgrundlage ist die Aufgabe der Schule. Die Datenschutzhinweise sind an beiden Formularen verlinkt (neuer Tab).
- Geschwister werden getrennt gebucht, deshalb mehrere Buchungen pro Adresse. Name und Telefon sind aus der letzten Buchung vorausgefüllt,
  solange deren Termin noch bevorsteht.

## 4. Schutz vor Massenbuchung

| Maßnahme | Standardwert (Konfiguration) |
|---|---|
| Buchung nur mit Link aus dem eigenen Postfach | immer |
| Künftige Buchungen pro normalisierter Adresse (`+tag` entfernt, bei Gmail auch Punkte) | 4 |
| Link-Mails pro Adresse und Stunde | 3 |
| Link-Mails pro Adresse und Tag | 20 |
| Link-Anfragen pro IP und Stunde (IPv6: /64, großzügig wegen Mobilfunk-NAT) | 40 |
| Buchungen pro IP und Tag | 30 |
| Honeypot-Feld und signierter Zeitstempel (mindestens 2 s) im Link-Formular | immer |
| „Buchung pausieren“ und Sammellöschung im Admin-Bereich | manuell |

IP- und Mailadressen werden für diese Grenzen nie im Klartext gespeichert, nur als HMAC mit Tagesdatum, Löschung nach 24 Stunden.
Bewusst kein Captcha und kein Proof-of-Work: Beides bringt nach der E-Mail-Prüfung wenig und schließt Menschen aus.
Restrisiko: Wer viele echte Postfächer bei großen Anbietern und viele IPs besitzt, kann weiterhin mehrere Termine buchen.

## 5. Admin-Bereich `/admin` (nur Deutsch)

- **Anmeldung** ohne Passwort: `/admin/login` verschickt einen Link an die Adresse des Kontos (15 Minuten gültig, nur einmal, `users.login_count`
  im Token). GET zeigt nur einen Knopf, erst POST meldet an. Antwort immer gleich, Versand erst nach der Antwort (`App::afterResponse`).
  Grenzen pro Stunde: 30 pro IP, 5 pro IP und Adresse, 20 pro Adresse. Abmeldung nach 2 Stunden ohne Aktivität (`Session::IDLE_SECONDS`).
- **Termine** (Startseite): eine Tabelle aus Terminen und Buchungen, nach Tagen gruppiert. Auf dem Handy als Karten. Der Server liefert alle
  Termine (vergangene Tage ausgeblendet), `admin.js` filtert sofort bei der Eingabe: Tag, Klassentyp, frei/gebucht/noch nicht freigeschaltet,
  Suche in allen Spalten. Der Filter bleibt im Tab (`sessionStorage`) bis zur Abmeldung.
  - Termin: bearbeiten, Löschen-Knopf direkt in der Zeile. Ist er gebucht, erst Warnung mit Namen, dann Absage per Mail und Löschung.
    Hinweis auf fehlende Adresse und Nachrichtenfeld nur, wenn sie zutreffen.
  - Buchung: bearbeiten, absagen (Zeitslot bleibt und wird frei), auf freien Termin verschieben, von Hand anlegen
    (E-Mail optional, für telefonische Anmeldungen). Absage und Verschieben lösen immer eine Mail aus, wenn eine Adresse
    vorliegt, mit optionaler Nachricht der Schule. Die Absage enthält einen Link für eine neue Buchung.
  - Auswahl: Klick auf eine Zeile (nicht auf „Aktionen“), mit gedrückter Maustaste über mehrere Zeilen und Tage, am Rand scrollt
    die Seite mit. In der Spalte „Buchung“ lässt sich weiterhin Text markieren.
  - Sammelaktionen: Leiste am unteren Bildschirmrand, ab zwei ausgewählten Terminen. Löschen (gleiche Warnung und Mails),
    „buchbar ab“, Raum oder Klassentypen setzen, je in einem Dialog.
- **Termine anlegen**, Dialog auf derselben Seite: Datum, Startzeit, Endzeit, Dauer, Raum, Klassentypen (mehrere möglich),
  „buchbar ab“ (optional). Alles mit der letzten Eingabe vorbelegt. Knopf oder Eingabetaste legt sofort alle Termine im
  Zeitraum an, ein kürzerer Rest entfällt. Keine Pausen: Zeiträume getrennt anlegen oder Termine löschen.
  Überschneidungen im selben Raum werden übersprungen und gemeldet.
- **Export** der angezeigten Termine (`ids` per POST): CSV (UTF-8 mit BOM, Semikolon, Schutz vor Formel-Injektion) und druckbare Tagesliste.
- **Texte**: Willkommenstext, Zusatztext der Bestätigungsmail, Datenschutzhinweise, je Sprache. WYSIWYG mit Trix
  (fett, Link, Listen, Absätze). Leere Sprache fällt auf Deutsch zurück und wird als „nicht übersetzt“ markiert.
  Die Übersicht zeigt nur die deutschen Texte, andere Sprachen wählt man auf der Bearbeitungsseite. Übersetzungen, die älter sind
  als der deutsche Text, gelten als „ggf. nicht aktuell“. Unverändertes Speichern bestätigt eine Übersetzung als aktuell,
  beim deutschen Text ändert es das Datum nicht.
- **Einstellungen**: Buchungszeitraum (Beginn, Ende), Buchung pausieren, Vorlauf in Stunden (Vorgabe 2), Löschfrist in Tagen (Vorgabe 60),
  Klassentypen mit Namen je Sprache (bei uns Regelzweig und Bilingualzweig), Reihenfolge per Pfeilknopf. Hinweis zum Cronjob nur, wenn keiner läuft.
- **Konten** `/admin/konten`: nur E-Mail-Adressen, anlegen und löschen (nicht das eigene). Alle haben vollen Zugriff.
- **Ersteinrichtung und Notzugang** `/admin/setup`: nur wenn `setup_token` in `config.php` gesetzt ist (mindestens 20 Zeichen). Meldet mit Token und
  Adresse an und legt das Konto bei Bedarf an. Die Einstellungen warnen, solange das Token gesetzt ist.

## 6. Verzeichnisse und Deployment

```
public/                ← Dokumentenstamm der Domain, als einziger Ordner aus dem Web erreichbar
  index.php            Front-Controller
  .htaccess            Rewrite auf index.php, Security-Header für statische Dateien
  branding/            logo.*, favicon.* (Inhalt in .gitignore)
  assets/              css/, js/, icons/, trix/, img/
app/
  .htaccess            Require all denied (falls der Dokumentenstamm falsch eingestellt ist)
  src/                 PSR-4 Anmeldung\
  templates/           *.latte, Teiltemplates beginnen mit _
  lang/                de.php en.php tr.php ar.php uk.php pl.php
  migrations/          001_init.php … (geben SQL-Anweisungen als Array zurück)
vendor/                Composer, in .gitignore
cache/                 übersetzte Templates, legt die Anwendung selbst an, in .gitignore
composer.json  composer.lock
config.example.php     nur Vorlage, Vorgabewerte stehen in Config::DEFAULTS. config.php ist in .gitignore und wird nie überschrieben
cron.php               nur Kommandozeile: Erinnerungen und Aufräumen
compose.yaml           Entwicklung: PHP 8.6 + Apache, MariaDB, Mailpit
docker/  tests/  README.md   nicht für den Server nötig
```

- Deployment: `app/`, `public/`, `composer.*` und `cron.php` auf den Server kopieren, dort Composer in Plesk
  ausführen (ohne Entwicklungspakete). Dokumentenstamm der Domain ist `public/`. Keine Kommandozeile auf dem Server nötig.
- Lokal nie eine `config.php` anlegen (würde beim Kopieren die des Servers überschreiben). Entwicklung: `docker/config.php`.
- `config.php` gibt ein Array zurück.
- Migrationen laufen beim ersten Aufruf nach einem Update automatisch, geschützt durch `GET_LOCK`.
- Regelmäßige Aufgaben (`Service\Maintenance`: Erinnerungen, Löschfristen, alte Zähler): Cronjob alle 15 Minuten über
  `php cron.php` oder `GET /cron/{cron_token}`. Ohne Cronjob stoßen normale Aufrufe sie höchstens alle 15 Minuten an, dann
  ist der Zeitpunkt der Erinnerungen nicht garantiert.
- Nötige PHP-Erweiterungen: pdo_mysql, intl, mbstring, dom, sodium.

## 7. Datenbank (InnoDB, utf8mb4)

```
users          id, email UNIQUE, login_count, created_at, last_login_at
settings       name PK, value
content_texts  text_key, lang, html, updated_at             PK(text_key, lang)
categories     id, position, names JSON {"de": "Regelzweig", …}
slots          id, starts_at, ends_at, room, bookable_from NULL (= ab Beginn des Buchungszeitraums)
               UNIQUE(room, starts_at), INDEX(starts_at)
slot_categories slot_id → slots, category_id → categories   PK(slot_id, category_id), ON DELETE CASCADE
bookings       id, slot_id UNIQUE → slots, category_id NULL, guardian_name, email NULL, email_normalized NULL,
               phone, child_names, lang, note, reminded_at NULL, mail_failed, created_at, updated_at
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
- Templates sind Latte 3 (`Service\View`) mit `{$t('key', […])}` zum Übersetzen. Latte escapt automatisch. `|noescape` nur für bereinigtes HTML und die
  geprüfte Akzentfarbe, `tests/Unit/TemplateTest.php` listet jede erlaubte Stelle auf und übersetzt alle Templates.
  Seiten beginnen mit `{layout '../layout.latte'}`, `{varType …}` für ihre Variablen und `{block content}`.
  Dynamische Attribute ohne Anführungszeichen: `value={$x}`, `null` und `false` lassen das Attribut weg (`checked={$bool}`).
- Latte übersetzt geänderte Templates von selbst neu (Vergleich des Inhalts). Ist `cache/` nicht beschreibbar, läuft alles, nur langsamer.
- `App` ist der Einstieg: `$app->slots`, `->bookings`, `->settings`, `->booking` (BookingService), `->now` … Nie `new DateTime()`
  für „jetzt“, immer `$app->now`. Admin-Texte stehen direkt in den Templates, Elterntexte nur in `lang/`.
- Controller erweitern `Controller\Controller`. Aktionen: `aktion(Request $request, …Pfadparameter): Response`. Routen stehen in
  `Http\Router`. Login und CSRF prüft `App` zentral, Admin-Formulare enthalten nur `{$csrf->field()}`.
  Nach jedem erfolgreichen POST weiterleiten (`Response::redirect`), Fehler im Formular mit Status 422 anzeigen.
- Gemeinsame Template-Variablen: `$t`, `$url`, `$config`, `$request`, `$csrf`, `$auth`, `$now`, `$nonce`. Teiltemplates (`{include '_x.latte', …}`) sehen auch die Variablen der Seite,
  aber nicht die mit `{var}` angelegten.
- Neue Sprachfeatures (Pipe, Partial Application, Property Hooks, `clone with`) dort, wo sie den Code klarer machen.
- Abhängigkeiten: `phpmailer/phpmailer`, `symfony/html-sanitizer`, `latte/latte`; Entwicklung: PHPUnit, PHPStan (Level 8).
  Trix kennt keine Absätze: `admin.js` und `HtmlSanitizer` wandeln Leerzeilen in `<p>` um und zurück. Trix 2 und einzelne Tabler-Icons (beide MIT) liegen im Repo. Weitere Abhängigkeiten nur nach Rücksprache.
- CSS: eine Datei mit Nesting, `@layer`, Custom Properties, logischen Eigenschaften (wegen Arabisch) und Dark Mode.
  Schrift: `system-ui`, deckt alle Schriftsysteme ohne Download ab. Akzentfarbe aus der Konfiguration (Broich: `#2B5CBC`).

### Gestaltungsbausteine
Semantisches HTML zuerst, keine `style`-Attribute (CSP). Klassen, die alle Templates verwenden:
- `card`, `actions` (Knopfreihe), `button` auf Links, `button-secondary`, `button-danger`, `badge` mit `data-kind`
- `notice` mit `data-kind="info|success|warning|error"`, `visually-hidden`, `honeypot`, `icon`
- Formularfeld: `<div class="field"><label><input><p class="hint"><p class="error">`, Fehler per
  `<input n:attr="...invalid($errors, 'name')">`, das auf die Meldung mit `id="name-error"` zeigt (im Admin-Bereich `{include '../_error.latte', name: 'name'}`). Gruppe: `<fieldset class="field">` mit `<legend>`. Nebeneinander: `fields`
- Auswahl für Eltern: `<ul class="choices"><li><a>Titel<small>Zusatz</small></a></li></ul>`, kompakt für Uhrzeiten: `choices times`
- Übersicht: `<dl class="summary">`, jedes Paar in `<div>`. Fortschritt: `<p class="step">`
- Knopfreihe der Buchungsschritte: `actions step-buttons`, zurück links, weiter rechts
- Terminliste: ein `<tbody>` pro Termin, gebuchte haben eine zweite Zeile mit Buchung und zugehörigen Aktionen
- Tabellen: `<table class="cards">`, jede `<td data-label="…">` wird auf dem Handy zur Karte
- Werkzeugleiste und Filter: `toolbar`. Text aus dem Editor: `prose`
- Selten gebrauchte Formulare und Rückfragen im Admin-Bereich: `<dialog id aria-labelledby>`, geöffnet und geschlossen über
  `<button type="button" command="show-modal|close" commandfor="…">`. Bei Fehlern gibt der Server `open` aus, `admin.js` macht den Dialog modal.
- Icons (`{icon('name')}`): alert, arrow-down, arrow-left, arrow-right, arrow-up, calendar, check, clock, download, edit, language, logout, mail,
  map-pin, plus, printer, settings, text, trash, user, users, x

### Sprachen
de (Fallback), en, tr, ar (RTL), uk, pl. Reihenfolge: `?lang=` → `Accept-Language` → de. Die Wahl wandert in den Links
mit, daher kein Cookie. Datumsangaben über `IntlDateFormatter`. Eltern-Mails in der Sprache der Eltern.
Eine weitere Sprache ist eine weitere Datei in `lang/`.

### Sicherheit
- CSP ohne `unsafe-inline`: `default-src 'none'`, sonst nur `'self'`; Nonce für Trix und die Akzentfarbe.
- `Referrer-Policy: no-referrer` (Token in URLs), `X-Robots-Tag: noindex` außer auf der Startseite, `Cache-Control: no-store`.
- Admin: Session-Cookie `HttpOnly; Secure; SameSite=Strict`, Session-ID nach Login erneuern, CSRF-Token in jedem Formular,
  Login-Links siehe Abschnitt 5.
- `REMOTE_ADDR` verwenden. `X-Forwarded-For` nur, wenn der Absender in `trusted_proxies` steht.
- Namen nie in URLs: Das Filterformular der Terminliste wird nie abgeschickt (`method="dialog"`).
- Scheitert eine Mail, erfährt es die Schule (`BookingService::$undelivered`, `bookings.mail_failed`), Eltern sehen einen Hinweis.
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

## 11. Nicht in Version 1

Kalenderdatei (.ics), CSV-Import von Terminen, Rollen und Rechte, Warteliste.

Lizenz: MIT (Logo und Favicon der Schule gehören nicht zum Repo).

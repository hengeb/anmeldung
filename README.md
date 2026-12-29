# Anmeldung zur Anmeldung

## 1. Was es ist

Webanwendung, mit der Eltern einen Termin für das Anmeldegespräch an einer Schule buchen. Die Buchung beginnt mit einem Link, der an die E-Mail-Adresse der Eltern geschickt wird. Erst danach wird ein Termin gewählt. Die Erprobungsstufenleitung legt Termine, Klassentypen und Texte in einem Admin-Bereich an und verwaltet Buchungen dort. Die Anwendung läuft auf gewöhnlichem Webspace mit PHP und MariaDB, ohne Framework und ohne Build-Schritt.

Repository: github.com/hengeb/anmeldung

### Funktionen

- Buchung per E-Mail-Link, ohne Konto und ohne JavaScript für Eltern.
- Bestätigungsmail mit Tag, Uhrzeit, Raum und Verwaltungslink, Erinnerungsmail 24 Stunden vor dem Termin.
- Eltern können ihre Buchungen einsehen, ihre Angaben korrigieren und stornieren. Den Klassentyp können sie wechseln, wenn er zur gebuchten Zeit möglich ist. Ist dafür ein anderer Raum nötig, bekommen sie eine Mail.
- Mehrere Buchungen pro Familie, z. B. für Geschwister. Name und Telefonnummer sind dann vorausgefüllt.
- Klassentypen, die frei konfigurierbar sind und mehreren Terminen zugeordnet werden können.
- Buchungszeitraum mit eigenen Meldungen vor, während und nach dem Zeitraum. Buchungen können pausiert werden. Mit der Adresse eines Verwaltungskontos lässt sich zum Testen auch außerhalb des Zeitraums buchen.
- Termine in Serie anlegen, einzeln oder gesammelt ändern und löschen. Buchungen von Hand anlegen, verschieben und absagen. Absagen und Verschieben lösen eine Mail an die Eltern aus.
- Mail an die Verwaltung, sobald der letzte freie Termin eines Klassentyps gebucht wurde.
- Export als CSV und druckbare Tagesliste.
- Texte und Datenschutzhinweise je Sprache, mit einfachem Editor.
- Sprachen: Deutsch, Englisch, Türkisch, Arabisch, Ukrainisch, Polnisch.

## 2. Voraussetzungen

- PHP 8.6 mit den Erweiterungen `pdo_mysql`, `intl`, `mbstring`, `dom` und `sodium`.
- MariaDB mit InnoDB und utf8mb4.
- Apache mit `mod_rewrite` und aktivierten `.htaccess`-Dateien, oder nginx mit eigenen Regeln (siehe Abschnitt 5).
- Ein SMTP-Zugang zum Versand der Mails. Vorgabe ist Port 587 mit STARTTLS. Zu Beginn der Buchung fallen in kurzer Zeit viele Mails an, pro Familie mindestens zwei. Vorher beim Maildienst nach Versandgrenzen fragen.
- Eine eigene (Sub-)Domain. Die Anwendung darf nicht in einem Unterordner laufen, weil die Rewrite-Regeln von der Wurzel ausgehen.
- Zugriff auf einen Cronjob (Befehlszeile oder URL), siehe Schritt 6 der Installation.
- Composer auf dem Server (z. B. über Plesk) oder auf dem eigenen Rechner.
- Der Dokumentenstamm der Domain muss sich auf einen Unterordner einstellen lassen.

## 3. Installation

1. In den Ordner der (Sub-)Domain auf dem Webspace kopieren: `app/`, `public/`, `composer.json`, `composer.lock` und `cron.php`. Die versteckten Dateien `.htaccess` (in `app/` und in `public/`) gehören dazu. In Dateiprogrammen dafür versteckte Dateien anzeigen. `docker/`, `tests/` und die übrigen Dateien braucht der Server nicht.

   Dann den **Dokumentenstamm** der Domain auf den Unterordner `public` stellen (Plesk: „Hosting-Einstellungen“). Nur dieser Ordner darf aus dem Web erreichbar sein. Der Ordner muss `public` heißen.

2. Die Abhängigkeiten installieren, ohne Entwicklungspakete. Sie landen im Ordner `vendor`. Entweder mit der Composer-Funktion des Webhostings (z. B. in Plesk, mit PHP 8.6) oder auf der Befehlszeile:

   ```
   composer install --no-dev -o
   ```

   Steht auf dem Server kein Composer zur Verfügung, den Befehl auf dem eigenen Rechner ausführen und den Ordner `vendor` mitkopieren.

   Die Anwendung legt neben `app/` selbst den Ordner `cache` für übersetzte Templates an. Darf sie dort nicht schreiben, funktioniert sie trotzdem, nur etwas langsamer. Der Ordner lässt sich jederzeit gefahrlos löschen.

3. `config.example.php` als `config.php` neben `app/` und `public/` auf den Server kopieren und ausfüllen. Pflicht sind `app_key`, `base_url`, `school.name`, `database.name`, `database.user`, `mail.host` und `mail.from`. Fehlt davon etwas, startet die Anwendung nicht und nennt die Angabe im Fehlerprotokoll. Alles andere bekommt sonst den Vorgabewert:
   - `app_key`: mindestens 32 zufällige Zeichen, z. B. mit `openssl rand -hex 32`. Eine Änderung macht alle verschickten Links ungültig.
   - `setup_token`: Zugang ohne E-Mail, siehe Schritt 5. Mindestens 20 zufällige Zeichen, z. B. mit `openssl rand -hex 32`.
   - `cron_token`: nur für den Cronjob per URL, z. B. ebenfalls mit `openssl rand -hex 32`. Leer bedeutet abgeschaltet.
   - `base_url`, `timezone`, `school` (Name, Akzentfarbe, Website, Impressum), `database`, `mail`, `limits`, `trusted_proxies`.

   Die Datei `config.php` wird bei Updates nie überschrieben und ist nicht Teil des Repositorys.

4. Logo und Favicon in `public/branding/` ablegen. Die Dateinamen müssen zu `school.logo` und `school.favicon` in `config.php` passen (Vorgabe: `branding/logo.png` und `branding/favicon.ico`). Ohne Logo erscheint der Schulname.

5. Im Browser `https://<Domain>/admin/setup` aufrufen und mit `setup_token` und der eigenen E-Mail-Adresse anmelden. Dabei wird das erste Konto angelegt. Danach den Wert `setup_token` in `config.php` leeren, sonst bleibt dieser Zugang offen.

   Künftig meldet man sich unter `/admin` ohne Passwort an: Die Anwendung schickt einen Link an die Adresse des Kontos. Er gilt 15 Minuten und nur einmal. Kommen keine Mails an, dient `/admin/setup` als Notzugang: `setup_token` wieder setzen, anmelden, danach leeren.

   Nach 2 Stunden ohne Aktivität endet die Anmeldung. Bei manchen Webhosting-Angeboten werden Sitzungen früher gelöscht. Endet sie schon nach etwa 24 Minuten, in den PHP-Einstellungen `session.gc_maxlifetime` auf mindestens 7200 setzen.

6. Cronjob alle 15 Minuten einrichten. Entweder die Befehlszeile:

   ```
   */15 * * * * php /pfad/zu/cron.php
   ```

   oder die URL, mit `cron_token` aus `config.php`:

   ```
   */15 * * * * curl -fsS https://<Domain>/cron/<cron_token>
   ```

   `cron.php` läuft nur auf der Befehlszeile. Der Cronjob versendet die Erinnerungen und führt die Löschfristen aus. Ohne Cronjob stoßen normale Seitenaufrufe diese Aufgaben höchstens alle 15 Minuten an. Dann ist der Zeitpunkt der Erinnerungen nicht garantiert.

7. Die Datenbanktabellen legt die Anwendung über ihre Migrationen an. Die Migrationen laufen beim ersten Aufruf automatisch.

8. Danach im Admin-Bereich (`/admin`) einrichten:
   - **Einstellungen**: Klassentypen mit Namen je Sprache (z. B. Regelzweig, Bilingualzweig). Ohne Klassentypen entfällt der Schritt bei den Eltern. Bei nur einem Typ wird er übersprungen. Außerdem Buchungszeitraum, Vorlauf in Stunden (Vorgabe 2) und Löschfrist in Tagen (Vorgabe 60).
   - **Texte**: Willkommenstext, Zusatztext der Bestätigungsmail und Datenschutzhinweise, je Sprache. Andere Sprachen wählt man beim Bearbeiten eines Textes. Eine leere Sprache fällt auf Deutsch zurück und wird als „nicht übersetzt“ markiert, eine Übersetzung, die älter ist als der deutsche Text, als „ggf. nicht aktuell“. Die Datenschutzhinweise vor dem Start ausfüllen, beide Formulare für Eltern verlinken darauf.
   - **Termine**: Datum, Startzeit, Endzeit, Dauer, Raum und Klassentypen eingeben. Der Knopf oder die Eingabetaste legt alle Termine im Zeitraum an. Pausen gibt es nicht. Zeiträume werden getrennt angelegt oder Termine danach gelöscht. Vor dem Löschen eines gebuchten Termins erscheint eine Warnung mit dem Namen.
   - **Einstellungen, Verbindung**: Prüfen, ob dort die eigene öffentliche IP-Adresse steht. Falls nicht, steht ein Proxy davor. Seine Adresse gehört in `trusted_proxies`, sonst teilen sich alle Eltern dieselbe IP-Grenze.
   - **Konten**: weitere Konten mit einer E-Mail-Adresse anlegen. Alle Konten haben vollen Zugriff und bekommen eine Mail, wenn ein Klassentyp ausgebucht ist. Wer Zugriff auf eines dieser Postfächer hat, kann sich anmelden.

## 4. Aktualisieren

1. Datenbank sichern.
2. Die Dateien aus Schritt 1 der Installation neu kopieren. `config.php` und der Inhalt von `public/branding/` bleiben dabei erhalten. Beide liegen nicht im Repository. Neue Einstellungen stehen in `config.example.php`. In `config.php` gehören sie nur, wenn die Vorgabe nicht passt.
3. Composer erneut ausführen (Schritt 2 der Installation), wenn sich `composer.json` oder `composer.lock` geändert hat. Bis das erledigt ist, kann die Seite kurz nicht erreichbar sein.
4. Die Seite aufrufen. Die Datenbank wird über die Migrationen automatisch angepasst.

## 5. nginx ohne `.htaccess`

Unter Apache ist `public/.htaccess` nötig: Sie leitet alle Adressen, zu denen es keine Datei gibt, an `index.php` weiter. Ohne sie funktioniert nur die Startseite. Das gilt auch unter Plesk, wenn nginx nur vor Apache geschaltet ist.

Läuft die Seite ganz ohne Apache, wirkt die Datei nicht, und die Regeln gehören in die Serverkonfiguration von nginx. Das folgende Beispiel sperrt außerdem versteckte Dateien, bis auf `.well-known` für die Erneuerung von Zertifikaten. Die Werte für Domain, Dokumentenwurzel und PHP-FPM-Socket anpassen:

```nginx
server {
    listen 443 ssl;
    server_name anmeldung.example.org;
    root /var/www/anmeldung/public;
    index index.php;

    location ~ /\.(?!well-known/) { deny all; }

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
}
```

## 6. Datenschutz

Die Anwendung speichert:

- **Buchungen**: Name der erziehungsberechtigten Person, Telefonnummer, Name des Kindes bzw. der Kinder, optional E-Mail-Adresse (z. B. bei telefonischer Anmeldung), optional eine Notiz, Sprache, Klassentyp, Termin.
- **Zugangslinks**: Die E-Mail-Adresse steckt verschlüsselt und signiert im Link. Vor der Buchung speichert der Server von den Eltern nur die Zähler für die Grenzen (siehe unten).
- **Verwaltungskonten**: E-Mail-Adresse, Zeitpunkt der letzten Anmeldung. Passwörter gibt es nicht.
- **Zähler für die Grenzen**: IP-Adressen und E-Mail-Adressen nur als HMAC mit Tagesdatum. Löschung nach 24 Stunden.

Weitere Regeln:

- Buchungen und Termine werden nach Ablauf der Löschfrist hinter dem Terminende gelöscht (Vorgabe 60 Tage).
- Eltern bekommen keine Cookies. Der Admin-Bereich setzt ein Session-Cookie.
- Keine externen Ressourcen, kein Tracking, keine externen Dienste. Mails gehen über den konfigurierten SMTP-Server.
- Personenbezogene Daten werden nicht ins Log geschrieben.

Dies ist keine Rechtsberatung. Die Schule muss selbst prüfen, ob die Angaben und Löschfristen zu ihrer Datenschutzerklärung passen und welche Verträge für Webhosting und Mailversand nötig sind.

## 7. Schutz vor Massenbuchung

Die Grenzen stehen im Abschnitt `limits` von `config.php`. Die Vorgaben sind:

- `bookings_per_email` (4): künftige Buchungen pro normalisierter Adresse.
- `links_per_email_and_hour` (3): Link-Mails pro Adresse und Stunde.
- `links_per_email_and_day` (20): Link-Mails pro Adresse und Tag.
- `links_per_ip_and_hour` (40): Link-Anfragen pro IP und Stunde.
- `bookings_per_ip_and_day` (30): Buchungen pro IP und Tag.

Es gibt keine Grenze pro Mail-Domain. Zusätzlich halten ein verstecktes Feld und eine Mindestzeit von 2 Sekunden einfache Bots vom Link-Formular ab. In der Verwaltung lässt sich die Buchung pausieren, und Termine lassen sich samt Buchungen gesammelt löschen. Ein Restrisiko bleibt: Wer viele echte Postfächer und viele IP-Adressen hat, kann mehrere Termine buchen.

## 8. Entwicklung

Die Entwicklungsumgebung läuft in Docker:

```
docker compose up -d                        # App: http://localhost:8086, Mailpit: http://localhost:8087
docker compose exec app composer install
docker compose exec app composer test:unit
docker compose exec app composer test:db
docker compose exec app composer stan
```

Die Konfiguration der Entwicklungsumgebung ist `docker/config.php`. Lege lokal keine `config.php` an, sie würde beim Kopieren die Datei auf dem Server überschreiben.

Die Ports sind nur an 127.0.0.1 gebunden. Die Zugangsdaten in `compose.yaml` sind absichtlich trivial und nur für die Entwicklung gedacht.

Der Container läuft mit der `UID` und `GID` 1000. Wenn das eigene Systemkonto nicht 1000 hat, `UID` und `GID` in einer `.env`-Datei neben `compose.yaml` setzen. Sonst gehören die erzeugten Dateien einem anderen Systemkonto.

## 9. Weitere Sprache hinzufügen

1. Eine Datei `app/lang/<Kürzel>.php` anlegen. Als Vorlage dient `de.php`. Alle Sprachdateien haben dieselben Schlüssel und Platzhalter.
2. In `app/src/Service/Translator.php` im Array `Translator::LANGUAGES` einen Eintrag ergänzen, z. B. `'fr' => 'Français'`.

Texte und Klassentypen im Admin-Bereich bekommen danach ein Feld für die neue Sprache. Arabisch wird von rechts nach links dargestellt. Die Oberfläche des Admin-Bereichs ist nur auf Deutsch.

## 10. Lizenz

Das Projekt steht unter der MIT-Lizenz (Datei `LICENSE`). Der Texteditor Trix 2 und einzelne Tabler-Icons, die im Repository liegen, stehen ebenfalls unter der MIT-Lizenz. Logo und Favicon der Schule gehören nicht zum Repository.

<?php

// Vorlage: kopieren nach config.php und anpassen. config.php wird bei Updates nie überschrieben.
// Die Anwendung liest diese Datei nicht, die Vorgaben stehen in app/src/Config.php.
return [
    // Mindestens 32 zufällige Zeichen, z. B. aus: openssl rand -hex 32
    // Eine Änderung macht alle bereits verschickten Links ungültig.
    'app_key' => '',

    // Zugang ohne E-Mail unter /admin/setup: für das erste Konto und für den Notfall, wenn keine Mails ankommen.
    // Mindestens 20 zufällige Zeichen, z. B. aus: openssl rand -hex 32. Danach leeren.
    'setup_token' => '',

    // Für Cronjobs per URL: https://…/cron/<cron_token>. Leer = abgeschaltet.
    // Nur Buchstaben und Ziffern, z. B. aus: openssl rand -hex 32
    'cron_token' => '',

    'base_url' => 'https://anmeldung.example.org',
    'timezone' => 'Europe/Berlin',

    'school' => [
        'name' => 'Musterschule',
        'accent_color' => '#2B5CBC',
        'logo' => 'branding/logo.png',
        'favicon' => 'branding/favicon.ico',
        'website' => 'https://www.example.org',
        'imprint_url' => 'https://www.example.org/impressum',
    ],

    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'anmeldung',
        'user' => 'anmeldung',
        'password' => '',
    ],

    'mail' => [
        'host' => 'smtp.example.org',
        'port' => 587,
        'encryption' => 'tls', // tls (STARTTLS), ssl oder leer
        'user' => '',
        'password' => '',
        'from' => 'anmeldung@example.org',
        'from_name' => 'Musterschule', // leer = Name der Schule
        'reply_to' => '', // leer = from
    ],

    'limits' => [
        'bookings_per_email' => 4,
        'links_per_email_and_hour' => 3,
        'links_per_email_and_day' => 20,
        'links_per_ip_and_hour' => 40,
        'bookings_per_ip_and_day' => 30,
    ],

    // IP-Adressen vorgeschalteter Proxys, deren X-Forwarded-For vertraut wird
    'trusted_proxies' => [],
];

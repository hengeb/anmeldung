<?php

// Nur für die Entwicklung mit Docker.
return [
    // Mindestens 32 zufällige Zeichen, z. B. aus: openssl rand -base64 32
    // Eine Änderung macht alle bereits verschickten Links ungültig.
    'app_key' => 'nur-fuer-die-entwicklung-0123456789abcdef',

    // Zugang ohne E-Mail unter /admin/setup
    'setup_token' => 'nur-fuer-die-entwicklung',

    // Für Cronjobs per URL: https://…/cron/<cron_token>. Leer = abgeschaltet.
    'cron_token' => 'cron',

    'base_url' => 'http://localhost:8086',
    'timezone' => 'Europe/Berlin',

    'school' => [
        'name' => 'Gymnasium Broich',
        'accent_color' => '#2B5CBC',
        'logo' => 'branding/logo.png',
        'favicon' => 'branding/favicon.ico',
        'website' => 'https://www.example.org',
        'imprint_url' => 'https://www.example.org/impressum',
    ],

    'database' => [
        'host' => 'db',
        'port' => 3306,
        'name' => 'anmeldung',
        'user' => 'anmeldung',
        'password' => 'anmeldung',
    ],

    'mail' => [
        'host' => 'mail',
        'port' => 1025,
        'encryption' => '', // tls (STARTTLS), ssl oder leer
        'user' => '',
        'password' => '',
        'from' => 'anmeldung@example.org',
        'from_name' => 'Gymnasium Broich',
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

<?php

declare(strict_types=1);

namespace Anmeldung;

final readonly class Config
{
    /** Used for everything missing in config.php, so updates may add options safely. Keep config.example.php in step. */
    public const array DEFAULTS = [
        'app_key' => '',
        'setup_token' => '',
        'cron_token' => '',
        'base_url' => '',
        'timezone' => 'Europe/Berlin',
        'school' => [
            'name' => '',
            'accent_color' => '#2B5CBC',
            'logo' => 'branding/logo.png',
            'favicon' => 'branding/favicon.ico',
            'website' => '',
            'imprint_url' => '',
        ],
        'database' => ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'password' => ''],
        'mail' => [
            'host' => '',
            'port' => 587,
            'encryption' => 'tls',
            'user' => '',
            'password' => '',
            'from' => '',
            'from_name' => '',
            'reply_to' => '',
        ],
        'limits' => [
            'bookings_per_email' => 4,
            'links_per_email_and_hour' => 3,
            'links_per_email_and_day' => 20,
            'links_per_ip_and_hour' => 40,
            'bookings_per_ip_and_day' => 30,
        ],
        'trusted_proxies' => [],
    ];

    /**
     * @param array{name: string, accent_color: string, logo: string, favicon: string, website: string, imprint_url: string} $school
     * @param array{host: string, port: int, name: string, user: string, password: string} $database
     * @param array{host: string, port: int, encryption: string, user: string, password: string, from: string, from_name: string, reply_to: string} $mail
     * @param array{bookings_per_email: int, links_per_email_and_hour: int, links_per_email_and_day: int, links_per_ip_and_hour: int, bookings_per_ip_and_day: int} $limits
     * @param list<string> $trustedProxies
     */
    private function __construct(
        public string $rootDir,
        public string $appKey,
        public string $setupToken,
        public string $cronToken,
        public string $baseUrl,
        public string $timezone,
        public array $school,
        public array $database,
        public array $mail,
        public array $limits,
        public array $trustedProxies,
    ) {
    }

    public static function load(string $file): self
    {
        $values = array_replace_recursive(self::DEFAULTS, require $file);

        if (strlen($values['app_key']) < 32) {
            throw new \RuntimeException('config.php: app_key muss mindestens 32 Zeichen lang sein.');
        }
        if ($values['setup_token'] !== '' && strlen($values['setup_token']) < 20) {
            throw new \RuntimeException('config.php: setup_token muss leer oder mindestens 20 Zeichen lang sein.');
        }
        if (preg_match('/^[A-Za-z0-9_-]*$/D', $values['cron_token']) !== 1) {
            throw new \RuntimeException('config.php: cron_token darf nur Buchstaben, Ziffern, _ und - enthalten.');
        }
        if (preg_match('/^#[0-9a-f]{6}$/i', $values['school']['accent_color']) !== 1) {
            throw new \RuntimeException('config.php: accent_color muss die Form #RRGGBB haben.');
        }

        $required = [
            'base_url' => $values['base_url'],
            'school.name' => $values['school']['name'],
            'database.name' => $values['database']['name'],
            'database.user' => $values['database']['user'],
            'mail.host' => $values['mail']['host'],
            'mail.from' => $values['mail']['from'],
        ];
        $missing = array_keys($required, '', true);
        if ($missing !== []) {
            throw new \RuntimeException('config.php: Angabe fehlt: ' . implode(', ', $missing));
        }
        if ($values['mail']['from_name'] === '') {
            $values['mail']['from_name'] = $values['school']['name'];
        }

        return new self(
            rootDir: dirname(__DIR__, 2),
            appKey: $values['app_key'],
            setupToken: $values['setup_token'],
            cronToken: $values['cron_token'],
            baseUrl: rtrim($values['base_url'], '/'),
            timezone: $values['timezone'],
            school: $values['school'],
            database: $values['database'],
            mail: $values['mail'],
            limits: $values['limits'],
            trustedProxies: array_values($values['trusted_proxies']),
        );
    }

    public function isHttps(): bool
    {
        return str_starts_with($this->baseUrl, 'https://');
    }

    /** URL path of the logo or favicon, null if the file is not installed. */
    public function brandingUrl(string $key): ?string
    {
        $path = $this->school[$key] ?? '';

        return $path !== '' && is_file("$this->rootDir/public/$path") ? "/$path" : null;
    }
}

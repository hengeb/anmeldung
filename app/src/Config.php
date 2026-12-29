<?php

declare(strict_types=1);

namespace Anmeldung;

final readonly class Config
{
    /**
     * @param array{name: string, accent_color: string, logo: string, favicon: string, website: string, imprint_url: string} $school
     * @param array{host: string, port: int, name: string, user: string, password: string} $database
     * @param array{host: string, port: int, encryption: string, user: string, password: string, from: string, from_name: string, reply_to: string} $mail
     * @param array{bookings_per_email: int, links_per_email_and_hour: int, links_per_ip_and_hour: int, bookings_per_ip_and_day: int} $limits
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

    /** Missing entries fall back to config.example.php, so updates may add options safely. */
    public static function load(string $file): self
    {
        $values = array_replace_recursive(require dirname(__DIR__, 2) . '/config.example.php', require $file);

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

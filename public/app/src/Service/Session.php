<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Session of the admin area. Families never get one. With $native = false it lives in memory (tests). */
final class Session
{
    /** The login ends after this time without a request. */
    public const int IDLE_SECONDS = 7200;

    /** @var array<string, mixed> */
    private array $memory = [];

    public function __construct(
        private readonly bool $secure,
        private readonly bool $native = true,
    ) {
    }

    public function get(string $key): mixed
    {
        $this->start();

        return $this->native ? ($_SESSION[$key] ?? null) : ($this->memory[$key] ?? null);
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        if ($this->native) {
            $_SESSION[$key] = $value;
        } else {
            $this->memory[$key] = $value;
        }
    }

    /**
     * Message shown once on the next page.
     *
     * @param 'success'|'error'|'warning'|'info' $kind
     */
    public function flash(string $kind, string $message): void
    {
        $this->set('flash', [...($this->get('flash') ?? []), [$kind, $message]]);
    }

    /** @return list<array{string, string}> kind and message */
    public function takeFlashes(): array
    {
        $flashes = $this->get('flash') ?? [];
        $this->set('flash', []);

        return $flashes;
    }

    /** Drops all data and changes the id, against session fixation. */
    public function reset(): void
    {
        $this->start();
        if ($this->native) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $this->memory = [];
    }

    private function start(): void
    {
        if ($this->native && session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'name' => $this->secure ? '__Host-anmeldung' : 'anmeldung',
                'cookie_secure' => $this->secure,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Strict',
                'cookie_path' => '/',
                'use_strict_mode' => true,
                'gc_maxlifetime' => self::IDLE_SECONDS, // PHP would delete idle sessions after 24 minutes
                'cache_limiter' => '',
            ]);
        }
    }
}

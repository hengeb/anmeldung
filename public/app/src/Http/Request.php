<?php

declare(strict_types=1);

namespace Anmeldung\Http;

final readonly class Request
{
    /**
     * @param array<mixed> $query
     * @param array<mixed> $post
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public string $ip = '127.0.0.1',
        public string $acceptLanguage = '',
    ) {
    }

    /** @param list<string> $trustedProxies */
    public static function fromGlobals(array $trustedProxies = []): self
    {
        $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');

        return new self(
            method: $_SERVER['REQUEST_METHOD'] ?? 'GET',
            path: '/' . trim(rawurldecode($path === false ? '/' : $path), '/'),
            query: $_GET,
            post: $_POST,
            ip: self::clientIp($_SERVER, $trustedProxies),
            acceptLanguage: $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
        );
    }

    /**
     * Walks X-Forwarded-For from the right and returns the first address that is not a trusted proxy.
     *
     * @param array<mixed> $server
     * @param list<string> $trustedProxies
     */
    public static function clientIp(array $server, array $trustedProxies): string
    {
        $ip = (string) ($server['REMOTE_ADDR'] ?? '');
        $forwarded = array_map(trim(...), explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? '')));

        while (in_array($ip, $trustedProxies, true) && $forwarded !== []) {
            $next = array_pop($forwarded);
            if (filter_var($next, FILTER_VALIDATE_IP) === false) {
                break;
            }
            $ip = $next;
        }

        // IPv4 clients may appear as ::ffff:192.0.2.1
        return preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $match) === 1 ? $match[1] : $ip;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /** Trimmed string from the POST body, falling back to the query string. Arrays and invalid UTF-8 become ''. */
    public function str(string $key): string
    {
        $value = $this->post[$key] ?? $this->query[$key] ?? '';

        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    public function int(string $key): ?int
    {
        $value = filter_var($this->str($key), FILTER_VALIDATE_INT);

        return $value === false ? null : $value;
    }

    /** @return list<int> valid integers of an array field such as name="ids[]" */
    public function ints(string $key): array
    {
        $values = $this->post[$key] ?? $this->query[$key] ?? [];
        $ints = array_map(
            static fn (mixed $value): int|false => filter_var($value, FILTER_VALIDATE_INT),
            is_array($values) ? $values : [],
        );

        return array_values(array_unique(array_filter($ints, is_int(...))));
    }

    /** Parses HTML date/time inputs, e.g. dateTime('day', 'Y-m-d'). Unspecified fields are zero. */
    public function dateTime(string $key, string $format): ?\DateTimeImmutable
    {
        $value = $this->str($key);
        $date = \DateTimeImmutable::createFromFormat("!$format", $value);

        return $date !== false && $date->format($format) === $value ? $date : null;
    }
}

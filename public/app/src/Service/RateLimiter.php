<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Repository\Database;

/** Fixed-window counters. Stores only keyed hashes that change daily, never addresses. */
final readonly class RateLimiter
{
    public function __construct(
        private Database $db,
        private Crypto $crypto,
    ) {
    }

    /** Counts one hit. Returns false once the limit is exceeded. */
    public function hit(string $action, string $value, int $limit, int $seconds, \DateTimeImmutable $now): bool
    {
        $params = $this->params($action, $value, $seconds, $now);
        $this->db->execute(
            'INSERT INTO rate_limits (bucket, window_start, hits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1',
            $params,
        );

        return $this->hits($params) <= $limit;
    }

    /** Checks without counting, e.g. to count only failed logins. */
    public function isExhausted(string $action, string $value, int $limit, int $seconds, \DateTimeImmutable $now): bool
    {
        return $this->hits($this->params($action, $value, $seconds, $now)) >= $limit;
    }

    /** IPv6 customers usually get a whole /64. */
    public static function ipBucket(string $ip): string
    {
        $binary = inet_pton($ip);

        return $binary !== false && strlen($binary) === 16 ? bin2hex(substr($binary, 0, 8)) : $ip;
    }

    public function cleanup(\DateTimeImmutable $now): void
    {
        $this->db->execute('DELETE FROM rate_limits WHERE window_start < ?', [$now->modify('-24 hours')]);
    }

    /** @return array{string, \DateTimeImmutable} */
    private function params(string $action, string $value, int $seconds, \DateTimeImmutable $now): array
    {
        $midnight = $now->setTime(0, 0);
        $elapsed = $now->getTimestamp() - $midnight->getTimestamp();

        return [
            $this->crypto->hmac('rate-limit', "$action|$value|" . $now->format('Y-m-d')),
            $midnight->modify('+' . intdiv($elapsed, $seconds) * $seconds . ' seconds'),
        ];
    }

    /** @param array{string, \DateTimeImmutable} $params */
    private function hits(array $params): int
    {
        return (int) $this->db->value('SELECT hits FROM rate_limits WHERE bucket = ? AND window_start = ?', $params);
    }
}

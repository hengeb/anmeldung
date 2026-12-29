<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\Access;

/** Personal links for families. Nothing is stored: the token itself carries the encrypted address. */
final readonly class LinkToken
{
    private const string PURPOSE = 'access';

    public function __construct(
        private Crypto $crypto,
        private string $baseUrl,
    ) {
    }

    /** Absolute URL for use in mails. */
    public function url(Access $access, \DateTimeImmutable $expiresAt): string
    {
        return "$this->baseUrl/t/" . $this->create($access, $expiresAt);
    }

    public function create(Access $access, \DateTimeImmutable $expiresAt): string
    {
        return $this->crypto->seal(self::PURPOSE, ['email' => $access->email, 'lang' => $access->lang], $expiresAt);
    }

    public function read(string $token, \DateTimeImmutable $now): ?Access
    {
        $payload = $this->crypto->open(self::PURPOSE, $token, $now);

        return $payload === null ? null : new Access($payload['email'], $payload['lang']);
    }
}

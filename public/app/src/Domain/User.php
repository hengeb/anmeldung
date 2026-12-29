<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $username,
        public string $passwordHash,
        public int $sessionVersion,
        public ?\DateTimeImmutable $lastLoginAt,
    ) {
    }
}

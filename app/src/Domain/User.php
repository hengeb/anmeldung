<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $email,
        /** Part of every login link, so that each login invalidates all links sent before. */
        public int $loginCount,
        public ?\DateTimeImmutable $lastLoginAt,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

/** Content of a personal link: proves that the visitor can read mails sent to this address. */
final readonly class Access
{
    public function __construct(
        public string $email,
        public string $lang,
    ) {
    }
}

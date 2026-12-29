<?php

declare(strict_types=1);

namespace Anmeldung\Service;

final readonly class Mail
{
    public function __construct(
        public string $to,
        public string $subject,
        public string $html,
        public string $text,
    ) {
    }
}

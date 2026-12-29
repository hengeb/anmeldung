<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final readonly class SlotFilter
{
    /** @param 'free'|'booked'|null $status */
    public function __construct(
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $day = null,
        public ?int $categoryId = null,
        public ?string $status = null,
        public string $search = '',
    ) {
    }
}

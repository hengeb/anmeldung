<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final readonly class Slot
{
    /** @param list<int> $categoryIds */
    public function __construct(
        public int $id,
        public \DateTimeImmutable $startsAt,
        public \DateTimeImmutable $endsAt,
        public string $room,
        public ?\DateTimeImmutable $bookableFrom,
        public array $categoryIds,
        public ?Booking $booking = null,
    ) {
    }
}

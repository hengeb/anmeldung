<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final readonly class Booking
{
    public function __construct(
        public int $id,
        public int $slotId,
        public ?int $categoryId,
        public BookingData $data,
        public ?string $email,
        public string $lang,
        public string $note,
        public ?\DateTimeImmutable $remindedAt,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

/** The general booking period from the settings. A missing start means "not yet scheduled". */
final readonly class BookingWindow
{
    public function __construct(
        public ?\DateTimeImmutable $start,
        public ?\DateTimeImmutable $end,
        public bool $paused = false,
        public int $leadHours = 2,
    ) {
    }

    public function hasStarted(\DateTimeImmutable $now): bool
    {
        return $this->start !== null && $this->start <= $now;
    }

    public function hasEnded(\DateTimeImmutable $now): bool
    {
        return $this->end !== null && $this->end <= $now;
    }

    public function isOpen(\DateTimeImmutable $now): bool
    {
        return !$this->paused && $this->hasStarted($now) && !$this->hasEnded($now);
    }

    /** The same rules without start and end, for test bookings by the school. */
    public function withoutPeriod(): self
    {
        return new self(new \DateTimeImmutable('2000-01-01'), null, $this->paused, $this->leadHours);
    }

    public function phase(\DateTimeImmutable $now, bool $hasBookableSlots): BookingPhase
    {
        return match (true) {
            $this->hasEnded($now) => BookingPhase::Ended,
            $this->paused => BookingPhase::Paused,
            !$this->hasStarted($now) => BookingPhase::Before,
            $hasBookableSlots => BookingPhase::Open,
            default => BookingPhase::Full,
        };
    }
}

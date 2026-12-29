<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Domain\Slot;

/** All changes to bookings, including the mails they cause. Mails are sent after the database change. Paket B. */
final readonly class BookingService
{
    public function __construct(private \Anmeldung\App $app)
    {
    }

    public function phase(): BookingPhase
    {
        throw new \LogicException('TODO');
    }

    /** Books any free room at that time. */
    public function book(Access $access, ?int $categoryId, \DateTimeImmutable $startsAt, BookingData $data): BookingResult
    {
        throw new \LogicException('TODO');
    }

    /** By the family itself: only own, not yet started appointments. No mail. */
    public function cancelOwn(Access $access, int $bookingId): bool
    {
        throw new \LogicException('TODO');
    }

    /** By the school, ignoring period, limits and release dates. Sends the confirmation if there is an address. */
    public function bookManually(int $slotId, ?int $categoryId, BookingData $data, ?string $email, string $lang, string $note): bool
    {
        throw new \LogicException('TODO');
    }

    /** By the school. The slot becomes free again. Past appointments cause no mail. */
    public function cancel(int $bookingId, string $message = ''): bool
    {
        throw new \LogicException('TODO');
    }

    /** By the school. False if the target is taken. */
    public function move(int $bookingId, int $newSlotId, string $message = ''): bool
    {
        throw new \LogicException('TODO');
    }

    /**
     * Cancels existing bookings (with mail) and deletes the slots.
     *
     * @param list<int> $slotIds
     * @return int number of cancelled bookings
     */
    public function deleteSlots(array $slotIds, string $message = ''): int
    {
        throw new \LogicException('TODO');
    }
}

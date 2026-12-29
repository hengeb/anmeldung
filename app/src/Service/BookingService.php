<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Domain\Email;
use Anmeldung\Domain\Slot;

/** All changes to bookings, including the mails they cause. Mails are sent after the database change. */
final class BookingService
{
    /** @var list<Slot> with the bookings whose family could not be informed, for a warning to the school */
    public private(set) array $undelivered = [];

    public function __construct(private readonly \Anmeldung\App $app)
    {
    }

    /** Outside the booking period, admins may still book with their own address to try things out. */
    public function isTest(Access $access): bool
    {
        $window = $this->app->settings->bookingWindow();

        return (!$window->hasStarted($this->app->now) || $window->hasEnded($this->app->now))
            && $this->app->users->findByEmail($access->email) !== null;
    }

    /** The booking window as it applies to this person. */
    public function window(Access $access): BookingWindow
    {
        $window = $this->app->settings->bookingWindow();

        return $this->isTest($access) ? $window->withoutPeriod() : $window;
    }

    public function phase(Access $access): BookingPhase
    {
        $window = $this->window($access);

        return $window->phase($this->app->now, $this->app->slots->bookable($window, $this->app->now) !== []);
    }

    /** Books any free room at that time. */
    public function book(Access $access, ?int $categoryId, \DateTimeImmutable $startsAt, BookingData $data): BookingResult
    {
        $categories = $this->app->categories->all();
        if ($categories === []) {
            $categoryId = null;
        } elseif ($categoryId === null || !isset($categories[$categoryId])) {
            return BookingResult::SlotUnavailable;
        }
        $email = Email::normalize($access->email);

        $booked = $this->app->db->locked("booking|$email", function () use ($access, $email, $categoryId, $startsAt, $data): Slot|BookingResult {
            if (count($this->app->slots->upcomingByEmail($email, $this->app->now)) >= $this->app->config->limits['bookings_per_email']) {
                return BookingResult::LimitReached;
            }
            $window = $this->window($access);
            foreach ($this->app->slots->bookable($window, $this->app->now, $categoryId) as $slot) {
                if ($slot->startsAt == $startsAt
                    && $this->app->bookings->insert($slot->id, $categoryId, $data, $access->email, $access->lang, '', $this->app->now) !== null
                ) {
                    return $this->app->slots->find($slot->id) ?? BookingResult::SlotUnavailable;
                }
            }

            return BookingResult::SlotUnavailable;
        });

        if ($booked instanceof BookingResult) {
            return $booked;
        }
        $this->track($booked, $this->app->notifications->booked($booked));
        $this->reportSoldOut($booked);

        return BookingResult::Booked;
    }

    /**
     * Free slots in other rooms at the same time, for changing to a category the booked room is not meant for.
     *
     * @return list<Slot>
     */
    public function alternatives(Access $access, Slot $slot): array
    {
        return array_values(array_filter(
            $this->app->slots->bookable($this->window($access), $this->app->now),
            static fn (Slot $other): bool => $other->startsAt == $slot->startsAt && $other->endsAt == $slot->endsAt,
        ));
    }

    /**
     * By the family itself. Stays in the room if it is meant for the category, otherwise changes to another room at the same time.
     * Only a new room causes a mail. Null if the category is not possible at this time, nothing is changed then.
     */
    public function changeOwn(Access $access, Slot $slot, ?int $categoryId, BookingData $data): ?Slot
    {
        $booking = $slot->booking;
        if ($booking === null) {
            return null;
        }
        if ($categoryId === $booking->categoryId || in_array($categoryId, $slot->categoryIds, true)) {
            $this->app->bookings->updateData($booking->id, $categoryId, $data, $this->app->now);

            return $slot;
        }
        foreach ($this->alternatives($access, $slot) as $other) {
            if (!in_array($categoryId, $other->categoryIds, true)) {
                continue;
            }
            $moved = $this->app->db->transaction(function () use ($booking, $other, $categoryId, $data): bool {
                if (!$this->app->bookings->move($booking->id, $other->id, $this->app->now)) {
                    return false;
                }
                $this->app->bookings->updateData($booking->id, $categoryId, $data, $this->app->now);

                return true;
            });
            $new = $moved ? $this->app->slots->find($other->id) : null;
            if ($new !== null) {
                $this->track($new, $this->app->notifications->roomChanged($new));
                $this->reportSoldOut($new);

                return $new;
            }
        }

        return null;
    }

    /** By the family itself: only own, not yet started appointments. No mail. */
    public function cancelOwn(Access $access, int $bookingId): bool
    {
        $slot = $this->app->slots->findByBooking($bookingId);
        $email = $slot?->booking?->email;

        return $slot !== null && $email !== null
            && Email::normalize($email) === Email::normalize($access->email)
            && $slot->startsAt > $this->app->now
            && $this->app->bookings->delete($bookingId);
    }

    /** By the school, ignoring period, limits and release dates. Sends the confirmation if there is an address. */
    public function bookManually(int $slotId, ?int $categoryId, BookingData $data, ?string $email, string $lang, string $note): bool
    {
        $email = $email === '' ? null : $email;
        if ($this->app->bookings->insert($slotId, $categoryId, $data, $email, $lang, $note, $this->app->now) === null) {
            return false;
        }
        $slot = $this->app->slots->find($slotId);
        if ($slot !== null) {
            $this->track($slot, $this->app->notifications->booked($slot));
            $this->reportSoldOut($slot);
        }

        return true;
    }

    /** By the school. The slot becomes free again. Past appointments cause no mail. */
    public function cancel(int $bookingId, string $message = ''): bool
    {
        $slot = $this->app->slots->findByBooking($bookingId);
        if ($slot === null || !$this->app->bookings->delete($bookingId)) {
            return false;
        }
        $this->track($slot, $this->app->notifications->cancelled($slot, $message));

        return true;
    }

    /** By the school. False if the target is taken. */
    public function move(int $bookingId, int $newSlotId, string $message = ''): bool
    {
        $old = $this->app->slots->findByBooking($bookingId);
        if ($old === null) {
            return false;
        }
        if ($old->id === $newSlotId) {
            return true;
        }
        if (!$this->app->bookings->move($bookingId, $newSlotId, $this->app->now)) {
            return false;
        }
        $slot = $this->app->slots->find($newSlotId);
        if ($slot !== null) {
            $this->track($slot, $this->app->notifications->moved($old, $slot, $message));
            $this->reportSoldOut($slot);
        }

        return true;
    }

    /**
     * Cancels existing bookings (with mail) and deletes the slots.
     *
     * @param list<int> $slotIds
     * @return int number of cancelled bookings
     */
    public function deleteSlots(array $slotIds, string $message = ''): int
    {
        $cancelled = 0;
        foreach ($slotIds as $slotId) {
            $cancelled += $this->deleteSlot($slotId, $message);
        }

        return $cancelled;
    }

    /** Tells all admins if this booking took the last slot of a category. At most once per hour and category. */
    private function reportSoldOut(Slot $slot): void
    {
        $this->app->afterResponse(function () use ($slot): void {
            $now = $this->app->now;
            $settings = $this->app->settings->bookingWindow();
            if ($slot->startsAt <= $now->modify("+$settings->leadHours hours") || $slot->bookableFrom > $now) {
                return; // Families could not have booked it, so it was not the last one for them.
            }
            // Counts what is free, no matter whether booking is open or paused right now.
            $window = new BookingWindow(new \DateTimeImmutable('2000-01-01'), $settings->end > $now ? $settings->end : null, leadHours: $settings->leadHours);
            $categories = $this->app->categories->all();
            $soldOut = [];
            foreach ($categories === [] ? [null] : $slot->categoryIds as $id) {
                if ($this->app->slots->bookable($window, $now, $id) === []
                    && $this->app->limiter->hit('sold-out', (string) $id, 1, 3600, $now)
                ) {
                    $soldOut[] = [
                        'name' => $id === null ? null : $categories[$id]->name(),
                        'nextRelease' => $this->app->slots->nextRelease($window, $now, $id),
                    ];
                }
            }
            if ($soldOut !== []) {
                foreach ($this->app->users->all() as $user) {
                    $this->app->notifications->soldOut($user, $soldOut);
                }
            }
        });
    }

    private function track(Slot $slot, bool $sent): void
    {
        $booking = $slot->booking;
        if ($booking === null || $booking->email === null || $slot->startsAt <= $this->app->now) {
            return;
        }
        if (!$sent) {
            $this->undelivered[] = $slot;
        }
        if ($sent === $booking->mailFailed) {
            $this->app->bookings->setMailFailed($booking->id, !$sent);
        }
    }

    /** @return int 1 if a booking had to be cancelled */
    private function deleteSlot(int $slotId, string $message): int
    {
        for ($attempt = 1;; $attempt++) {
            $slot = $this->app->slots->find($slotId);
            if ($slot === null) {
                return 0;
            }
            try {
                $cancelled = $this->app->db->transaction(function () use ($slot): bool {
                    $cancelled = $slot->booking !== null && $this->app->bookings->delete($slot->booking->id);
                    $this->app->slots->delete($slot->id);

                    return $cancelled;
                });
                break;
            } catch (\PDOException $error) {
                // 1451: a family booked the slot in the meantime, so cancel that booking too.
                if ($attempt >= 3 || ($error->errorInfo[1] ?? null) !== 1451) {
                    throw $error;
                }
            }
        }
        if ($cancelled) {
            $this->track($slot, $this->app->notifications->cancelled($slot, $message));
        }

        return (int) $cancelled;
    }
}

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

        return BookingResult::Booked;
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

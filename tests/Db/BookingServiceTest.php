<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Config;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Repository\BookingRepository;
use Anmeldung\Repository\Database;
use Anmeldung\Tests\DbTestCase;

final class BookingServiceTest extends DbTestCase
{
    private const string START = '2027-02-01 08:00';

    public function testBooksAnyFreeRoomOnceAndSendsMail(): void
    {
        $this->openBooking();
        $this->slot(room: '106');
        $this->slot(room: '107');

        self::assertSame(BookingResult::Booked, $this->book('a@example.org'));
        self::assertSame(BookingResult::Booked, $this->book('b@example.org'));
        self::assertSame(BookingResult::SlotUnavailable, $this->book('c@example.org'));
        self::assertCount(2, $this->mailer->sent);
        self::assertSame(BookingPhase::Full, $this->app->booking->phase(new Access('eltern@example.org', 'de')));
    }

    public function testSlotTakenOverAnotherConnectionIsNotBookedTwice(): void
    {
        $this->openBooking();
        $slot = $this->slot();

        $other = new BookingRepository(Database::connect(Config::load(__DIR__ . '/../config.php')));
        $data = new BookingData('Andere', '0208 1', 'Kind');
        self::assertNotNull($other->insert($slot, null, $data, 'x@example.org', 'de', '', $this->app->now));
        self::assertNull($this->app->bookings->insert($slot, null, $data, 'y@example.org', 'de', '', $this->app->now));
        self::assertSame(BookingResult::SlotUnavailable, $this->book('y@example.org'));
        self::assertSame([], $this->mailer->sent);
    }

    public function testLimitCountsNormalizedAddress(): void
    {
        $this->openBooking();
        foreach (['', '+a', '+b', '+c'] as $i => $tag) {
            $this->booking($this->slot("2027-02-02 0$i:00"), "eltern$tag@example.org");
        }
        $this->slot();

        self::assertSame(BookingResult::LimitReached, $this->book('Eltern+d@example.org'));
    }

    public function testRespectsReleaseDateAndCategory(): void
    {
        $this->openBooking();
        $category = $this->app->categories->insert(['de' => 'Regelzweig']);
        $this->slot(categoryIds: [$category], bookableFrom: '2027-01-20');

        self::assertSame(BookingResult::SlotUnavailable, $this->book('a@example.org', $category));
        $this->at('2027-01-21 12:00');
        self::assertSame(BookingResult::SlotUnavailable, $this->book('a@example.org'));
        self::assertSame(BookingResult::Booked, $this->book('a@example.org', $category));
    }

    public function testCancelOwnOnlyOwnUpcoming(): void
    {
        $id = $this->booking($this->slot(), 'eltern@example.org');

        self::assertFalse($this->app->booking->cancelOwn(new Access('fremd@example.org', 'de'), $id));
        $this->at('2027-02-01 08:05');
        self::assertFalse($this->app->booking->cancelOwn(new Access('eltern@example.org', 'de'), $id));
        $this->at('2027-01-10 12:00');
        self::assertTrue($this->app->booking->cancelOwn(new Access('Eltern+x@example.org', 'de'), $id));
        self::assertSame([], $this->mailer->sent);
    }

    public function testSchoolCancelsMovesAndDeletesWithOneMailEach(): void
    {
        $first = $this->slot();
        $second = $this->slot('2027-02-01 09:00');
        $taken = $this->slot('2027-02-01 10:00');
        $data = new BookingData('Kim', '0208 123456', 'Alex');
        $this->booking($taken, null);

        self::assertTrue($this->app->booking->bookManually($first, null, $data, 'a@example.org', 'de', ''));
        self::assertFalse($this->app->booking->bookManually($first, null, $data, null, 'de', ''));
        $booking = $this->app->slots->find($first)?->booking;
        self::assertNotNull($booking);
        self::assertFalse($this->app->booking->move($booking->id, $taken));
        self::assertTrue($this->app->booking->move($booking->id, $second));
        self::assertTrue($this->app->booking->cancel($booking->id, 'krank'));
        self::assertFalse($this->app->booking->cancel($booking->id));
        self::assertCount(3, $this->mailer->sent);

        $this->booking($first);
        self::assertSame(2, $this->app->booking->deleteSlots([$first, $second, $taken]));
        self::assertSame([], $this->app->slots->findMany([$first, $second, $taken]));
        self::assertCount(4, $this->mailer->sent);
    }

    public function testPastAppointmentCausesNoMail(): void
    {
        $id = $this->booking($this->slot('2027-01-05 08:00'));

        self::assertTrue($this->app->booking->cancel($id));
        self::assertSame([], $this->mailer->sent);
    }

    private function book(string $email, ?int $categoryId = null): BookingResult
    {
        return $this->app->booking->book(
            new Access($email, 'de'),
            $categoryId,
            new \DateTimeImmutable(self::START),
            new BookingData('Kim Muster', '0208 123456', 'Alex Muster'),
        );
    }
}

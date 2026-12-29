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

    public function testAdminsHearAboutTheLastSlotOfACategory(): void
    {
        $this->openBooking();
        foreach (['x@example.org', 'y@example.org'] as $admin) {
            $this->app->users->insert($admin, $this->app->now);
        }
        [$a, $b] = array_map(fn (string $name): int => $this->app->categories->insert(['de' => $name]), ['Regel', 'Bili']);
        $first = $this->slot(self::START, '1', [$a, $b]);
        $this->slot(self::START, '2', [$a]);
        $this->slot('2027-02-02 08:00', '1', [$a], bookableFrom: '2027-01-20 08:00');

        self::assertSame(BookingResult::Booked, $this->book('a@example.org', $a));
        // One of the two rooms was taken, find out which one.
        $both = $this->app->slots->find($first)?->booking !== null;
        self::assertSame($both ? ['Alle Termine belegt: Bili'] : [], $this->reports());
        self::assertSame(BookingResult::Booked, $this->book('b@example.org', $a));
        $reports = $this->reports();
        self::assertSame([$both ? 'Alle Termine belegt: Regel' : 'Alle Termine belegt: Regel, Bili'], $reports);
        $texts = array_map(static fn ($mail): string => $mail->text, $this->mailer->sent);
        self::assertStringContainsString('ab 20.01.2027, 08:00 Uhr freigeschaltet', implode($texts));

        // Free again and taken again within the hour: no second mail. Later there is one.
        $id = $this->app->slots->find($first)?->booking->id ?? 0;
        $this->app->booking->cancel($id);
        $this->book('c@example.org', $a);
        self::assertSame([], $this->reports());
        $this->at('2027-01-10 14:00');
        $this->app->booking->cancel($this->app->slots->find($first)?->booking->id ?? 0);
        $this->book('d@example.org', $a);
        self::assertSame(['Alle Termine belegt: Regel, Bili'], $this->reports());

        // By hand and not yet released: it was not available to families, so it was not the last one either.
        $this->app->booking->bookManually($this->slot('2027-02-03 08:00', '9', [$b], '2027-01-20'), $b, new BookingData('Kim', '0208 1', 'Alex'), null, 'de', '');
        self::assertSame([], $this->reports());
    }

    /** @return list<string> subjects of new mails to the admins, checked to have reached both */
    private function reports(): array
    {
        $before = count($this->mailer->sent);
        $this->app->runDeferred();
        $new = array_slice($this->mailer->sent, $before);
        $by = static fn (string $to): array => array_values(array_map(
            static fn ($mail): string => $mail->subject,
            array_filter($new, static fn ($mail): bool => $mail->to === $to),
        ));
        self::assertSame($by('x@example.org'), $by('y@example.org'));
        self::assertCount(count($new), [...$by('x@example.org'), ...$by('y@example.org')]);

        return $by('x@example.org');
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

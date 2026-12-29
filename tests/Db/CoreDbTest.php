<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Domain\SlotFilter;
use Anmeldung\Http\Request;
use Anmeldung\Tests\DbTestCase;

final class CoreDbTest extends DbTestCase
{
    /** @return list<int> */
    private function bookableIds(?int $categoryId = null): array
    {
        return array_column($this->app->slots->bookable($this->app->settings->bookingWindow(), $this->app->now, $categoryId), 'id');
    }

    public function testBookableRespectsPeriodReleaseLeadTimeAndBookings(): void
    {
        $free = $this->slot();
        $this->slot('2027-02-01 09:00', bookableFrom: '2027-01-20');
        $this->slot('2027-01-10 13:00'); // within lead time of 2 hours
        $this->slot('2027-01-09 08:00');
        $this->booking($this->slot('2027-02-01 10:00'));
        self::assertSame([], $this->bookableIds(), 'no booking period yet');

        $this->openBooking();
        self::assertSame([$free], $this->bookableIds());
        self::assertSame(
            '2027-01-20',
            $this->app->slots->nextRelease($this->app->settings->bookingWindow(), $this->app->now)?->format('Y-m-d'),
        );

        $this->app->settings->setBookingWindow(new BookingWindow(new \DateTimeImmutable('2027-01-01'), null, paused: true));
        self::assertSame([], $this->bookableIds());
    }

    public function testBookableRespectsCategories(): void
    {
        $this->openBooking();
        $regular = $this->app->categories->insert(1, ['de' => 'Regelzweig']);
        $bilingual = $this->app->categories->insert(2, ['de' => 'Bilingualzweig', 'en' => 'Bilingual']);
        $both = $this->slot('2027-02-01 08:00', categoryIds: [$regular, $bilingual]);
        $only = $this->slot('2027-02-01 09:00', categoryIds: [$bilingual]);
        $this->slot('2027-02-01 10:00');

        self::assertSame([$both], $this->bookableIds($regular));
        self::assertSame([$both, $only], $this->bookableIds($bilingual));
        self::assertSame([$both, $only], $this->bookableIds());
        self::assertSame([$regular, $bilingual], $this->app->slots->find($both)?->categoryIds);
        self::assertSame('Bilingualzweig', $this->app->categories->all()[$bilingual]->name('tr'));
    }

    public function testSlotCannotBeBookedTwice(): void
    {
        $slot = $this->slot();
        $other = $this->slot('2027-02-01 09:00');
        $this->booking($slot);
        $moving = $this->booking($other);
        $data = new BookingData('A', '12345', 'B');

        self::assertNull($this->app->bookings->insert($slot, null, $data, null, 'de', '', $this->app->now));
        self::assertNull($this->app->bookings->insert(999999, null, $data, null, 'de', '', $this->app->now));
        self::assertFalse($this->app->bookings->move($moving, $slot, $this->app->now));
        $this->app->bookings->delete($moving);
        self::assertFalse($this->app->bookings->delete($moving));
    }

    public function testReminderQueryAndRetention(): void
    {
        $due = $this->slot('2027-02-01 08:00');
        $dueBooking = $this->booking($due);
        $this->booking($this->slot('2027-02-03 08:00'));
        $this->booking($this->slot('2027-02-01 09:00'), null);

        self::assertSame([], $this->app->slots->dueForReminder(new \DateTimeImmutable('2027-01-31 07:59')));
        $now = new \DateTimeImmutable('2027-01-31 08:00');
        self::assertSame([$due], array_column($this->app->slots->dueForReminder($now), 'id'));
        self::assertTrue($this->app->bookings->markReminded($dueBooking, $due, $now));
        self::assertFalse($this->app->bookings->markReminded($dueBooking, $due, $now));
        self::assertSame([], $this->app->slots->dueForReminder($now));

        $this->app->slots->deleteEndedBefore(new \DateTimeImmutable('2027-02-02'));
        self::assertCount(1, $this->app->slots->filter(new SlotFilter()));
    }

    public function testFilterAndOverlap(): void
    {
        $slot = $this->slot();
        $this->booking($slot);
        $this->slot('2027-02-02 08:00');

        self::assertSame([$slot], array_column($this->app->slots->filter(new SlotFilter(search: 'alex')), 'id'));
        self::assertSame([], $this->app->slots->filter(new SlotFilter(search: '%')));
        self::assertCount(1, $this->app->slots->filter(new SlotFilter(status: 'free')));
        self::assertCount(1, $this->app->slots->filter(new SlotFilter(day: new \DateTimeImmutable('2027-02-02'))));
        self::assertCount(2, $this->app->slots->days());

        $at = static fn (string $time): \DateTimeImmutable => new \DateTimeImmutable("2027-02-01 $time");
        self::assertTrue($this->app->slots->overlaps('106', $at('08:10'), $at('08:30')));
        self::assertFalse($this->app->slots->overlaps('106', $at('08:20'), $at('08:40')));
        self::assertFalse($this->app->slots->overlaps('107', $at('08:00'), $at('08:20')));
        self::assertFalse($this->app->slots->overlaps('106', $at('08:10'), $at('08:30'), $slot));
    }

    public function testLoginLimitAndSessionInvalidation(): void
    {
        $id = $this->login();
        self::assertSame($id, $this->app->auth->user()?->id);
        $this->at('2027-01-10 12:01');
        self::assertSame($id, $this->app->auth->user()?->id);
        $this->app->users->setPassword($id, 'ein-neues-passwort');
        $this->at('2027-01-10 12:02');
        self::assertNull($this->app->auth->user());

        for ($i = 0; $i < 10; $i++) {
            self::assertFalse($this->app->auth->login('leitung', 'falsch', '10.0.0.99'));
        }
        self::assertFalse($this->app->auth->login('leitung', 'ein-neues-passwort', '10.0.0.99'));
        self::assertTrue($this->app->auth->login('leitung', 'ein-neues-passwort', '10.0.0.1'), 'other networks are not locked out');
        $this->at('2027-01-10 12:16');
        self::assertTrue($this->app->auth->login('leitung', 'ein-neues-passwort', '10.0.0.99'));
    }

    public function testAdminRequiresLoginAndCsrf(): void
    {
        self::assertSame('/admin/setup', $this->get('/admin')->headers['Location']);
        $this->login();
        $this->app->auth->logout();
        self::assertSame('/admin/login', $this->get('/admin/export.csv')->headers['Location']);
        self::assertSame('/admin/login', $this->post('/admin/termine')->headers['Location']);

        self::assertTrue($this->app->auth->login('leitung', 'ein-langes-passwort', '127.0.0.1'));
        self::assertSame(403, $this->app->handle(new Request('POST', '/admin/benutzer', [], ['csrf' => 'x']))->status);
    }

    public function testErrorPageAndHeaders(): void
    {
        $response = $this->app->handle(new Request('GET', '/gibt-es-nicht', acceptLanguage: 'ar'));
        self::assertSame(404, $response->status);
        self::assertStringContainsString('dir="rtl"', $response->body);
        self::assertStringContainsString("default-src 'none'", $response->headers['Content-Security-Policy']);
        self::assertStringNotContainsString('unsafe', $response->headers['Content-Security-Policy']);
    }

    public function testCompareAndSet(): void
    {
        self::assertTrue($this->app->settings->compareAndSet('maintenance_at', '', 'a'));
        self::assertFalse($this->app->settings->compareAndSet('maintenance_at', '', 'b'));
        self::assertSame('a', $this->app->settings->get('maintenance_at'));
    }
}

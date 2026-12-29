<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Slot;
use Anmeldung\Tests\DbTestCase;

final class AdminSlotTest extends DbTestCase
{
    private const array FORM = [
        'date' => '2027-02-01', 'start' => '08:00', 'end' => '09:10', 'duration' => '20', 'room' => '106', 'bookable_from' => '',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    /** @return list<Slot> */
    private function slots(): array
    {
        return $this->app->slots->all();
    }

    /** @return list<string> */
    private function rooms(): array
    {
        return array_column($this->slots(), 'room');
    }

    public function testCreateSkipsOverlapsAndRemembersInput(): void
    {
        $this->slot('2027-02-01 08:30');

        self::assertSame(303, $this->post('/admin/termine', self::FORM)->status);

        self::assertSame(['08:00', '08:30'], array_map(static fn (Slot $s): string => $s->startsAt->format('H:i'), $this->slots()));
        $page = $this->get('/admin')->body;
        self::assertStringContainsString('08:20, 08:40 Uhr', $page);
        self::assertStringContainsString('value="09:10"', $page);
        self::assertStringContainsString('href="/admin/einstellungen">Zu den', $page);
    }

    public function testCreateValidates(): void
    {
        $this->app->categories->insert(['de' => 'Regelzweig']);
        foreach ([['end' => '08:00'], ['duration' => '4'], ['room' => ''], ['date' => 'x'], ['end' => '23:00', 'duration' => '5', 'start' => '00:00'], []] as $change) {
            // the last case fails only because no category is chosen
            self::assertSame(422, $this->post('/admin/termine', $change + self::FORM)->status);
        }
        self::assertSame([], $this->slots());
    }

    public function testListCarriesDataForTheFilterAndHidesPastDays(): void
    {
        $this->openBooking();
        $category = $this->app->categories->insert(['de' => 'Regelzweig']);
        $this->slot('2027-01-05 08:00', 'past', [$category]);
        $this->slot('2027-02-01 08:00', 'open', [$category]);
        $this->slot('2027-02-01 09:00', 'later', [$category], '2027-01-20 00:00');

        $body = $this->get('/admin')->body;
        self::assertStringContainsString('<section data-day="2027-01-05" data-past="" hidden>', $body);
        self::assertStringContainsString('<section data-day="2027-02-01">', $body);
        self::assertStringContainsString('buchbar ab 20.01.2027', $body);
        self::assertSame(2, substr_count($body, 'data-status="free"'));
        self::assertSame(1, substr_count($body, 'data-status="free unreleased"'));
        self::assertSame(3, substr_count($body, "data-types=\" $category \""));
    }

    public function testDeleteFreeSlotsAtOnceAndAskForBookedOnes(): void
    {
        $free = $this->slot();
        $booked = $this->slot('2027-02-01 09:00');
        $this->booking($booked);

        $response = $this->post('/admin/termine/aktion', ['action' => 'delete', 'ids' => [$free, $booked]]);
        self::assertSame(200, $response->status);
        self::assertStringContainsString('Alex Muster', $response->body);
        self::assertCount(2, $this->slots());

        $response = $this->post('/admin/termine/aktion', ['action' => 'delete', 'ids' => [$free]]);
        self::assertSame('/admin', $response->headers['Location']);
        self::assertSame([$booked], array_column($this->slots(), 'id'));
    }

    public function testDeleteWarnsOnlyAboutWhatApplies(): void
    {
        $ask = fn (int $id): string => $this->post('/admin/termine/aktion', ['action' => 'delete', 'ids' => [$id]])->body;
        $this->booking($mailed = $this->slot());
        $this->booking($unreachable = $this->slot('2027-02-01 09:00'), null);
        $this->booking($past = $this->slot('2027-01-05 08:00'), null);

        self::assertStringContainsString('per E-Mail benachrichtigt', $ask($mailed));
        self::assertStringNotContainsString('keine E-Mail-Adresse', $ask($mailed));
        self::assertStringContainsString('name="message"', $ask($mailed));
        self::assertStringContainsString('keine E-Mail-Adresse', $ask($unreachable));
        self::assertStringNotContainsString('name="message"', $ask($unreachable));
        self::assertStringNotContainsString('keine E-Mail-Adresse', $ask($past));
        self::assertStringNotContainsString('name="message"', $ask($past));
    }

    public function testConfirmedDeleteCancelsWithOneMail(): void
    {
        $booked = $this->slot();
        $this->booking($booked);

        $this->post('/admin/termine/aktion', ['action' => 'delete', 'ids' => [$booked], 'confirm' => '1', 'message' => 'Krank']);

        self::assertSame([], $this->slots());
        self::assertCount(1, $this->mailer->sent);
    }

    public function testBulkRoomSkipsOverlapsAndBookedSlots(): void
    {
        $a = $this->slot('2027-02-01 08:00', 'A');
        $b = $this->slot('2027-02-01 08:00', 'B');
        $c = $this->slot('2027-02-01 09:00', 'A');
        $d = $this->slot('2027-02-01 10:00', 'A');
        $this->booking($d);

        $this->post('/admin/termine/aktion', ['action' => 'room', 'bulk_room' => 'C', 'ids' => [$a, $b, $c, $d]]);

        self::assertSame(['B', 'C', 'C', 'A'], $this->rooms());
    }

    public function testBulkBookableFromAndCategories(): void
    {
        $category = $this->app->categories->insert(['de' => 'Regelzweig']);
        $id = $this->slot();

        $this->post('/admin/termine/aktion', ['action' => 'bookable_from', 'bulk_bookable_from' => '2027-01-20T08:00', 'ids' => [$id]]);
        $this->post('/admin/termine/aktion', ['action' => 'categories', 'bulk_categories' => [$category], 'ids' => [$id]]);

        self::assertSame('2027-01-20 08:00', $this->app->slots->find($id)?->bookableFrom?->format('Y-m-d H:i'));
        self::assertSame([$category], $this->app->slots->find($id)->categoryIds);
    }

    public function testUpdateKeepsTimeAndRoomOfBookedSlot(): void
    {
        $id = $this->slot();
        $change = ['date' => '2027-02-02', 'start' => '10:00', 'end' => '10:30', 'room' => '7', 'bookable_from' => '2027-01-15T00:00'];

        self::assertSame(303, $this->post("/admin/termine/$id", $change)->status);
        self::assertSame('7', $this->app->slots->find($id)?->room);

        $this->booking($id);
        self::assertSame(303, $this->post("/admin/termine/$id", ['room' => '8', 'bookable_from' => ''])->status);
        $slot = $this->app->slots->find($id);
        self::assertSame(['7', '10:00', null], [$slot?->room, $slot?->startsAt->format('H:i'), $slot?->bookableFrom]);
    }
}

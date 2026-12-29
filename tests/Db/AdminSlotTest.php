<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Slot;
use Anmeldung\Domain\SlotFilter;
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
        return $this->app->slots->filter(new SlotFilter());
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
        $this->app->categories->insert(1, ['de' => 'Regelzweig']);
        foreach ([['end' => '08:00'], ['duration' => '4'], ['room' => ''], ['date' => 'x'], ['end' => '23:00', 'duration' => '5', 'start' => '00:00'], []] as $change) {
            // the last case fails only because no category is chosen
            self::assertSame(422, $this->post('/admin/termine', $change + self::FORM)->status);
        }
        self::assertSame([], $this->slots());
    }

    public function testListFiltersAndHidesPastSlots(): void
    {
        $this->openBooking();
        $this->slot('2027-01-05 08:00', 'past');
        $this->slot('2027-02-01 08:00', 'open');
        $this->slot('2027-02-01 09:00', 'later', bookableFrom: '2027-01-20 00:00');

        $body = $this->get('/admin')->body;
        self::assertStringNotContainsString('>past<', $body);
        self::assertStringContainsString('buchbar ab 20.01.2027', $body);
        self::assertStringContainsString('>past<', $this->get('/admin', ['alle' => '1'])->body);
        $unreleased = $this->get('/admin', ['status' => 'unreleased'])->body;
        self::assertStringContainsString('>later<', $unreleased);
        self::assertStringNotContainsString('>open<', $unreleased);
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

        $response = $this->post('/admin/termine/aktion', ['action' => 'delete', 'ids' => [$free], 'back' => 'status=free&x=//evil']);
        self::assertSame('/admin?status=free', $response->headers['Location']);
        self::assertSame([$booked], array_column($this->slots(), 'id'));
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
        $category = $this->app->categories->insert(1, ['de' => 'Regelzweig']);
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

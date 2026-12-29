<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class AdminBookingTest extends DbTestCase
{
    private const array FORM = [
        'guardian_name' => 'Sam Beispiel', 'phone' => '0208 999999', 'child_names' => 'Mika', 'email' => '', 'lang' => 'de', 'note' => 'Anruf',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testEditBookingWithoutMail(): void
    {
        $booking = $this->booking($this->slot());

        self::assertStringContainsString('Kim Muster', $this->get("/admin/buchungen/$booking")->body);
        self::assertSame(422, $this->post("/admin/buchungen/$booking", ['email' => 'x'] + self::FORM)->status);
        self::assertSame(303, $this->post("/admin/buchungen/$booking", self::FORM)->status);
        self::assertSame('Mika', $this->app->slots->findByBooking($booking)?->booking?->data->childNames);
        self::assertSame([], $this->mailer->sent);
    }

    public function testConfirmationPagesChangeNothing(): void
    {
        $booked = $this->slot();
        $booking = $this->booking($booked);
        $free = $this->slot('2027-02-02 08:00', 'Aula');

        self::assertSame(200, $this->get("/admin/buchungen/$booking/absagen")->status);
        $move = $this->get("/admin/buchungen/$booking/verschieben")->body;
        self::assertStringContainsString("<option value=\"$free\">", $move);
        self::assertStringNotContainsString("<option value=\"$booked\">", $move);
        self::assertSame(422, $this->post("/admin/buchungen/$booking/verschieben", ['slot_id' => (string) $booked])->status);
        self::assertSame(404, $this->get('/admin/buchungen/999999')->status);
        self::assertSame(200, $this->get("/admin/termine/$free/buchen")->status);
        self::assertSame(303, $this->get("/admin/termine/$booked/buchen")->status);
        self::assertSame([], $this->mailer->sent);
    }

    public function testManualBookingWithoutAddress(): void
    {
        $slot = $this->slot();

        self::assertSame(422, $this->post("/admin/termine/$slot/buchen", ['phone' => ''] + self::FORM)->status);
        self::assertSame(303, $this->post("/admin/termine/$slot/buchen", self::FORM)->status);
        self::assertNull($this->app->slots->find($slot)?->booking?->email);
        self::assertSame([], $this->mailer->sent);
    }

    public function testCancelFreesSlotWithOneMail(): void
    {
        $slot = $this->slot();
        $booking = $this->booking($slot);

        self::assertSame(303, $this->post("/admin/buchungen/$booking/absagen", ['message' => 'Leider'])->status);
        self::assertNull($this->app->slots->find($slot)?->booking);
        self::assertCount(1, $this->mailer->sent);
    }

    public function testMoveWithOneMail(): void
    {
        $booking = $this->booking($this->slot());
        $target = $this->slot('2027-02-02 08:00');

        self::assertSame(303, $this->post("/admin/buchungen/$booking/verschieben", ['slot_id' => (string) $target])->status);
        self::assertSame($booking, $this->app->slots->find($target)?->booking?->id);
        self::assertCount(1, $this->mailer->sent);
    }
}

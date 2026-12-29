<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\BookingData;
use Anmeldung\Tests\DbTestCase;

final class ExportTest extends DbTestCase
{
    public function testCsvContainsBookedSlotsAndNeutralisesFormulas(): void
    {
        $this->login();
        $this->slot('2027-02-01 09:00', 'frei');
        $data = new BookingData('=HYPERLINK("x")', '+49 208 1', '@Kind');
        $this->app->bookings->insert($this->slot(), null, $data, 'a@example.org', 'tr', "Zwei; \"Zeilen\"", $this->app->now);

        $response = $this->get('/admin/export.csv');

        self::assertStringStartsWith("\u{FEFF}Datum;Beginn;Ende;Raum;", $response->body);
        self::assertStringContainsString('01.02.2027;08:00;08:20;106;;"\'=HYPERLINK(""x"")";\'@Kind;"\'+49 208 1";a@example.org;Türkçe;', $response->body);
        self::assertStringNotContainsString('frei', $response->body);
        self::assertStringContainsString('attachment', $response->headers['Content-Disposition']);
        self::assertSame('/admin?status=booked', $this->post('/admin/suche', ['q' => 'nichts', 'status' => 'booked'])->headers['Location']);
        self::assertSame(1, substr_count($this->get('/admin/export.csv')->body, "\r\n"));
    }

    public function testPrintGroupsByRoomAndRespectsFilter(): void
    {
        $this->login();
        $this->booking($this->slot(room: 'Aula'));
        $this->slot(room: '12');

        $body = $this->get('/admin/druck')->body;
        self::assertStringContainsString('class="print-list"', $body);
        self::assertStringContainsString('Raum Aula', $body);
        self::assertStringNotContainsString('Raum 12', $this->get('/admin/druck', ['status' => 'booked'])->body);
        self::assertStringContainsString('data-label="Raum">12<', $this->get('/admin/druck', ['gruppe' => 'zeit'])->body);
    }

    public function testRequiresLogin(): void
    {
        self::assertSame(303, $this->get('/admin/export.csv')->status);
        self::assertSame(303, $this->get('/admin/druck')->status);
    }
}

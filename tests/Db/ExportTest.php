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

        $response = $this->post('/admin/export.csv');

        self::assertStringStartsWith("\u{FEFF}Datum;Beginn;Ende;Raum;", $response->body);
        self::assertStringContainsString('01.02.2027;08:00;08:20;106;;"\'=HYPERLINK(""x"")";\'@Kind;"\'+49 208 1";a@example.org;Türkçe;', $response->body);
        self::assertStringNotContainsString('frei', $response->body);
        self::assertStringContainsString('attachment', $response->headers['Content-Disposition']);
        self::assertSame(1, substr_count($this->post('/admin/export.csv', ['ids' => ''])->body, "\r\n"));
    }

    public function testPrintGroupsByRoomAndContainsOnlyShownSlots(): void
    {
        $this->login();
        $aula = $this->slot(room: 'Aula');
        $this->booking($aula);
        $this->slot(room: '12');

        $body = $this->post('/admin/druck')->body;
        self::assertStringContainsString('class="print-list"', $body);
        self::assertStringContainsString('Raum Aula', $body);
        self::assertStringNotContainsString('Raum 12', $this->post('/admin/druck', ['ids' => (string) $aula])->body);
        self::assertStringContainsString('data-label="Raum">12<', $this->post('/admin/druck', ['gruppe' => 'zeit'])->body);
    }

    public function testRequiresLogin(): void
    {
        self::assertSame(303, $this->post('/admin/export.csv')->status);
        self::assertSame(303, $this->post('/admin/druck')->status);
    }
}

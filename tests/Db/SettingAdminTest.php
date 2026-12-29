<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Category;
use Anmeldung\Tests\DbTestCase;

final class SettingAdminTest extends DbTestCase
{
    private const array SETTINGS = [
        'booking_start' => '2027-01-15T08:00',
        'booking_end' => '',
        'lead_hours' => '24',
        'retention_days' => '30',
        'paused' => '1',
    ];

    public function testSaves(): void
    {
        $this->login();
        self::assertSame(303, $this->post('/admin/einstellungen', self::SETTINGS)->status);

        $window = $this->app->settings->bookingWindow();
        self::assertSame('2027-01-15 08:00', $window->start?->format('Y-m-d H:i'));
        self::assertNull($window->end);
        self::assertTrue($window->paused);
        self::assertSame(24, $window->leadHours);
        self::assertSame('30', $this->app->settings->get('retention_days'));
        self::assertStringContainsString('value="2027-01-15T08:00"', $this->get('/admin/einstellungen')->body);
    }

    public function testCronHintOnlyWithoutRunningCronJob(): void
    {
        $this->login();
        self::assertStringContainsString('kein laufender Cronjob', $this->get('/admin/einstellungen')->body);

        $this->app->maintenance->run();
        self::assertStringNotContainsString('Cronjob', $this->get('/admin/einstellungen')->body);
    }

    public function testRejectsInvalidValues(): void
    {
        $this->login();
        $response = $this->post('/admin/einstellungen', ['booking_end' => '2027-01-15T07:00', 'lead_hours' => '169', 'retention_days' => '0'] + self::SETTINGS);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('nach dem Beginn', $response->body);
        self::assertStringContainsString('0 bis 168', $response->body);
        self::assertStringContainsString('1 bis 730', $response->body);
        self::assertNull($this->app->settings->bookingWindow()->start);
    }

    public function testClassTypes(): void
    {
        $this->login();
        self::assertSame(422, $this->post('/admin/klassentypen', ['name_en' => 'Regular'])->status);

        $this->post('/admin/klassentypen', ['name_de' => 'Regelzweig', 'name_en' => 'Regular']);
        $id = array_key_first($this->app->categories->all());
        self::assertNotNull($id);
        $this->post('/admin/klassentypen', ['id' => (string) $id, 'name_de' => 'Bilingual']);
        self::assertSame(['de' => 'Bilingual'], $this->app->categories->all()[$id]->names);

        self::assertStringContainsString('nicht mehr gebucht', $this->get('/admin/einstellungen')->body);
        self::assertSame(303, $this->post("/admin/klassentypen/$id/loeschen")->status);
        self::assertSame([], $this->app->categories->all());
    }

    public function testMoveClassTypes(): void
    {
        $this->login();
        [$a, $b, $c] = array_map(fn (string $name): int => $this->app->categories->insert(['de' => $name]), ['A', 'B', 'C']);
        $this->app->db->execute('UPDATE categories SET position = 2'); // equal numbers from earlier versions

        // Beyond the first or last place nothing happens.
        $moves = [[$a, 'down', 'BAC'], [$c, 'up', 'BCA'], [$b, 'up', 'BCA'], [$a, 'down', 'BCA']];
        foreach ($moves as [$id, $direction, $expected]) {
            $this->post("/admin/klassentypen/$id/verschieben", ['direction' => $direction]);
            $names = array_map(static fn (Category $category): string => $category->name(), $this->app->categories->all());
            self::assertSame($expected, implode('', $names));
        }
    }
}

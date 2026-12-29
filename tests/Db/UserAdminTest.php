<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class UserAdminTest extends DbTestCase
{
    public function testCreateAndDelete(): void
    {
        $own = $this->login();

        self::assertSame(303, $this->post('/admin/konten', ['email' => 'zweite@example.org'])->status);
        self::assertSame(422, $this->post('/admin/konten', ['email' => 'Zweite@example.org'])->status);
        self::assertSame(422, $this->post('/admin/konten', ['email' => 'dritte'])->status);
        self::assertCount(2, $this->app->users->all());

        $other = $this->app->users->findByEmail('zweite@example.org');
        self::assertNotNull($other);
        self::assertStringNotContainsString("/admin/konten/$own/loeschen", $this->get('/admin/konten')->body);
        self::assertSame(403, $this->post("/admin/konten/$own/loeschen")->status);
        self::assertSame(303, $this->post("/admin/konten/$other->id/loeschen")->status);
        self::assertCount(1, $this->app->users->all());
    }
}

<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class UserAdminTest extends DbTestCase
{
    public function testCreateAndDelete(): void
    {
        $own = $this->login();

        self::assertSame(303, $this->post('/admin/benutzer', ['email' => 'zweite@example.org'])->status);
        self::assertSame(422, $this->post('/admin/benutzer', ['email' => 'Zweite@example.org'])->status);
        self::assertSame(422, $this->post('/admin/benutzer', ['email' => 'dritte'])->status);
        self::assertCount(2, $this->app->users->all());

        $other = $this->app->users->findByEmail('zweite@example.org');
        self::assertNotNull($other);
        self::assertStringNotContainsString("/admin/benutzer/$own/loeschen", $this->get('/admin/benutzer')->body);
        self::assertSame(403, $this->post("/admin/benutzer/$own/loeschen")->status);
        self::assertSame(303, $this->post("/admin/benutzer/$other->id/loeschen")->status);
        self::assertCount(1, $this->app->users->all());
    }
}

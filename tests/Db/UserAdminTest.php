<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class UserAdminTest extends DbTestCase
{
    private const array PASSWORD = ['password' => ' neues-langes-passwort ', 'password_repeat' => ' neues-langes-passwort '];

    public function testCreateAndDelete(): void
    {
        $own = $this->login();

        self::assertSame(303, $this->post('/admin/benutzer', ['username' => 'zweite'] + self::PASSWORD)->status);
        self::assertSame(422, $this->post('/admin/benutzer', ['username' => 'zweite'] + self::PASSWORD)->status);
        self::assertSame(422, $this->post('/admin/benutzer', ['username' => 'dritte', 'password' => 'kurz', 'password_repeat' => 'kurz'])->status);
        self::assertCount(2, $this->app->users->all());

        $other = $this->app->users->findByName('zweite');
        self::assertNotNull($other);
        self::assertTrue(password_verify(self::PASSWORD['password'], $other->passwordHash));
        self::assertStringNotContainsString("/admin/benutzer/$own/loeschen", $this->get('/admin/benutzer')->body);
        self::assertSame(403, $this->post("/admin/benutzer/$own/loeschen")->status);
        self::assertSame(303, $this->post("/admin/benutzer/$other->id/loeschen")->status);
        self::assertCount(1, $this->app->users->all());
    }

    public function testOwnPasswordNeedsCurrentOneAndKeepsSession(): void
    {
        $own = $this->login();

        $wrong = $this->post("/admin/benutzer/$own/passwort", ['current' => 'falsch'] + self::PASSWORD);
        self::assertSame(422, $wrong->status);

        $response = $this->post("/admin/benutzer/$own/passwort", ['current' => 'ein-langes-passwort'] + self::PASSWORD);
        self::assertSame(303, $response->status);
        $this->at('2027-01-10 12:01');
        self::assertSame($own, $this->app->auth->user()?->id);
    }
}

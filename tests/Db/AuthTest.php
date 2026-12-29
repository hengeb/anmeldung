<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Http\Request;
use Anmeldung\Tests\DbTestCase;

final class AuthTest extends DbTestCase
{
    private const array SETUP = [
        'token' => 'setup-secret',
        'username' => 'leitung',
        'password' => 'ein-langes-passwort',
        'password_repeat' => 'ein-langes-passwort',
    ];

    public function testSetupCreatesFirstUserAndLogsIn(): void
    {
        self::assertSame(200, $this->get('/admin/setup')->status);
        $response = $this->post('/admin/setup', self::SETUP);

        self::assertSame('/admin/einstellungen', $response->headers['Location']);
        self::assertSame('leitung', $this->app->auth->user()?->username);
        self::assertSame(404, $this->get('/admin/setup')->status);
        self::assertSame(404, $this->post('/admin/setup', ['username' => 'zweite'] + self::SETUP)->status);
    }

    public function testSetupRejectsWrongInputAndLimitsTokenGuesses(): void
    {
        self::assertSame(422, $this->post('/admin/setup', ['password_repeat' => 'anders'] + self::SETUP)->status);
        for ($i = 0; $i < 10; $i++) {
            self::assertSame(422, $this->post('/admin/setup', ['token' => 'falsch'] + self::SETUP)->status);
        }
        self::assertSame(429, $this->post('/admin/setup', self::SETUP)->status);
        self::assertTrue($this->app->users->isEmpty());
    }

    public function testLoginAndLogout(): void
    {
        $this->app->users->insert('leitung', 'ein-langes-passwort', $this->app->now);

        $failed = $this->post('/admin/login', ['username' => 'leitung', 'password' => 'falsch']);
        self::assertSame(422, $failed->status);
        self::assertStringContainsString('fehlgeschlagen', $failed->body);

        $response = $this->post('/admin/login', ['username' => 'leitung', 'password' => 'ein-langes-passwort']);
        self::assertSame('/admin', $response->headers['Location']);
        self::assertSame('/admin', $this->get('/admin/login')->headers['Location']);

        self::assertSame('/admin/login', $this->post('/admin/logout')->headers['Location']);
        self::assertSame('/admin/login', $this->get('/admin/benutzer')->headers['Location']);
    }

    public function testPostNeedsCsrfToken(): void
    {
        self::assertSame(403, $this->app->handle(new Request('POST', '/admin/login'))->status);
    }
}

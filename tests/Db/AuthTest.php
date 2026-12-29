<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Access;
use Anmeldung\Http\Request;
use Anmeldung\Tests\DbTestCase;

final class AuthTest extends DbTestCase
{
    private const array SETUP = ['token' => 'setup-secret-0123456789', 'email' => 'leitung@example.org'];

    public function testSetupCreatesFirstUserAndLetsHimInLater(): void
    {
        self::assertSame(200, $this->get('/admin/setup')->status);
        $response = $this->post('/admin/setup', self::SETUP);

        self::assertSame('/admin/einstellungen', $response->headers['Location']);
        self::assertSame('leitung@example.org', $this->app->auth->user()?->email);
        self::assertStringContainsString('Notzugang', $this->get('/admin/einstellungen')->body);

        $this->app->auth->logout();
        self::assertSame(303, $this->post('/admin/setup', ['email' => 'Leitung@Example.org'] + self::SETUP)->status);
        self::assertCount(1, $this->app->users->all());
        self::assertSame(303, $this->get('/admin/login')->status);
    }

    public function testSetupRejectsWrongInputAndLimitsTokenGuesses(): void
    {
        self::assertSame(422, $this->post('/admin/setup', ['email' => 'keine'] + self::SETUP)->status);
        for ($i = 0; $i < 10; $i++) {
            self::assertSame(422, $this->post('/admin/setup', ['token' => 'falsch'] + self::SETUP)->status);
        }
        self::assertSame(429, $this->post('/admin/setup', self::SETUP)->status);
        self::assertTrue($this->app->users->isEmpty());
    }

    public function testLinkWorksOnceAndOpeningItChangesNothing(): void
    {
        $this->app->users->insert('leitung@example.org', $this->app->now);
        $first = $this->requestedPath('leitung@example.org');
        $second = $this->requestedPath('LEITUNG@example.org');

        foreach ([1, 2] as $time) {
            self::assertStringContainsString('leitung@example.org', $this->get($first)->body, "opened $time times");
        }
        self::assertNull($this->app->auth->user());

        self::assertSame('/admin', $this->post($first)->headers['Location']);
        self::assertSame('leitung@example.org', $this->app->auth->user()?->email);
        $this->post('/admin/logout');
        foreach ([$first, $second] as $path) {
            self::assertSame(410, $this->get($path)->status);
            self::assertSame(410, $this->post($path)->status);
        }
        self::assertNull($this->app->auth->user());
    }

    public function testLinkExpiresAndEndsWithTheAccount(): void
    {
        $id = $this->app->users->insert('leitung@example.org', $this->app->now);
        $path = $this->requestedPath('leitung@example.org');
        $this->at('2027-01-10 12:16');
        self::assertSame(410, $this->post($path)->status);

        $path = $this->requestedPath('leitung@example.org');
        self::assertSame(200, $this->get($path)->status);
        $this->app->users->delete((int) $id);
        self::assertSame(410, $this->post($path)->status);
        self::assertSame(410, $this->post('/admin/login/' . $this->app->links->create(new Access('leitung@example.org', 'de'), $this->app->now->modify('+1 hour')))->status);
    }

    public function testUnknownAddressGetsTheSameAnswerButNoMail(): void
    {
        $this->app->users->insert('leitung@example.org', $this->app->now);
        $known = $this->post('/admin/login', ['email' => 'leitung@example.org']);
        self::assertSame([], $this->mailer->sent, 'sent only after the response');
        $this->app->runDeferred();
        self::assertCount(1, $this->mailer->sent);

        $unknown = $this->post('/admin/login', ['email' => 'niemand@example.org']);
        $this->app->runDeferred();
        self::assertCount(1, $this->mailer->sent);
        self::assertSame($known->status, $unknown->status);
        self::assertStringContainsString('Falls es ein Konto', $unknown->body);
        self::assertSame(422, $this->post('/admin/login', ['email' => 'leitung'])->status);
    }

    public function testLinkLimits(): void
    {
        $this->app->users->insert('leitung@example.org', $this->app->now);
        $request = fn (string $ip, string $email = 'leitung@example.org'): int => $this->app->handle(
            new Request('POST', '/admin/login', [], ['email' => $email, 'csrf' => $this->app->csrf->token()], $ip),
        )->status;
        for ($i = 0; $i < 30; $i++) {
            self::assertSame(200, $request('10.0.0.99'));
        }
        self::assertSame(429, $request('10.0.0.99'));
        $this->app->runDeferred();
        self::assertCount(5, $this->mailer->sent);

        self::assertSame(200, $request('10.0.0.1'));
        $this->app->runDeferred();
        self::assertCount(6, $this->mailer->sent, 'other networks are not locked out');
    }

    public function testLoginEndsAfterTwoHoursWithoutActivity(): void
    {
        $id = $this->login();
        $this->at('2027-01-10 13:59');
        self::assertSame($id, $this->app->auth->user()?->id);
        $this->at('2027-01-10 15:58');
        self::assertSame($id, $this->app->auth->user()?->id);
        $this->at('2027-01-10 17:59');
        self::assertSame('/admin/login', $this->get('/admin')->headers['Location']);
    }

    public function testPostNeedsCsrfToken(): void
    {
        self::assertSame(403, $this->app->handle(new Request('POST', '/admin/login'))->status);
    }

    private function requestedPath(string $email): string
    {
        $this->mailer->sent = [];
        $this->post('/admin/login', ['email' => $email]);
        $this->app->runDeferred();
        $text = implode('', array_column($this->mailer->sent, 'text'));

        return preg_match('~https://test\.example(/admin/login/[\w-]+)~', $text, $match) === 1 ? $match[1] : self::fail('no link sent');
    }
}

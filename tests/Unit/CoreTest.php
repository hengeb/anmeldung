<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Unit;

use Anmeldung\Config;
use Anmeldung\Controller\Admin\SlotController;
use Anmeldung\Controller\Family\AccessController;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingPhase;
use Anmeldung\Domain\BookingWindow;
use Anmeldung\Domain\Email;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Http\Router;
use Anmeldung\Service\Crypto;
use Anmeldung\Service\LinkToken;
use Anmeldung\Service\RateLimiter;
use Anmeldung\Service\Translator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    public function testLinkTokenIsOpaqueAndExpires(): void
    {
        $links = new LinkToken(new Crypto(str_repeat('k', 32)), 'https://x.example');
        $now = new \DateTimeImmutable('2027-01-01 12:00');
        $token = $links->create(new Access('kim@example.org', 'tr'), $now->modify('+1 hour'));

        self::assertEquals(new Access('kim@example.org', 'tr'), $links->read($token, $now));
        self::assertStringNotContainsString('kim', (string) base64_decode(strtr($token, '-_', '+/')));
        self::assertNull($links->read($token, $now->modify('+1 hour')));
        self::assertNull($links->read(strrev($token), $now));
        self::assertNull($links->read('abc', $now));
        self::assertNull($links->read('', $now));
        self::assertNull(new LinkToken(new Crypto(str_repeat('x', 32)), '')->read($token, $now));
    }

    public function testExampleConfigListsAllOptions(): void
    {
        $keys = static fn(array $values): array => array_map(
            static fn(mixed $value): ?array => is_array($value) ? array_keys($value) : null,
            $values,
        );

        self::assertSame($keys(Config::DEFAULTS), $keys(require __DIR__ . '/../../config.example.php'));
    }

    public function testConfigFallsBackToDefaultsAndNamesMissingEntries(): void
    {
        $config = Config::load(__DIR__ . '/../config.php');
        self::assertSame(4, $config->limits['bookings_per_email']);
        self::assertSame('Musterschule', $config->mail['from_name']);

        $file = (string) tempnam(sys_get_temp_dir(), 'config');
        file_put_contents($file, "<?php return ['app_key' => '" . str_repeat('x', 32) . "', 'base_url' => 'https://test.example'];");
        try {
            $this->expectExceptionMessage('school.name, database.name, database.user, mail.host, mail.from');
            Config::load($file);
        } finally {
            unlink($file);
        }
    }

    public function testRouter(): void
    {
        self::assertSame([AccessController::class, 'confirmCancel', ['token' => 'aB-_9', 'id' => 7]], Router::match('GET', '/t/aB-_9/stornieren/7'));
        self::assertSame([SlotController::class, 'bulk', []], Router::match('POST', '/admin/termine/aktion'));
        self::assertTrue(Router::requiresLogin('/admin'));
        self::assertTrue(Router::requiresLogin('/admin/export.csv'));
        self::assertFalse(Router::requiresLogin('/admin/login'));
        self::assertFalse(Router::requiresLogin('/admin/login/abc'));
        self::assertTrue(Router::requiresLogin('/admin/loginx'));
        self::assertTrue(Router::requiresLogin('/admin/setup/x'));
        $this->expectException(HttpError::class);
        Router::match('GET', '/admin/exportXcsv');
    }

    #[DataProvider('emails')]
    public function testNormalizeEmail(string $email, string $expected): void
    {
        self::assertSame($expected, Email::normalize($email));
    }

    /** @return iterable<array{string, string}> */
    public static function emails(): iterable
    {
        yield ['Kim.M+kind1@Gmail.com', 'kimm@gmail.com'];
        yield ['kim.m@googlemail.com', 'kimm@gmail.com'];
        yield ['Kim.M+x@web.de', 'kim.m@web.de'];
    }

    public function testNegotiateLanguage(): void
    {
        self::assertSame('tr', Translator::negotiate('fr-FR,fr;q=0.9,tr;q=0.8,en;q=0.7'));
        self::assertSame('de', Translator::negotiate('fr'));
        self::assertSame('de', Translator::negotiate(''));
        self::assertSame('uk', Translator::negotiate('uk-UA'));
    }

    public function testDatesInArabicUseWesternDigits(): void
    {
        $date = new \DateTimeImmutable('2027-02-01 08:20');
        self::assertStringContainsString('2027', new Translator('ar')->date($date));
        self::assertSame('08:20', new Translator('de')->time($date));
        self::assertSame('Montag, 1. Februar 2027', new Translator('de')->date($date));
    }

    public function testPhase(): void
    {
        $now = new \DateTimeImmutable('2027-01-10');
        $past = $now->modify('-1 day');
        $future = $now->modify('+1 day');
        self::assertSame(BookingPhase::Before, new BookingWindow(null, null)->phase($now, true));
        self::assertSame(BookingPhase::Before, new BookingWindow($future, null)->phase($now, true));
        self::assertSame(BookingPhase::Open, new BookingWindow($past, $future)->phase($now, true));
        self::assertSame(BookingPhase::Full, new BookingWindow($past, null)->phase($now, false));
        self::assertSame(BookingPhase::Ended, new BookingWindow($past, $now)->phase($now, true));
        self::assertSame(BookingPhase::Paused, new BookingWindow($past, $future, true)->phase($now, true));
    }

    public function testBookingDataValidation(): void
    {
        $post = ['guardian_name' => "Kim\r\nBcc: x", 'phone' => '+49 (208) 12-34/5', 'child_names' => ' Alex '];
        $data = BookingData::fromRequest(new Request('POST', '/', [], $post));
        self::assertSame('Kim Bcc: x', $data->guardianName);
        self::assertSame([], $data->errors());

        $bad = BookingData::fromRequest(new Request('POST', '/', [], ['phone' => 'abc', 'child_names' => str_repeat('x', 201)]));
        self::assertSame(
            ['guardian_name' => 'error.required', 'child_names' => 'error.too_long', 'phone' => 'error.phone'],
            $bad->errors(),
        );
    }

    public function testRequestParsing(): void
    {
        $request = new Request('POST', '/', ['q' => 'a'], ['ids' => ['3', 'x', '3', '5'], 'day' => '2027-02-30', 'ok' => '2027-02-28', 'arr' => ['x']]);
        self::assertSame([3, 5], $request->ints('ids'));
        self::assertNull($request->dateTime('day', 'Y-m-d'));
        self::assertSame('2027-02-28 00:00', $request->dateTime('ok', 'Y-m-d')?->format('Y-m-d H:i'));
        self::assertSame('', $request->str('arr'));
        self::assertSame('a', $request->str('q'));
    }

    public function testClientIpIgnoresUntrustedForwardedFor(): void
    {
        $server = ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 9.9.9.9'];
        self::assertSame('10.0.0.1', Request::clientIp($server, []));
        self::assertSame('9.9.9.9', Request::clientIp($server, ['10.0.0.1']));
        self::assertSame(RateLimiter::ipBucket('2001:db8:1:2::1'), RateLimiter::ipBucket('2001:db8:1:2:ffff::9'));
    }

    public function testRedirectOnlyToLocalPaths(): void
    {
        self::assertSame('/admin?x=1', Response::redirect('/admin?x=1')->headers['Location']);
        $this->expectException(\InvalidArgumentException::class);
        Response::redirect('//evil.example');
    }
}

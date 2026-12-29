<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Config;
use Anmeldung\Domain\Access;
use Anmeldung\Domain\BookingData;
use Anmeldung\Domain\BookingResult;
use Anmeldung\Domain\Email;
use Anmeldung\Http\Request;
use Anmeldung\Service\Mail;
use Anmeldung\Service\SmtpMailer;
use Anmeldung\Tests\DbTestCase;

/** Regression tests for the findings of the security review. */
final class ReviewTest extends DbTestCase
{
    public function testFamilyAndSchoolLearnAboutFailedMails(): void
    {
        $this->openBooking();
        $id = $this->slot();
        $target = $this->slot('2027-02-02 08:00');
        $this->mailer->fails = true;
        $access = new Access('kim@example.org', 'de');
        $data = new BookingData('Kim Muster', '0208 123456', 'Alex Muster');
        $startsAt = new \DateTimeImmutable('2027-02-01 08:00');
        self::assertSame(BookingResult::Booked, $this->app->booking->book($access, null, $startsAt, $data));

        $token = $this->app->links->create($access, $this->app->now->modify('+1 hour'));
        self::assertStringContainsString('konnte leider nicht verschickt', $this->get("/t/$token", ['booked' => '1'])->body);

        $this->login();
        self::assertStringContainsString('bitte anrufen', $this->get('/admin')->body);
        $booking = $this->app->slots->find($id)?->booking;
        self::assertNotNull($booking);
        $this->at('2027-01-10 12:05');
        $this->mailer->fails = false;
        self::assertTrue($this->app->booking->move($booking->id, $target));
        self::assertFalse($this->app->slots->find($target)?->booking?->mailFailed);

        $this->mailer->fails = true;
        $this->post("/admin/buchungen/$booking->id/absagen");
        self::assertStringContainsString('0208 123456', $this->get('/admin')->body);
    }

    public function testReminderIsRetriedAndNotSentRightAfterMove(): void
    {
        $slot = $this->slot('2027-02-01 08:00');
        $this->booking($slot);
        $this->at('2027-01-31 09:00');
        $this->mailer->fails = true;
        $this->app->maintenance->run();
        $this->mailer->fails = false;
        $this->app->maintenance->run();
        $this->app->maintenance->run();
        self::assertCount(1, $this->mailer->sent);

        $this->at('2027-01-20 09:00');
        $booking = $this->booking($this->slot('2027-02-05 08:00'));
        $soon = $this->slot('2027-02-02 08:00');
        $this->at('2027-02-01 12:00');
        self::assertTrue($this->app->booking->move($booking, $soon));
        $this->app->maintenance->run();
        self::assertCount(2, $this->mailer->sent, 'only the mail about the move');
    }

    public function testReminderIsNotClaimedForAnOldSlot(): void
    {
        $old = $this->slot();
        $booking = $this->booking($old);
        self::assertTrue($this->app->bookings->move($booking, $this->slot('2027-02-05 08:00'), $this->app->now));
        self::assertFalse($this->app->bookings->markReminded($booking, $old, $this->app->now));
    }

    public function testBookedSlotKeepsTimeAndRoom(): void
    {
        $id = $this->slot();
        $this->booking($id);
        $at = static fn (string $time): \DateTimeImmutable => new \DateTimeImmutable("2027-02-01 $time");
        self::assertFalse($this->app->slots->update($id, $at('15:00'), $at('15:20'), '106', null));
        self::assertTrue($this->app->slots->update($id, $at('08:00'), $at('08:20'), '106', $at('07:00')));
        self::assertSame('08:00', $this->app->slots->find($id)?->startsAt->format('H:i'));
    }

    public function testAddressesThatBypassLimitsAreRejected(): void
    {
        self::assertFalse(Email::isValid('"kim"@gmail.com'));
        self::assertFalse(Email::isValid('+kim@example.org'));
        self::assertTrue(Email::isValid('kim+1@example.org'));
    }

    public function testMappedIpv4(): void
    {
        self::assertSame('192.0.2.7', Request::clientIp(['REMOTE_ADDR' => '::ffff:192.0.2.7'], []));
    }

    public function testErrorPageHasNoForeignLinks(): void
    {
        foreach (["/\\evil.example", "/\t/evil.example"] as $path) {
            self::assertStringNotContainsString('evil', $this->get($path)->body);
        }
    }

    public function testSlotsWithoutCategoryAreMarked(): void
    {
        $this->openBooking();
        $this->slot();
        $this->login();
        $this->post('/admin/klassentypen', ['name_de' => 'Regelzweig']);
        $body = $this->get('/admin')->body;
        self::assertStringContainsString('kein Klassentyp, nicht buchbar', $body);
        self::assertStringContainsString('noch keinen Klassentyp', $body);
    }

    public function testSilentSmtpServerDoesNotBlock(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($server);
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($server, false), ':'), 1);
        $file = (string) tempnam(sys_get_temp_dir(), 'cfg');
        file_put_contents($file, '<?php return ' . var_export(array_replace_recursive(require __DIR__ . '/../config.php', [
            'app_key' => str_repeat('k', 32),
            'mail' => ['host' => '127.0.0.1', 'port' => $port, 'encryption' => ''],
        ]), true) . ';');
        $mailer = new SmtpMailer(Config::load($file));
        unlink($file);
        $mail = new Mail('kim@example.org', 'x', 'x', 'x');

        $start = hrtime(true);
        $log = ini_set('error_log', '/dev/null');
        self::assertFalse($mailer->send($mail));
        self::assertFalse($mailer->send($mail));
        ini_set('error_log', (string) $log);
        self::assertLessThan(15, (hrtime(true) - $start) / 1e9);
    }
}

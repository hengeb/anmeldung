<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Domain\Access;
use Anmeldung\Service\Mail;
use Anmeldung\Tests\DbTestCase;

final class NotificationsTest extends DbTestCase
{
    public function testConfirmationCarriesDetailsInfoTextAndManageLink(): void
    {
        $this->app->texts->set('confirmation', 'de', '<p>Bitte <a href="https://example.org/i">mitbringen</a>:</p><ul><li>Zeugnis &amp; Ausweis</li></ul>', $this->app->now);
        $slot = $this->slot();
        $this->booking($slot);
        $found = $this->app->slots->find($slot);
        self::assertNotNull($found);

        self::assertTrue($this->app->notifications->booked($found));
        $mail = $this->last();
        self::assertStringContainsString('1. Februar 2027', $mail->subject);
        self::assertStringContainsString('08:00 bis 08:20', $mail->text);
        self::assertStringContainsString('mitbringen (https://example.org/i):', $mail->text);
        self::assertStringContainsString("- Zeugnis & Ausweis", $mail->text);
        self::assertStringContainsString('<a href="https://example.org/i">', $mail->html);
        self::assertStringNotContainsString('<img', $mail->html);

        self::assertSame(1, preg_match('#https://test\.example/t/([\w-]+)#', $mail->text, $match));
        self::assertNotNull($this->app->links->read($match[1] ?? '', new \DateTimeImmutable('2027-02-01 08:19')));
        self::assertNull($this->app->links->read($match[1] ?? '', new \DateTimeImmutable('2027-02-01 08:21')));
    }

    public function testCancellationLinkIsValidForSevenDaysAndMessageIsEscaped(): void
    {
        $slot = $this->slot();
        $this->booking($slot);
        $found = $this->app->slots->find($slot);
        self::assertNotNull($found);

        $this->app->notifications->cancelled($found, '<b>krank</b>');
        $mail = $this->last();
        self::assertStringContainsString('&lt;b&gt;krank', $mail->html);
        self::assertSame(1, preg_match('#/t/([\w-]+)#', $mail->text, $match));
        self::assertNotNull($this->app->links->read($match[1] ?? '', $this->app->now->modify('+6 days')));
        self::assertNull($this->app->links->read($match[1] ?? '', $this->app->now->modify('+8 days')));
    }

    public function testArabicIsRightToLeft(): void
    {
        $this->app->notifications->link(new Access('a@example.org', 'ar'));

        self::assertStringContainsString('dir="rtl"', $this->last()->html);
    }

    private function last(): Mail
    {
        return $this->mailer->sent[array_key_last($this->mailer->sent) ?? self::fail('no mail')];
    }
}

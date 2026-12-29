<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class MaintenanceTest extends DbTestCase
{
    public function testSendsEachReminderOnce(): void
    {
        $this->booking($this->slot('2027-01-12 08:00'));
        $this->at('2027-01-11 09:00');

        $this->app->maintenance->run();
        $this->app->maintenance->run();

        self::assertCount(1, $this->mailer->sent);
    }

    public function testDeletesAfterRetentionPeriod(): void
    {
        $old = $this->slot('2026-11-01 08:00');
        $this->booking($old);
        $recent = $this->slot('2027-01-01 08:00');

        $this->app->maintenance->run();

        self::assertNull($this->app->slots->find($old));
        self::assertNotNull($this->app->slots->find($recent));
    }

    public function testFallbackRunsAtMostEveryInterval(): void
    {
        $this->app->maintenance->runIfDue();
        $this->at('2027-01-10 12:14');
        $this->app->maintenance->runIfDue();
        self::assertSame('2027-01-10 12:00:00', $this->app->settings->get('maintenance_at'));

        $this->at('2027-01-10 12:15');
        $this->app->maintenance->runIfDue();
        self::assertSame('2027-01-10 12:15:00', $this->app->settings->get('maintenance_at'));
        self::assertFalse($this->app->maintenance->status()[1]);
    }

    public function testFallbackWaitsLongerAfterCron(): void
    {
        self::assertSame(404, $this->get('/cron/falsch')->status);
        $response = $this->get('/cron/cron-secret');
        self::assertSame('OK', $response->body);
        self::assertTrue($this->app->maintenance->status()[1]);

        $this->at('2027-01-10 12:20');
        $this->app->maintenance->runIfDue();
        self::assertTrue($this->app->maintenance->status()[1]);

        $this->at('2027-01-10 12:30');
        $this->app->maintenance->runIfDue();
        self::assertFalse($this->app->maintenance->status()[1]);
    }
}

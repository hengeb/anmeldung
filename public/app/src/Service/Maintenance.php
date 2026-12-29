<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Reminders, retention periods and old counters. Paket D. */
final readonly class Maintenance
{
    public const int INTERVAL_MINUTES = 15;

    public function __construct(private \Anmeldung\App $app)
    {
    }

    /** Runs all tasks now. */
    public function run(): void
    {
        throw new \LogicException('TODO');
    }

    /** Fallback without a cron job: runs at most every INTERVAL_MINUTES. Called after normal responses. */
    public function runIfDue(): void
    {
        throw new \LogicException('TODO');
    }
}

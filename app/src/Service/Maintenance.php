<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Reminders, retention periods and old counters. */
final readonly class Maintenance
{
    public const int INTERVAL_MINUTES = 15;

    public function __construct(private \Anmeldung\App $app)
    {
    }

    /** Runs all tasks now. */
    public function run(): void
    {
        $this->app->settings->set('maintenance_at', $this->app->now->format('Y-m-d H:i:s') . ' cron');
        $this->tasks();
    }

    /** Fallback without a cron job: runs at most every INTERVAL_MINUTES. Called after normal responses. */
    public function runIfDue(): void
    {
        $previous = $this->app->settings->get('maintenance_at');
        // A cron job may be a little late, so the fallback waits twice as long before it takes over.
        $minutes = self::INTERVAL_MINUTES * (str_ends_with($previous, ' cron') ? 2 : 1);
        $threshold = $this->app->now->modify("-$minutes minutes")->format('Y-m-d H:i:s');

        if (
            substr($previous, 0, 19) <= $threshold
            && $this->app->settings->compareAndSet('maintenance_at', $previous, $this->app->now->format('Y-m-d H:i:s'))
        ) {
            $this->tasks();
        }
    }

    /** @return array{?\DateTimeImmutable, bool} last run and whether a cron job is active */
    public function status(): array
    {
        $value = $this->app->settings->get('maintenance_at');
        if ($value === '') {
            return [null, false];
        }
        $last = new \DateTimeImmutable(substr($value, 0, 19));
        $limit = $this->app->now->modify('-' . 2 * self::INTERVAL_MINUTES . ' minutes');

        return [$last, str_ends_with($value, ' cron') && $last > $limit];
    }

    private function tasks(): void
    {
        $now = $this->app->now;
        $days = (int) $this->app->settings->get('retention_days');
        $this->app->slots->deleteEndedBefore($now->modify("-$days days"));
        $this->app->limiter->cleanup($now);

        foreach ($this->app->slots->dueForReminder($now) as $slot) {
            $id = $slot->booking?->id;
            if ($id !== null
                && $this->app->bookings->markReminded($id, $slot->id, $now)
                && !$this->app->notifications->reminder($slot)
            ) {
                $this->app->bookings->unmarkReminded($id, $slot->id, $now);
            }
        }
    }
}

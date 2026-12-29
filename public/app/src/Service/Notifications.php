<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Anmeldung\Domain\Access;
use Anmeldung\Domain\Slot;

/** Builds and sends all mails to families, in their language. Paket B. */
final readonly class Notifications
{
    public function __construct(private \Anmeldung\App $app)
    {
    }

    public function link(Access $access): bool
    {
        throw new \LogicException('TODO');
    }

    public function booked(Slot $slot): bool
    {
        throw new \LogicException('TODO');
    }

    /** By the school. $slot still carries the cancelled booking. Contains a fresh link for rebooking. */
    public function cancelled(Slot $slot, string $message = ''): bool
    {
        throw new \LogicException('TODO');
    }

    /** $slot is the new slot, $old the previous one. */
    public function moved(Slot $old, Slot $slot, string $message = ''): bool
    {
        throw new \LogicException('TODO');
    }

    public function reminder(Slot $slot): bool
    {
        throw new \LogicException('TODO');
    }
}

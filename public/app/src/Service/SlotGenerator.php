<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Splits a period into consecutive slots. A shorter rest is dropped. Paket C. */
final class SlotGenerator
{
    /** @return list<array{\DateTimeImmutable, \DateTimeImmutable}> start and end of each slot */
    public static function split(\DateTimeImmutable $start, \DateTimeImmutable $end, int $minutes): array
    {
        if ($minutes < 1) {
            throw new \InvalidArgumentException('Duration must be positive');
        }
        $slots = [];
        for ($from = $start; ($to = $from->modify("+$minutes minutes")) <= $end; $from = $to) {
            $slots[] = [$from, $to];
        }

        return $slots;
    }
}

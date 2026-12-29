<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

/** What families see on the start page. The value is part of the translation key "phase.<value>". */
enum BookingPhase: string
{
    case Paused = 'paused';
    case Before = 'before';
    case Open = 'open';
    case Full = 'full';
    case Ended = 'ended';
}

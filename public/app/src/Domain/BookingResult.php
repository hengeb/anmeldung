<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

enum BookingResult
{
    case Booked;
    /** Nobody can book this time any more: choose another one. */
    case SlotUnavailable;
    /** The address already has the maximum number of upcoming bookings. */
    case LimitReached;
}

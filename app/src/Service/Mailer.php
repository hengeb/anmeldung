<?php

declare(strict_types=1);

namespace Anmeldung\Service;

interface Mailer
{
    /** Never throws. Returns false if the mail could not be handed over. */
    public function send(Mail $mail): bool;
}

<?php

declare(strict_types=1);

namespace Anmeldung\Tests;

use Anmeldung\Service\Mail;
use Anmeldung\Service\Mailer;

final class RecordingMailer implements Mailer
{
    /** @var list<Mail> */
    public array $sent = [];
    public bool $fails = false;

    public function send(Mail $mail): bool
    {
        if ($this->fails) {
            return false;
        }
        $this->sent[] = $mail;

        return true;
    }
}

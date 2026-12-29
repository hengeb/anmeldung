<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Allows only what the editor offers: p, div, br, strong, em, ul, ol, li, a[href=https|http|mailto|tel]. Paket D. */
final class HtmlSanitizer
{
    /** Returns '' if no visible text remains. */
    public function sanitize(string $html): string
    {
        throw new \LogicException('TODO');
    }
}

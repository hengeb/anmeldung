<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

final class Email
{
    public static function isValid(string $email): bool
    {
        // Quoted local parts and a leading "+" are legal but would bypass normalize().
        return strlen($email) <= 254 && !str_contains($email, '"') && !str_starts_with($email, '+') && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Same mailbox, same result: used only for limits and lookups, never for sending. */
    public static function normalize(string $email): string
    {
        [$local, $domain] = explode('@', mb_strtolower(trim($email)), 2) + [1 => ''];
        $local = strtok($local, '+') ?: $local;

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return "$local@$domain";
    }
}

<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** App checks the token on every admin POST, controllers do not need to. Forms include $csrf->field(). */
final readonly class Csrf
{
    public function __construct(private Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }

    public function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . e($this->token()) . '">';
    }

    public function isValid(string $token): bool
    {
        return hash_equals($this->token(), $token);
    }
}

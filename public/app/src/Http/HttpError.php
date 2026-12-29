<?php

declare(strict_types=1);

namespace Anmeldung\Http;

/** Thrown by controllers, rendered by App as an error page. */
final class HttpError extends \RuntimeException
{
    public static function notFound(): self
    {
        return new self('Not found', 404);
    }

    public static function forbidden(): self
    {
        return new self('Forbidden', 403);
    }

    public static function tooManyRequests(): self
    {
        return new self('Too many requests', 429);
    }
}

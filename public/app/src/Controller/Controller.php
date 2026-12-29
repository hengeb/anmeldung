<?php

declare(strict_types=1);

namespace Anmeldung\Controller;

use Anmeldung\App;
use Anmeldung\Http\Response;

/** Actions are called as action(Request $request, ...path parameters by name) and return a Response. */
abstract readonly class Controller
{
    final public function __construct(protected App $app)
    {
    }

    /**
     * Renders a template inside the layout of its area ("admin/…" or family pages).
     *
     * @param array<string, mixed> $data
     */
    protected function page(string $template, string $title, array $data = [], int $status = 200): Response
    {
        return $this->app->page($template, $title, $data, $status);
    }

    protected function flash(string $message, string $kind = 'success'): void
    {
        assert(in_array($kind, ['success', 'error', 'warning', 'info'], true));
        $this->app->session->flash($kind, $message);
    }
}

<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;

final readonly class CronController extends Controller
{
    public function run(Request $request, string $token): Response
    {
        $expected = $this->app->config->cronToken;
        if ($expected === '' || !hash_equals($expected, $token)) {
            throw HttpError::notFound();
        }
        $this->app->maintenance->run();

        return new Response('OK', 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}

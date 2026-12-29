<?php

declare(strict_types=1);

namespace Anmeldung\Controller\Admin;

use Anmeldung\Controller\Controller;
use Anmeldung\Http\HttpError;
use Anmeldung\Http\Request;
use Anmeldung\Http\Response;
use Anmeldung\Repository\TextRepository;
use Anmeldung\Service\HtmlSanitizer;
use Anmeldung\Service\Translator;

final readonly class TextController extends Controller
{
    private const int MAX_LENGTH = 200_000;

    public function index(Request $request): Response
    {
        return $this->page('admin/texts/index', 'Texte', ['changes' => $this->app->texts->changes()]);
    }

    public function edit(Request $request, string $key, string $lang): Response
    {
        $this->assertExists($key, $lang);

        return $this->form($key, $lang, $this->app->texts->get($key, $lang) ?? '');
    }

    public function update(Request $request, string $key, string $lang): Response
    {
        $this->assertExists($key, $lang);
        $html = $request->str('html');
        if (strlen($html) > self::MAX_LENGTH) {
            return $this->form($key, $lang, $html, 'Der Text ist zu lang.');
        }

        $this->app->texts->set($key, $lang, new HtmlSanitizer()->sanitize($html), $this->app->now);
        $this->flash('Der Text wurde gespeichert.');

        return Response::redirect("/admin/texte/$key/$lang");
    }

    private function assertExists(string $key, string $lang): void
    {
        if (!isset(TextRepository::KEYS[$key], Translator::LANGUAGES[$lang])) {
            throw HttpError::notFound();
        }
    }

    private function form(string $key, string $lang, string $html, ?string $error = null): Response
    {
        return $this->page('admin/texts/edit', TextRepository::KEYS[$key], [
            'key' => $key,
            'lang' => $lang,
            'html' => $html,
            'changes' => $this->app->texts->changes()[$key],
            'german' => $lang === 'de' ? '' : $this->app->texts->html($key, 'de'),
            'error' => $error,
        ], $error === null ? 200 : 422);
    }
}

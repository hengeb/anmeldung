<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Latte\Engine;
use Latte\Feature;
use Latte\Loaders\FileLoader;
use Latte\Runtime\Html;

/** Renders the Latte templates in app/templates in one language. */
final readonly class View
{
    /** @param array<string, mixed> $shared variables for every template */
    public function __construct(
        private Engine $latte,
        public Translator $translator,
        private array $shared = [],
        private bool $keepLang = false,
    ) {
    }

    /** Compiled templates are kept in $cache. If that is not writable, every request compiles them again. */
    public static function engine(string $templates, string $cache): Engine
    {
        $latte = new Engine()
            ->setLoader(new FileLoader($templates))
            ->setFeature(Feature::StrictParsing)
            ->setFeature(Feature::ScopedLoopVariables)
            ->addFunction('icon', self::icon(...))
            ->addFunction('invalid', self::invalid(...));
        if ((is_dir($cache) || @mkdir($cache)) && is_writable($cache)) {
            $latte->setCacheDirectory($cache);
        }

        return $latte;
    }

    /**
     * Templates get $data, the shared variables, $t (Translator) and $url.
     *
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        return $this->latte->renderToString("$template.latte", [
            ...$this->shared,
            ...$data,
            't' => $this->translator,
            'url' => $this->url(...),
        ]);
    }

    /**
     * Local URL for family pages. Keeps an explicitly chosen language.
     *
     * @param array<string, mixed> $query
     */
    public function url(string $path, array $query = []): string
    {
        if ($this->keepLang) {
            $query += ['lang' => $this->translator->lang];
        }

        return $path . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /** {icon('name')}: decorative icon from the self-hosted sprite. Always pair it with visible or visually hidden text. */
    private static function icon(string $name): Html
    {
        assert(preg_match('/^[a-z-]+$/D', $name) === 1);

        return new Html('<svg class="icon" aria-hidden="true"><use href="/assets/icons/sprite.svg#' . $name . '"></use></svg>');
    }

    /**
     * <input n:attr="...invalid($errors, 'name')">: points to the message with the id "name-error".
     *
     * @param array<string, string> $errors
     * @return array<string, string>
     */
    private static function invalid(array $errors, string $name): array
    {
        return isset($errors[$name]) ? ['aria-invalid' => 'true', 'aria-describedby' => "$name-error"] : [];
    }
}

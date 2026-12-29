<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Renders app/templates/*.php. */
final readonly class View
{
    /** @param array<string, mixed> $shared variables for every template */
    public function __construct(
        private string $directory,
        public Translator $translator,
        private array $shared = [],
        private bool $keepLang = false,
    ) {
    }

    /**
     * Templates get $data, the shared variables, $t (Translator), $url and $render (for partials).
     *
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $variables = [
            ...$this->shared,
            ...$data,
            't' => $this->translator,
            'url' => $this->url(...),
            'render' => $this->render(...),
        ];

        return (static function (string $__file, array $__variables): string {
            extract($__variables);
            ob_start();
            try {
                require $__file;

                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        })("$this->directory/$template.php", $variables);
    }

    /**
     * Local URL for family pages. Keeps an explicitly chosen language. Escape the result with e().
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
}

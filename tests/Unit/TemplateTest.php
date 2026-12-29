<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Unit;

use Anmeldung\Service\View;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TemplateTest extends TestCase
{
    private const string DIRECTORY = __DIR__ . '/../../app/templates';

    /** @return iterable<string, array{string}> */
    public static function templates(): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::DIRECTORY, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $name = substr((string) $file, strlen(self::DIRECTORY) + 1);
            yield $name => [$name];
        }
    }

    /** Also finds mistakes in branches that no other test renders. */
    #[DataProvider('templates')]
    public function testCompilesToValidPhp(string $name): void
    {
        $code = View::engine(self::DIRECTORY, '')->compile($name);

        self::assertNotEmpty(token_get_all($code, TOKEN_PARSE));
    }

    /** Everything is escaped automatically. These are the only exceptions, each with sanitized HTML or a validated color. */
    public function testOnlyKnownOutputIsNotEscaped(): void
    {
        $found = [];
        foreach (self::templates() as [$name]) {
            preg_match_all('/\{([^{}]+)\|noescape\}/', (string) file_get_contents(self::DIRECTORY . "/$name"), $matches);
            foreach ($matches[1] as $expression) {
                $found[] = "$name: $expression";
            }
        }
        sort($found);

        self::assertSame([
            "admin/layout.latte: \$config->school['accent_color']",
            'admin/texts/edit.latte: $german',
            'family/home.latte: $welcome',
            'family/privacy.latte: $html',
            "layout.latte: \$school['accent_color']",
            "mail/html.latte: \$config->school['accent_color']",
            'mail/html.latte: $extra',
        ], $found);
    }
}

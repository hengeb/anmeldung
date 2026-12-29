<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Unit;

use Anmeldung\Service\Translator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LanguageFilesTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (array_keys(Translator::LANGUAGES) as $lang) {
            yield $lang => [$lang];
        }
    }

    #[DataProvider('languages')]
    public function testSameKeysAndPlaceholdersAsGerman(string $lang): void
    {
        $german = Translator::load('de');
        $messages = Translator::load($lang);

        self::assertNotEmpty($german);
        self::assertSame(array_keys($german), array_keys($messages));

        foreach ($messages as $key => $text) {
            self::assertNotSame('', trim($text), "$lang: $key is empty");
            self::assertSame(self::placeholders($german[$key]), self::placeholders($text), "$lang: $key");
        }
    }

    #[DataProvider('languages')]
    public function testReviewHintNamesTheSubmitButton(string $lang): void
    {
        $messages = Translator::load($lang);

        self::assertStringContainsString($messages['book.submit'], $messages['book.review_hint']);
    }

    /** @return list<string> */
    private static function placeholders(string $text): array
    {
        preg_match_all('/\{\w+\}/', $text, $matches);
        $found = array_values(array_unique($matches[0]));
        sort($found);

        return $found;
    }
}

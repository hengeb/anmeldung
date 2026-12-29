<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Unit;

use Anmeldung\Service\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlSanitizerTest extends TestCase
{
    public function testKeepsWhatTheEditorOffers(): void
    {
        $html = '<p><strong>a</strong> <em>b</em><br>x</p><ul><li>c</li></ul><ol><li><a href="https://example.org">d</a></li></ol>';

        self::assertSame(str_replace('<br>', '<br />', $html), new HtmlSanitizer()->sanitize($html));
    }

    public function testRemovesActiveContent(): void
    {
        $clean = new HtmlSanitizer()->sanitize(
            '<p onclick="x()" style="color:red">a</p><script>alert(1)</script><a href="javascript:alert(1)">b</a>'
            . '<a href="/relativ">c</a><img src="x" onerror="y()"><iframe>d</iframe><style>e{}</style><!--block-->',
        );

        self::assertSame('<p>a</p><a>b</a><a>c</a>', $clean);
    }

    public function testMapsAndUnwrapsOtherElements(): void
    {
        self::assertSame(
            '<strong>a</strong><em>b</em>c<br />',
            new HtmlSanitizer()->sanitize('<b>a</b><i class="x">b</i><span>c</span><br>'),
        );
    }

    #[DataProvider('empty')]
    public function testEmptyContent(string $html): void
    {
        self::assertSame('', new HtmlSanitizer()->sanitize($html));
    }

    /** @return list<array{string}> */
    public static function empty(): array
    {
        return [[''], ['<p><br></p>'], ['<p>&nbsp; </p><ul><li></li></ul>'], ['<div><strong> </strong></div>'], ['<script>a</script>']];
    }

    public function testEmptyLinesOfTheEditorBecomeParagraphs(): void
    {
        self::assertSame(
            '<p>a<br />b</p><p><strong>c</strong></p><p><strong>d</strong></p><ul><li>e</li></ul>',
            new HtmlSanitizer()->sanitize('<div>a<br>b<br><br><strong>c<br><br>d</strong><br><br></div><ul><li>e</li></ul>'),
        );
    }

    public function testDoesNotTruncateLongTexts(): void
    {
        $html = '<p>' . str_repeat('a', 50_000) . '</p>';

        self::assertSame($html, new HtmlSanitizer()->sanitize($html));
    }
}

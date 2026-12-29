<?php

declare(strict_types=1);

namespace Anmeldung\Tests\Db;

use Anmeldung\Tests\DbTestCase;

final class TextAdminTest extends DbTestCase
{
    public function testSavesSanitizedTextAndDeletesEmptyOne(): void
    {
        $this->login();
        self::assertStringContainsString('nicht übersetzt', $this->get('/admin/texte')->body);

        $this->post('/admin/texte/welcome/de', ['html' => '<p onclick="x()">Hallo</p><script>x()</script>']);
        self::assertSame('<p>Hallo</p>', $this->app->texts->get('welcome', 'de'));

        $arabic = $this->get('/admin/texte/welcome/ar')->body;
        self::assertStringContainsString('dir="rtl"', $arabic);
        self::assertStringContainsString('<p>Hallo</p>', $arabic);

        $this->post('/admin/texte/welcome/de', ['html' => '<p><br></p>']);
        self::assertNull($this->app->texts->get('welcome', 'de'));
    }

    public function testUnknownTextOrLanguage(): void
    {
        $this->login();

        self::assertSame(404, $this->get('/admin/texte/unbekannt/de')->status);
        self::assertSame(404, $this->post('/admin/texte/welcome/xx', ['html' => 'a'])->status);
    }
}

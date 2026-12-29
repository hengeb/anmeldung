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

    public function testMarksTranslationsOlderThanTheGermanText(): void
    {
        $this->login();
        $outdated = 'möglicherweise nicht aktuell';
        $this->post('/admin/texte/welcome/de', ['html' => '<p>Eins</p>']);
        $this->post('/admin/texte/welcome/en', ['html' => '<p>One</p>']);
        $this->at('2027-01-10 12:30');
        $this->post('/admin/texte/welcome/de', ['html' => '<p>Eins</p>']); // unchanged
        self::assertStringNotContainsString($outdated, $this->get('/admin/texte/welcome/en')->body);

        $this->post('/admin/texte/welcome/de', ['html' => '<p>Zwei</p>']);
        self::assertStringContainsString($outdated, $this->get('/admin/texte/welcome/en')->body);
        self::assertStringContainsString('1 ggf. nicht aktuell', $this->get('/admin/texte')->body);
        self::assertStringContainsString('ggf. nicht aktuell', $this->get('/admin/texte/welcome/de')->body);

        $this->at('2027-01-10 13:00');
        $this->post('/admin/texte/welcome/en', ['html' => '<p>One</p>']); // confirms the translation
        self::assertStringNotContainsString($outdated, $this->get('/admin/texte/welcome/en')->body);
    }

    public function testUnknownTextOrLanguage(): void
    {
        $this->login();

        self::assertSame(404, $this->get('/admin/texte/unbekannt/de')->status);
        self::assertSame(404, $this->post('/admin/texte/welcome/xx', ['html' => 'a'])->status);
    }
}

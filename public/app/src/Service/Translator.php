<?php

declare(strict_types=1);

namespace Anmeldung\Service;

/** Usage in templates: $t('key', ['name' => $value]). The result is plain text and must be escaped. */
final class Translator
{
    public const array LANGUAGES = [
        'de' => 'Deutsch',
        'en' => 'English',
        'tr' => 'Türkçe',
        'ar' => 'العربية',
        'uk' => 'Українська',
        'pl' => 'Polski',
    ];

    public readonly string $lang;

    /** @var array<string, string> */
    private readonly array $messages;

    public function __construct(string $lang)
    {
        $this->lang = isset(self::LANGUAGES[$lang]) ? $lang : 'de';
        $this->messages = self::load($this->lang) + self::load('de');
    }

    /** @return array<string, string> */
    public static function load(string $lang): array
    {
        $file = dirname(__DIR__, 2) . "/lang/$lang.php";

        return is_file($file) ? require $file : [];
    }

    /** Best supported language of an Accept-Language header, German if there is none. */
    public static function negotiate(string $acceptLanguage): string
    {
        $best = 'de';
        $bestQuality = 0.0;
        foreach (explode(',', $acceptLanguage) as $entry) {
            if (preg_match('/^\s*([a-z]{2,3})(?:-[\w-]+)?\s*(?:;\s*q=([\d.]+))?\s*$/i', $entry, $match) === 1) {
                $quality = (float) ($match[2] ?? 1);
                $lang = strtolower($match[1]);
                if ($quality > $bestQuality && isset(self::LANGUAGES[$lang])) {
                    [$best, $bestQuality] = [$lang, $quality];
                }
            }
        }

        return $best;
    }

    /** @param array<string, string|int> $params */
    public function __invoke(string $key, array $params = []): string
    {
        $replace = [];
        foreach ($params as $name => $value) {
            $replace['{' . $name . '}'] = (string) $value;
        }

        return strtr($this->messages[$key] ?? $key, $replace);
    }

    public function direction(): string
    {
        return $this->lang === 'ar' ? 'rtl' : 'ltr';
    }

    /** "Dienstag, 21. April 2026" */
    public function date(\DateTimeInterface $date): string
    {
        return $this->format($date, \IntlDateFormatter::FULL, \IntlDateFormatter::NONE);
    }

    /** "08:20" */
    public function time(\DateTimeInterface $date): string
    {
        return $this->format($date, \IntlDateFormatter::NONE, \IntlDateFormatter::SHORT);
    }

    private function format(\DateTimeInterface $date, int $dateType, int $timeType): string
    {
        // Western digits also in Arabic, so that times match the signs at school.
        $locale = $this->lang === 'en' ? 'en-GB' : $this->lang . '-u-nu-latn';

        return (string) new \IntlDateFormatter($locale, $dateType, $timeType, $date->getTimezone())->format($date);
    }
}

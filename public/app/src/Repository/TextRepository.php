<?php

declare(strict_types=1);

namespace Anmeldung\Repository;

/** Editable texts as sanitized HTML. */
final readonly class TextRepository
{
    /** text key => label in the admin area */
    public const array KEYS = [
        'welcome' => 'Willkommenstext',
        'confirmation' => 'Zusatztext der Bestätigungsmail',
        'privacy' => 'Datenschutzhinweise',
    ];

    public function __construct(private Database $db)
    {
    }

    /** With fallback to German, '' if there is no text at all. */
    public function html(string $key, string $lang): string
    {
        return $this->get($key, $lang) ?? $this->get($key, 'de') ?? '';
    }

    /** Without fallback. */
    public function get(string $key, string $lang): ?string
    {
        return $this->db->value('SELECT html FROM content_texts WHERE text_key = ? AND lang = ?', [$key, $lang]);
    }

    /** @return array<string, list<string>> text key => languages that have a text */
    public function translated(): array
    {
        $result = array_fill_keys(array_keys(self::KEYS), []);
        foreach ($this->db->all('SELECT text_key, lang FROM content_texts') as $row) {
            $result[$row['text_key']][] = $row['lang'];
        }

        return $result;
    }

    /** An empty text is deleted, so that the fallback applies again. Sanitize before calling. */
    public function set(string $key, string $lang, string $html, \DateTimeImmutable $now): void
    {
        if ($html === '') {
            $this->db->execute('DELETE FROM content_texts WHERE text_key = ? AND lang = ?', [$key, $lang]);
        } else {
            $this->db->execute(
                'REPLACE INTO content_texts (text_key, lang, html, updated_at) VALUES (?, ?, ?, ?)',
                [$key, $lang, $html, $now],
            );
        }
    }
}

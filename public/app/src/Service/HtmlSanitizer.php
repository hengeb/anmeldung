<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as Symfony;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Allows only what the editor offers: p, br, strong, em, ul, ol, li, a[href=https|http|mailto|tel]. */
final class HtmlSanitizer
{
    /** Returns '' if no visible text remains. */
    public function sanitize(string $html): string
    {
        // Unknown elements keep their text, these lose it.
        $config = new HtmlSanitizerConfig()
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowElement('a', ['href'])
            ->withMaxInputLength(-1);
        foreach (['p', 'br', 'strong', 'em', 'ul', 'ol', 'li'] as $element) {
            $config = $config->allowElement($element);
        }
        foreach (['head', 'script', 'style', 'template', 'title', 'iframe', 'object', 'noscript', 'svg', 'math', 'select', 'textarea'] as $element) {
            $config = $config->dropElement($element);
        }

        $html = (string) preg_replace(['~<(/?)b(?=[\s/>])~i', '~<(/?)i(?=[\s/>])~i'], ['<$1strong', '<$1em'], $html);
        $clean = trim(new Symfony($config)->sanitize(self::paragraphs($html)));
        $clean = (string) preg_replace(['~<p>(?:<br />|\s)+~', '~(?:<br />|\s)+</p>~', '~<p></p>~'], ['<p>', '</p>', ''], $clean);
        $text = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $text) === 1 ? $clean : '';
    }

    /** The editor writes one <div> with <br><br> between paragraphs. */
    private static function paragraphs(string $html): string
    {
        $html = (string) preg_replace(['~<div(?=[\s>])[^>]*>~i', '~</div>~i'], ['<p>', '</p>'], $html);

        return (string) preg_replace_callback(
            '~<p>.*?</p>~s',
            static function (array $match): string {
                $open = [];
                $result = '';
                foreach (preg_split('~(?:<br\s*/?>\s*){2,}~i', $match[0]) ?: [] as $index => $part) {
                    if ($index > 0) {
                        // Formatting that spans the empty line is closed and opened again.
                        $closing = array_map(static fn (string $tag): string => (string) preg_replace('~^<(\w+).*~s', '</$1>', $tag), array_reverse($open));
                        $result .= implode('', $closing) . '</p><p>' . implode('', $open);
                    }
                    $result .= $part;
                    preg_match_all('~<(/?)(?:strong|em|a)(?=[\s>])[^>]*>~i', $part, $tags, PREG_SET_ORDER);
                    foreach ($tags as [$tag, $slash]) {
                        if ($slash === '') {
                            $open[] = $tag;
                        } else {
                            array_pop($open);
                        }
                    }
                }

                return $result;
            },
            $html,
        );
    }
}

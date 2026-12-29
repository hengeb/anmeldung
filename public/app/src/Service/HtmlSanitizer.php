<?php

declare(strict_types=1);

namespace Anmeldung\Service;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as Symfony;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Allows only what the editor offers: p, div, br, strong, em, ul, ol, li, a[href=https|http|mailto|tel]. Paket D. */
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
        foreach (['p', 'div', 'br', 'strong', 'em', 'ul', 'ol', 'li'] as $element) {
            $config = $config->allowElement($element);
        }
        foreach (['head', 'script', 'style', 'template', 'title', 'iframe', 'object', 'noscript', 'svg', 'math', 'select', 'textarea'] as $element) {
            $config = $config->dropElement($element);
        }

        $html = (string) preg_replace(['~<(/?)b(?=[\s/>])~i', '~<(/?)i(?=[\s/>])~i'], ['<$1strong', '<$1em'], $html);
        $clean = trim(new Symfony($config)->sanitize($html));
        $text = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $text) === 1 ? $clean : '';
    }
}

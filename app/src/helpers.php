<?php

declare(strict_types=1);

/** Escapes text for HTML content and quoted attributes. */
function e(string|int|null $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Decorative icon from the self-hosted sprite. Always pair it with visible or visually hidden text. */
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="/assets/icons/sprite.svg#' . e($name) . '"></use></svg>';
}

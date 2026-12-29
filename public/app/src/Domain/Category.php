<?php

declare(strict_types=1);

namespace Anmeldung\Domain;

/** Class type ("Klassentyp"), e.g. bilingual. */
final readonly class Category
{
    /** @param array<string, string> $names by language */
    public function __construct(
        public int $id,
        public int $position,
        public array $names,
    ) {
    }

    public function name(string $lang = 'de'): string
    {
        return ($this->names[$lang] ?? '') ?: ($this->names['de'] ?? '');
    }
}

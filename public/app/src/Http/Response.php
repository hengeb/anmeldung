<?php

declare(strict_types=1);

namespace Anmeldung\Http;

final readonly class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    /** Only for local paths starting with a single slash. */
    public static function redirect(string $path): self
    {
        if (preg_match('#^/(?![/\\\\])[^\r\n]*$#', $path) !== 1) {
            throw new \InvalidArgumentException('Not a local path');
        }

        return new self('', 303, ['Location' => $path]);
    }

    public static function download(string $body, string $contentType, string $filename): self
    {
        return new self($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->body, $this->status, [...$this->headers, $name => $value]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}

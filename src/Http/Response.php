<?php

declare(strict_types=1);

namespace Seteban\Http;

final readonly class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public int $statusCode = 200,
        public string $body = '',
        public array $headers = ['Content-Type' => 'text/html; charset=UTF-8'],
    ) {
    }

    /** @param array<string, string> $headers */
    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        return new self(
            statusCode: $status,
            body: $html,
            headers: array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $headers),
        );
    }

    public static function redirect(string $location, int $status = 301): self
    {
        return new self(
            statusCode: $status,
            body: '',
            headers: [
                'Location' => $location,
                'Content-Type' => 'text/html; charset=UTF-8',
            ],
        );
    }

    public static function notFound(string $html = 'Página não encontrada.'): self
    {
        return self::html($html, 404);
    }

    /** @param list<string> $allowedMethods */
    public static function methodNotAllowed(array $allowedMethods): self
    {
        $allow = implode(', ', array_values(array_unique($allowedMethods)));

        return self::html('Método HTTP não permitido.', 405, ['Allow' => $allow]);
    }

    public function withoutBody(): self
    {
        return new self(
            statusCode: $this->statusCode,
            body: '',
            headers: $this->headers,
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        echo $this->body;
    }
}

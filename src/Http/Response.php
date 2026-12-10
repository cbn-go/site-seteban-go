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

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     */
    public static function json(array $payload, int $status = 200, array $headers = []): self
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        return new self(
            statusCode: $status,
            body: $encoded,
            headers: array_merge(['Content-Type' => 'application/json; charset=UTF-8'], $headers),
        );
    }

    /** @param array<string, string> $headers */
    public static function text(string $text, int $status = 200, array $headers = []): self
    {
        return new self(
            statusCode: $status,
            body: $text,
            headers: array_merge(['Content-Type' => 'text/plain; charset=UTF-8'], $headers),
        );
    }

    /** @param array<string, string> $headers */
    public static function xml(string $xml, string $contentType = 'application/xml', array $headers = []): self
    {
        return new self(
            statusCode: 200,
            body: $xml,
            headers: array_merge(['Content-Type' => $contentType . '; charset=UTF-8'], $headers),
        );
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;

        return new self(
            statusCode: $this->statusCode,
            body: $this->body,
            headers: $headers,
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

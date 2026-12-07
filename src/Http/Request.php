<?php

declare(strict_types=1);

namespace Seteban\Http;

final readonly class Request
{
    public string $method;
    public string $path;

    /**
     * @param array<string, string> $query
     * @param array<string, mixed>  $post
     * @param array<string, string> $headers
     * @param array<string, string> $params
     */
    public function __construct(
        string $method,
        string $path,
        public array $query = [],
        public array $post = [],
        public array $headers = [],
        public array $params = [],
    ) {
        $this->method = strtoupper(trim($method));
        $this->path = self::normalizePath($path);
    }

    public static function fromGlobals(): self
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? $_SERVER['REQUEST_METHOD']
            : 'GET';

        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '/';

        $query = [];
        foreach ($_GET as $k => $v) {
            if (is_string($k) && is_scalar($v)) {
                $query[$k] = (string) $v;
            }
        }

        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (is_string($k) && str_starts_with($k, 'HTTP_') && is_string($v)) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($k, 5)))));
                $headers[$name] = $v;
            }
        }

        return new self(
            method: $method,
            path: $uri,
            query: $query,
            post: $_POST,
            headers: $headers,
        );
    }

    /** @param array<string, string> $params */
    public function withParams(array $params): self
    {
        return new self(
            method: $this->method,
            path: $this->path,
            query: $this->query,
            post: $this->post,
            headers: $this->headers,
            params: $params,
        );
    }

    public function query(string $key, ?string $default = null): ?string
    {
        return $this->query[$key] ?? $default;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->params[$key] ?? $default;
    }

    public static function normalizePath(string $raw): string
    {
        $path = str_replace('\\', '/', $raw);
        $path = explode('#', $path, 2)[0];
        $path = explode('?', $path, 2)[0];
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        if ($path === '' || $path === '/') {
            return '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        $trimmed = rtrim($path, '/');

        return $trimmed === '' ? '/' : $trimmed;
    }
}

<?php

declare(strict_types=1);

namespace Seteban\Http;

final class Router
{
    /**
     * @var list<array{
     *   method: string,
     *   pattern: string,
     *   regex: string,
     *   handler: callable|array{0: class-string, 1: string}
     * }>
     */
    private array $routes = [];

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function get(string $pattern, callable|array $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    public function post(string $pattern, callable|array $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    public function redirect(string $from, string $to, int $status = 301): void
    {
        $this->addRoute('GET', $from, static fn (): Response => Response::redirect($to, $status));
    }

    /**
     * @param callable(callable|array{0: class-string, 1: string}, Request): Response $resolver
     */
    public function dispatch(Request $request, callable $resolver): Response
    {
        $isHead = $request->method === 'HEAD';
        $lookupMethod = $isHead ? 'GET' : $request->method;

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }

            $allowedMethods[] = $route['method'];
            if ($route['method'] === 'GET') {
                $allowedMethods[] = 'HEAD';
            }

            if ($route['method'] !== $lookupMethod) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $response = $resolver($route['handler'], $request->withParams($params));

            return $isHead ? $response->withoutBody() : $response;
        }

        if ($allowedMethods !== []) {
            return Response::methodNotAllowed($allowedMethods);
        }

        return Response::notFound();
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    private function addRoute(string $method, string $pattern, callable|array $handler): void
    {
        $normalized = Request::normalizePath($pattern);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => self::compilePattern($normalized),
            'handler' => $handler,
        ];
    }

    private static function compilePattern(string $pattern): string
    {
        $parts = explode('/', $pattern);
        $compiled = [];

        foreach ($parts as $part) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $m)) {
                $compiled[] = '(?P<' . $m[1] . '>[a-z0-9-]+)';
            } else {
                $compiled[] = preg_quote($part, '#');
            }
        }

        return '#^' . implode('/', $compiled) . '$#';
    }
}

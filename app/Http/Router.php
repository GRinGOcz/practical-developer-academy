<?php

declare(strict_types=1);

namespace Pda\Http;

use Closure;

/**
 * Maps "METHOD /path/{slug}" to a handler. Placeholders only ever match slugs.
 *
 * @phpstan-type Handler Closure(array<string, string>, Request): Response
 */
final class Router
{
    /** @var list<array{string, string, Handler}> */
    private array $routes = [];

    /** @param Closure(Request): void $guard runs before every state-changing handler */
    public function __construct(private readonly Closure $guard)
    {
    }

    /** @param Handler $handler */
    public function get(string $path, Closure $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /** @param Handler $handler */
    public function post(string $path, Closure $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method === 'HEAD' ? 'GET' : $request->method;
        $allowed = [];
        foreach ($this->routes as [$routeMethod, $pattern, $handler]) {
            if (preg_match($pattern, $request->path, $matches) !== 1) {
                continue;
            }
            if ($routeMethod !== $method) {
                $allowed[] = $routeMethod;
                continue;
            }
            if ($method !== 'GET') {
                ($this->guard)($request);
            }

            return $handler(array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY), $request);
        }

        if ($allowed !== []) {
            throw new HttpError(405, ['Allow' => implode(', ', array_unique($allowed))]);
        }

        throw new HttpError(404);
    }

    /** @param Handler $handler */
    private function add(string $method, string $path, Closure $handler): void
    {
        $pattern = preg_replace('/\\\\\{([a-zA-Z]+)\\\\\}/', '(?<$1>[a-z0-9-]+)', preg_quote($path, '#'));
        $this->routes[] = [$method, "#^$pattern$#D", $handler];
    }
}

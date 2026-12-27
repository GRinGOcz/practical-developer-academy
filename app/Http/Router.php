<?php

declare(strict_types=1);

namespace Pda\Http;

use Closure;

/** Maps "METHOD /path/{slug}" to a handler. Placeholders only ever match slugs. */
final class Router
{
    /** @var list<array{string, string, Closure(array<string, string>): Response}> */
    private array $routes = [];

    /** @param Closure(array<string, string>): Response $handler */
    public function get(string $path, Closure $handler): void
    {
        $pattern = preg_replace('/\\\\\{([a-zA-Z]+)\\\\\}/', '(?<$1>[a-z0-9-]+)', preg_quote($path, '#'));
        $this->routes[] = ['GET', "#^$pattern$#D", $handler];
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

            return $handler(array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY));
        }

        if ($allowed !== []) {
            throw new HttpError(405, ['Allow' => implode(', ', array_unique($allowed))]);
        }

        throw new HttpError(404);
    }
}

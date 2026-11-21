<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http\Router;

use Kenny1911\PasswordExchange\Http\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Minimal path router. Route parameters are written as "{name}" segments
 * (for example, "/secrets/{id}") and exposed as request attributes.
 */
final class Router
{
    /**
     * @var list<Route>
     */
    private array $routes = [];

    /**
     * @param non-empty-string $pattern
     * @param \Closure(ServerRequestInterface): ResponseInterface $handler
     */
    public function get(string $pattern, \Closure $handler): self
    {
        $this->routes[] = new Route('GET', $pattern, $handler);

        return $this;
    }

    /**
     * @param non-empty-string $pattern
     * @param \Closure(ServerRequestInterface): ResponseInterface $handler
     */
    public function post(string $pattern, \Closure $handler): self
    {
        $this->routes[] = new Route('POST', $pattern, $handler);

        return $this;
    }

    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $attributes = self::match($route->pattern, $path);

            if (null === $attributes) {
                continue;
            }

            if (!\in_array($request->getMethod(), $route->methods, true)) {
                $allowedMethods = [...$allowedMethods, ...$route->methods];

                continue;
            }

            foreach ($attributes as $name => $value) {
                $request = $request->withAttribute($name, $value);
            }

            return ($route->handler)($request);
        }

        if ([] !== $allowedMethods) {
            throw new HttpException(405, 'Method Not Allowed', [
                'Allow' => implode(', ', array_unique($allowedMethods)),
            ]);
        }

        throw new HttpException(404, \sprintf('No route matches "%s %s".', $request->getMethod(), $path));
    }

    /**
     * @return array<string, string>|null
     */
    private static function match(string $pattern, string $path): ?array
    {
        $patternSegments = explode('/', trim($pattern, '/'));
        $pathSegments = explode('/', trim($path, '/'));

        if (\count($patternSegments) !== \count($pathSegments)) {
            return null;
        }

        $attributes = [];

        foreach ($patternSegments as $index => $segment) {
            $pathSegment = $pathSegments[$index] ?? null;

            if (null === $pathSegment) {
                return null;
            }

            if (1 === preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $matches)) {
                $attributes[$matches[1]] = rawurldecode($pathSegment);

                continue;
            }

            if ($segment !== $pathSegment) {
                return null;
            }
        }

        return $attributes;
    }
}

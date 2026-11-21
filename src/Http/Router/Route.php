<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http\Router;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class Route
{
    /** @var non-empty-list<non-empty-string> */
    public array $methods;

    /**
     * @param non-empty-string|non-empty-list<non-empty-string> $methods
     * @param non-empty-string $pattern
     * @param \Closure(ServerRequestInterface): ResponseInterface $handler
     */
    public function __construct(
        string|array $methods,
        public string $pattern,
        public \Closure $handler,
    ) {
        $this->methods = (array) $methods;
    }
}

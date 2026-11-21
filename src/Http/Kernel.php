<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http;

use Kenny1911\PasswordExchange\Http\Router\Router;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

final readonly class Kernel
{
    public function __construct(
        private Router $router,
        private LoggerInterface $logger,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            return $this->router->dispatch($request);
        } catch (HttpException $exception) {
            $headers = [
                'Content-Type' => 'text/plain; charset=utf-8',
                ...$exception->getHeaders(),
            ];

            return new Response($exception->getStatusCode(), $headers, $exception->getMessage());
        } catch (\Throwable $exception) {
            $this->logger->error('Unhandled exception while processing {method} {uri}: {message}', [
                'method' => $request->getMethod(),
                'uri' => (string) $request->getUri(),
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            return new Response(500, ['Content-Type' => 'text/plain; charset=utf-8'], 'Internal Server Error');
        }
    }
}

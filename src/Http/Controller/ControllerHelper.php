<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http\Controller;

use Kenny1911\PasswordExchange\Http\HttpException;
use Kenny1911\PasswordExchange\Templater\PhpTemplater;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ControllerHelper
{
    public function __construct(
        private PhpTemplater $templater,
    ) {}

    /**
     * @return array<array-key, mixed>
     *
     * @throws HttpException
     */
    public function decodeJsonObject(ServerRequestInterface $request): array
    {
        try {
            $data = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new HttpException(400, 'Invalid JSON body: ' . $exception->getMessage());
        }

        if (!\is_array($data)) {
            throw new HttpException(400, 'JSON body must be an object.');
        }

        return $data;
    }

    /**
     * @param non-empty-string $template
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], int $status = 200, array $headers = []): ResponseInterface
    {
        return $this->htmlResponse(
            html: $this->templater->render($template, $data),
            status: $status,
            headers: $headers,
        );
    }

    public function htmlResponse(string $html, int $status = 200, array $headers = []): ResponseInterface
    {
        return new Response(
            status: $status,
            headers: [
                ...$headers,
                'Content-Type' => 'text/html; charset=utf-8',
            ],
            body: $html,
        );
    }

    public function jsonResponse(mixed $data, int $status = 200, array $headers = []): ResponseInterface
    {
        return new Response(
            status: $status,
            headers: [
                ...$headers,
                'Content-Type' => 'application/json; charset=utf-8'
            ],
            body: json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }
}

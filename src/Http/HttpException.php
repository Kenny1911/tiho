<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Http;

final class HttpException extends \RuntimeException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $statusCode,
        string $message,
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function notFound(string $message = 'Not Found.', array $headers = []): self
    {
        return new self(404, $message, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function accessDenied(string $message = 'Forbidden.', array $headers = []): self
    {
        return new self(403, $message, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function badRequest(string $message = 'Bad Request.', array $headers = []): self
    {
        return new self(400, $message, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function unprocessableEntity(string $message = 'Unprocessable Entity.', array $headers = []): self
    {
        return new self(422, $message, $headers);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}

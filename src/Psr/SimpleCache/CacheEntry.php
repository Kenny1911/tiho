<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Psr\SimpleCache;

final readonly class CacheEntry
{
    public function __construct(
        public string $key,
        public mixed $value,
        public ?int $expiresAt,
    ) {}
}

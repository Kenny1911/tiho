<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Secret;

use Ramsey\Uuid\UuidInterface as Uuid;

final readonly class Secret
{
    public function __construct(
        public Uuid $id,
        public string $algo,
        public string $iv,
        public string $cipherText,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $expiredAt,
        public bool $ontTime,
    ) {}
}

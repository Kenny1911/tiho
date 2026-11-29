<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Secret;

use Psr\SimpleCache\CacheInterface;
use Ramsey\Uuid\UuidInterface as Uuid;

final readonly class SecretStorage
{
    public function __construct(
        private CacheInterface $cache,
    ) {}

    public function find(Uuid $id): ?Secret
    {
        $secret = $this->cache->get((string) $id);

        if (!$secret instanceof Secret) {
            return null;
        }

        if ($secret->id->equals($id)) {
            return $secret;
        }

        return null;
    }

    public function has(Uuid $id): bool
    {
        return null !== $this->find($id);
    }

    public function save(Secret $secret): void
    {
        $ttl = $secret->expiredAt->getTimestamp() - time();

        $this->cache->set((string) $secret->id, $secret, $ttl);
    }

    public function delete(Uuid $id): void
    {
        $this->cache->delete((string) $id);
    }
}

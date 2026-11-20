<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Psr\SimpleCache;

use Psr\SimpleCache\CacheInterface;

final readonly class FileCache implements CacheInterface
{
    private const string FILE_EXTENSION = '.cache';

    private string $directory;

    /**
     * @param non-empty-string $directory
     */
    public function __construct(string $directory)
    {
        $directory = rtrim($directory, '/\\');

        $this->directory = '' === $directory ? \DIRECTORY_SEPARATOR : $directory;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $entry = $this->readEntry($key);

        return null === $entry ? $default : $entry->value;
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $expiresAt = $this->resolveExpiresAt($ttl);

        if (null !== $expiresAt && $expiresAt <= time()) {
            return $this->delete($key);
        }

        $entry = new CacheEntry(
            key: $key,
            value: $value,
            expiresAt: $expiresAt,
        );

        return $this->writeFile($this->path($key), serialize($entry));
    }

    public function delete(string $key): bool
    {
        $path = $this->path($key);

        if (!is_file($path)) {
            return true;
        }

        return @unlink($path);
    }

    public function clear(): bool
    {
        if (!is_dir($this->directory)) {
            return true;
        }

        $files = scandir($this->directory);

        if (false === $files) {
            return false;
        }

        $success = true;

        foreach ($files as $file) {
            if ('.' === $file || '..' === $file || !str_ends_with($file, self::FILE_EXTENSION)) {
                continue;
            }

            $path = $this->pathFromFilename($file);

            if (!is_file($path)) {
                continue;
            }

            if (!@unlink($path)) {
                $success = false;
            }
        }

        return $success;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = $this->get($key, $default);
        }

        return $values;
    }

    /**
     * @param iterable<mixed, mixed> $values
     */
    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        $success = true;

        foreach ($values as $key => $value) {
            if (!\is_int($key) && !\is_string($key)) {
                throw new InvalidArgumentException('Cache key must be a string.');
            }

            if (!$this->set((string) $key, $value, $ttl)) {
                $success = false;
            }
        }

        return $success;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $success = true;

        foreach ($keys as $key) {
            if (!$this->delete($key)) {
                $success = false;
            }
        }

        return $success;
    }

    public function has(string $key): bool
    {
        return null !== $this->readEntry($key);
    }

    private function readEntry(string $key): ?CacheEntry
    {
        $path = $this->path($key);

        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);

        if (false === $contents) {
            return null;
        }

        $entry = @unserialize($contents, ['allowed_classes' => true]);

        if (!$entry instanceof CacheEntry) {
            return null;
        }

        if ($entry->key !== $key) {
            return null;
        }

        if (null !== $entry->expiresAt && $entry->expiresAt <= time()) {
            $this->delete($key);

            return null;
        }

        return $entry;
    }

    private function writeFile(string $path, string $contents): bool
    {
        $this->ensureDirectoryExists();

        $temporaryPath = tempnam($this->directory, 'tmp_');

        if (false === $temporaryPath) {
            return false;
        }

        try {
            if (false === @file_put_contents($temporaryPath, $contents, LOCK_EX)) {
                return false;
            }

            return @rename($temporaryPath, $path);
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }

    private function ensureDirectoryExists(): void
    {
        if (is_dir($this->directory)) {
            return;
        }

        if (!@mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException(\sprintf('Unable to create cache directory "%s".', $this->directory));
        }
    }

    private function resolveExpiresAt(null|int|\DateInterval $ttl): ?int
    {
        if (null === $ttl) {
            return null;
        }

        if (\is_int($ttl)) {
            return time() + $ttl;
        }

        return new \DateTimeImmutable()->add($ttl)->getTimestamp();
    }

    private function path(string $key): string
    {
        return $this->pathFromFilename(hash('sha256', $key) . self::FILE_EXTENSION);
    }

    private function pathFromFilename(string $filename): string
    {
        return rtrim($this->directory, '/\\') . \DIRECTORY_SEPARATOR . $filename;
    }
}

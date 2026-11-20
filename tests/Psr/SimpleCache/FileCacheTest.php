<?php

declare(strict_types=1);

namespace Kenny1911\Tests\PasswordExchange\Psr\SimpleCache;

use Kenny1911\PasswordExchange\Psr\SimpleCache\CacheEntry;
use Kenny1911\PasswordExchange\Psr\SimpleCache\FileCache;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FileCache::class)]
#[CoversClass(CacheEntry::class)]
final class FileCacheTest extends TestCase
{
    private string $directory;

    private FileCache $cache;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . \DIRECTORY_SEPARATOR
            . 'password-exchange-file-cache-'
            . bin2hex(random_bytes(8));
        $this->cache = new FileCache($this->directory);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);
    }

    #[DataProvider('dataSetAndGet')]
    public function testSetAndGet(mixed $value): void
    {
        self::assertTrue($this->cache->set('key', $value));
        self::assertSame($value, $this->cache->get('key'));
        self::assertTrue($this->cache->has('key'));
        self::assertFileExists($this->cachePath('key'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function dataSetAndGet(): iterable
    {
        yield 'string' => ['value'];
        yield 'int' => [42];
        yield 'float' => [3.14];
        yield 'true' => [true];
        yield 'false' => [false];
        yield 'null' => [null];
        yield 'array' => [['foo' => 'bar', 'nested' => ['baz' => 1]]];
    }

    public function testSetAndGetObject(): void
    {
        $value = new \stdClass();
        $value->foo = 'bar';

        self::assertTrue($this->cache->set('key', $value));

        $cached = $this->cache->get('key');

        self::assertInstanceOf(\stdClass::class, $cached);
        self::assertEquals($value, $cached);
    }

    public function testSetOverwritesExistingEntry(): void
    {
        self::assertTrue($this->cache->set('key', 'first'));
        self::assertTrue($this->cache->set('key', 'second'));

        self::assertSame('second', $this->cache->get('key'));
    }

    public function testCacheStoresCacheEntryObject(): void
    {
        self::assertTrue($this->cache->set('key', 'value'));

        $contents = file_get_contents($this->cachePath('key'));
        self::assertNotFalse($contents);

        $entry = unserialize($contents, ['allowed_classes' => true]);
        self::assertInstanceOf(CacheEntry::class, $entry);
        self::assertSame('key', $entry->key);
        self::assertSame('value', $entry->value);
        self::assertNull($entry->expiresAt);
    }

    public function testGetReturnsDefaultForMissingKey(): void
    {
        $default = new \stdClass();

        self::assertSame($default, $this->cache->get('missing', $default));
        self::assertFalse($this->cache->has('missing'));
    }

    public function testDelete(): void
    {
        self::assertTrue($this->cache->set('key', 'value'));

        self::assertTrue($this->cache->delete('key'));
        self::assertFalse($this->cache->has('key'));
        self::assertSame('default', $this->cache->get('key', 'default'));
        self::assertFileDoesNotExist($this->cachePath('key'));
    }

    public function testDeleteMissingKey(): void
    {
        self::assertTrue($this->cache->delete('missing'));
    }

    public function testClear(): void
    {
        self::assertTrue($this->cache->set('first', 'value'));
        self::assertTrue($this->cache->set('second', 'value'));

        $unrelatedFile = $this->directory . \DIRECTORY_SEPARATOR . 'keep.txt';
        self::assertNotFalse(file_put_contents($unrelatedFile, 'keep'));

        self::assertTrue($this->cache->clear());

        self::assertFalse($this->cache->has('first'));
        self::assertFalse($this->cache->has('second'));
        self::assertFileDoesNotExist($this->cachePath('first'));
        self::assertFileDoesNotExist($this->cachePath('second'));
        self::assertFileExists($unrelatedFile);
    }

    public function testClearWhenDirectoryDoesNotExist(): void
    {
        $cache = new FileCache($this->directory . \DIRECTORY_SEPARATOR . 'missing');

        self::assertTrue($cache->clear());
    }

    public function testGetMultiple(): void
    {
        self::assertTrue($this->cache->setMultiple([
            'first' => 1,
            'second' => 2,
            'null' => null,
        ]));

        $keys = (static function (): iterable {
            yield 'first';
            yield 'second';
            yield 'null';
            yield 'missing';
        })();

        self::assertSame(
            ['first' => 1, 'second' => 2, 'null' => null, 'missing' => 'default'],
            $this->cache->getMultiple($keys, 'default'),
        );
    }

    public function testSetMultiple(): void
    {
        self::assertTrue($this->cache->setMultiple([
            'first' => 1,
            'second' => 2,
        ]));

        self::assertSame(1, $this->cache->get('first'));
        self::assertSame(2, $this->cache->get('second'));
    }

    public function testDeleteMultiple(): void
    {
        self::assertTrue($this->cache->setMultiple([
            'first' => 1,
            'second' => 2,
        ]));

        self::assertTrue($this->cache->deleteMultiple(['first', 'second', 'missing']));

        self::assertFalse($this->cache->has('first'));
        self::assertFalse($this->cache->has('second'));
    }

    public function testSetWithPositiveIntTtlKeepsEntry(): void
    {
        self::assertTrue($this->cache->set('key', 'value', 60));

        self::assertTrue($this->cache->has('key'));
        self::assertSame('value', $this->cache->get('key'));
    }

    public function testSetWithPositiveDateIntervalTtlKeepsEntry(): void
    {
        self::assertTrue($this->cache->set('key', 'value', new \DateInterval('PT1H')));

        self::assertTrue($this->cache->has('key'));
        self::assertSame('value', $this->cache->get('key'));
    }

    #[DataProvider('dataSetWithExpiredTtlDeletesEntry')]
    public function testSetWithExpiredTtlDeletesEntry(null|int|\DateInterval $ttl): void
    {
        self::assertTrue($this->cache->set('key', 'old value'));

        self::assertTrue($this->cache->set('key', 'new value', $ttl));

        self::assertFalse($this->cache->has('key'));
        self::assertSame('default', $this->cache->get('key', 'default'));
        self::assertFileDoesNotExist($this->cachePath('key'));
    }

    /**
     * @return iterable<string, array{null|int|\DateInterval}>
     */
    public static function dataSetWithExpiredTtlDeletesEntry(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'zero interval' => [new \DateInterval('PT0S')];
    }

    public function testExpiredEntryIsDeletedOnRead(): void
    {
        self::assertTrue($this->cache->set('warmup', 'value'));

        $expiredEntry = new CacheEntry(
            key: 'key',
            value: 'value',
            expiresAt: time() - 1,
        );

        self::assertNotFalse(file_put_contents($this->cachePath('key'), serialize($expiredEntry)));

        self::assertFalse($this->cache->has('key'));
        self::assertSame('default', $this->cache->get('key', 'default'));
        self::assertFileDoesNotExist($this->cachePath('key'));
    }

    #[DataProvider('dataInvalidCacheContentsAreTreatedAsMiss')]
    public function testInvalidCacheContentsAreTreatedAsMiss(string $contents): void
    {
        self::assertTrue($this->cache->set('warmup', 'value'));
        self::assertNotFalse(file_put_contents($this->cachePath('key'), $contents));

        self::assertSame('default', $this->cache->get('key', 'default'));
        self::assertFalse($this->cache->has('key'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function dataInvalidCacheContentsAreTreatedAsMiss(): iterable
    {
        yield 'invalid serialized data' => ['invalid'];
        yield 'array instead of cache entry' => [serialize([
            'key' => 'key',
            'value' => 'value',
            'expiresAt' => null,
        ])];
        yield 'cache entry with another key' => [serialize(new CacheEntry(
            key: 'another-key',
            value: 'value',
            expiresAt: null,
        ))];
    }

    public function testSetCreatesCacheDirectory(): void
    {
        $directory = $this->directory . \DIRECTORY_SEPARATOR . 'nested' . \DIRECTORY_SEPARATOR . 'cache';
        $cache = new FileCache($directory);

        self::assertTrue($cache->set('key', 'value'));

        self::assertDirectoryExists($directory);
        self::assertSame('value', $cache->get('key'));
    }

    private function cachePath(string $key): string
    {
        return $this->directory . \DIRECTORY_SEPARATOR . hash('sha256', $key) . '.cache';
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = scandir($directory);

        if (false === $files) {
            return;
        }

        foreach ($files as $file) {
            if ('.' === $file || '..' === $file) {
                continue;
            }

            $path = $directory . \DIRECTORY_SEPARATOR . $file;

            if (is_dir($path)) {
                $this->removeDirectory($path);

                continue;
            }

            @unlink($path);
        }

        @rmdir($directory);
    }
}

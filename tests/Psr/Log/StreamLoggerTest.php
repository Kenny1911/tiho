<?php

declare(strict_types=1);

namespace Kenny1911\Tests\PasswordExchange\Psr\Log;

use Kenny1911\PasswordExchange\Psr\Log\StreamLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;

#[CoversClass(StreamLogger::class)]
final class StreamLoggerTest extends TestCase
{
    private string $directory;

    /**
     * @var resource
     */
    private mixed $stream;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . \DIRECTORY_SEPARATOR
            . 'password-exchange-stream-logger-'
            . bin2hex(random_bytes(8));

        self::assertTrue(mkdir($this->directory, 0o775));

        $stream = fopen('php://memory', 'w+');
        self::assertNotFalse($stream);

        $this->stream = $stream;
    }

    protected function tearDown(): void
    {
        if (\is_resource($this->stream)) {
            fclose($this->stream);
        }

        $file = $this->filePath();

        if (is_file($file)) {
            @unlink($file);
        }

        @rmdir($this->directory);
    }

    #[DataProvider('dataLogWritesLevel')]
    public function testLogWritesLevel(string $level): void
    {
        $this->logger()->log($level, 'message');

        self::assertMatchesRegularExpression(
            '/^\[[^\]]+\] ' . strtoupper($level) . ': message\n$/',
            $this->readStream(),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function dataLogWritesLevel(): iterable
    {
        yield 'debug' => [LogLevel::DEBUG];
        yield 'info' => [LogLevel::INFO];
        yield 'notice' => [LogLevel::NOTICE];
        yield 'warning' => [LogLevel::WARNING];
        yield 'error' => [LogLevel::ERROR];
        yield 'critical' => [LogLevel::CRITICAL];
        yield 'alert' => [LogLevel::ALERT];
        yield 'emergency' => [LogLevel::EMERGENCY];
    }

    public function testConvenienceMethodsDelegateToLog(): void
    {
        $logger = $this->logger();

        $logger->emergency('emergency');
        $logger->alert('alert');
        $logger->critical('critical');
        $logger->error('error');
        $logger->warning('warning');
        $logger->notice('notice');
        $logger->info('info');
        $logger->debug('debug');

        $record = $this->readStream();

        foreach ([
            LogLevel::EMERGENCY => 'emergency',
            LogLevel::ALERT => 'alert',
            LogLevel::CRITICAL => 'critical',
            LogLevel::ERROR => 'error',
            LogLevel::WARNING => 'warning',
            LogLevel::NOTICE => 'notice',
            LogLevel::INFO => 'info',
            LogLevel::DEBUG => 'debug',
        ] as $level => $message) {
            self::assertStringContainsString('] ' . strtoupper($level) . ': ' . $message . "\n", $record);
        }
    }

    public function testWritesRecordInExpectedFormat(): void
    {
        $this->logger()->info('Message');

        self::assertMatchesRegularExpression(
            '/^\[\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}\] INFO: Message\n$/',
            $this->readStream(),
        );
    }

    public function testUsesCustomDateFormat(): void
    {
        $this->logger(dateFormat: '\y\e\a\r')->info('Message');

        self::assertSame("[year] INFO: Message\n", $this->readStream());
    }

    /**
     * @param array<array-key, mixed> $context
     */
    #[DataProvider('dataInterpolatesContext')]
    public function testInterpolatesContext(string $template, array $context, string $expectedMessage): void
    {
        $this->logger()->info($template, $context);

        self::assertMatchesRegularExpression(
            '/^\[[^\]]+\] INFO: ' . preg_quote($expectedMessage, '/') . ' /',
            $this->readStream(),
        );
    }

    /**
     * @return iterable<string, array{string, array<array-key, mixed>, string}>
     */
    public static function dataInterpolatesContext(): iterable
    {
        yield 'string' => ['Hello {name}', ['name' => 'alice'], 'Hello alice'];
        yield 'integer' => ['Count: {count}', ['count' => 42], 'Count: 42'];
        yield 'float' => ['Ratio: {ratio}', ['ratio' => 1.5], 'Ratio: 1.5'];
        yield 'true' => ['Enabled: {enabled}', ['enabled' => true], 'Enabled: true'];
        yield 'false' => ['Enabled: {enabled}', ['enabled' => false], 'Enabled: false'];
        yield 'null' => ['Value: {value}', ['value' => null], 'Value: null'];
        yield 'stringable' => [
            'Hello {name}',
            ['name' => new class implements \Stringable {
                public function __toString(): string
                {
                    return 'bob';
                }
            }],
            'Hello bob',
        ];
        yield 'multiple placeholders' => ['{first} and {second}', ['first' => 'a', 'second' => 'b'], 'a and b'];
        yield 'repeated placeholder' => ['{name} {name}', ['name' => 'alice'], 'alice alice'];
        yield 'array is not interpolated' => ['Items: {items}', ['items' => ['a']], 'Items: {items}'];
        yield 'numeric key is not interpolated' => ['Value: {0}', [0 => 'zero'], 'Value: {0}'];
        yield 'missing placeholder is left as is' => ['Hello {name}', ['other' => 'value'], 'Hello {name}'];
    }

    public function testStringableMessage(): void
    {
        $message = new class implements \Stringable {
            public function __toString(): string
            {
                return 'Stringable message';
            }
        };

        $this->logger()->info($message);

        self::assertStringContainsString('] INFO: Stringable message' . "\n", $this->readStream());
    }

    public function testAppendsJsonContext(): void
    {
        $this->logger()->info('Message', [
            'path' => '/var/log/app.log',
            'text' => 'привет',
            'nested' => ['key' => 'value'],
        ]);

        self::assertStringContainsString(
            '] INFO: Message {"path":"/var/log/app.log","text":"привет","nested":{"key":"value"}}' . "\n",
            $this->readStream(),
        );
    }

    public function testDoesNotAppendContextWhenItIsEmpty(): void
    {
        $this->logger()->info('Message');

        self::assertMatchesRegularExpression(
            '/^\[[^\]]+\] INFO: Message\n$/',
            $this->readStream(),
        );
    }

    public function testFiltersRecordsBelowMinimumLevel(): void
    {
        $logger = $this->logger(minimumLevel: LogLevel::WARNING);

        $logger->debug('debug');
        $logger->notice('notice');

        self::assertSame('', $this->readStream());

        $logger->warning('warning');
        $logger->error('error');

        $record = $this->readStream();

        self::assertStringContainsString('] WARNING: warning' . "\n", $record);
        self::assertStringContainsString('] ERROR: error' . "\n", $record);
        self::assertStringNotContainsString('] DEBUG:', $record);
        self::assertStringNotContainsString('] NOTICE:', $record);
    }

    #[DataProvider('dataThrowsOnInvalidLevel')]
    public function testThrowsOnInvalidLevel(mixed $level): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown log level');

        $this->logger()->log($level, 'message');
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function dataThrowsOnInvalidLevel(): iterable
    {
        yield 'unknown string' => ['unknown'];
        yield 'empty string' => [''];
        yield 'uppercase string' => ['INFO'];
        yield 'integer' => [42];
        yield 'null' => [null];
        yield 'object' => [new \stdClass()];
    }

    public function testThrowsOnInvalidMinimumLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown log level "verbose"');

        new StreamLogger($this->stream, 'verbose');
    }

    public function testWritesToFile(): void
    {
        $path = $this->filePath();
        $logger = new StreamLogger($path);

        $logger->info('Message');
        unset($logger);

        self::assertFileExists($path);

        $contents = file_get_contents($path);
        self::assertNotFalse($contents);
        self::assertStringContainsString('] INFO: Message' . "\n", $contents);
    }

    public function testAppendsToExistingFile(): void
    {
        $path = $this->filePath();
        self::assertNotFalse(file_put_contents($path, "existing\n"));

        $logger = new StreamLogger($path);
        $logger->info('Message');
        unset($logger);

        $contents = file_get_contents($path);
        self::assertNotFalse($contents);
        self::assertStringStartsWith("existing\n", $contents);
        self::assertStringContainsString('] INFO: Message' . "\n", $contents);
    }

    public function testThrowsWhenFileCannotBeOpened(): void
    {
        $path = $this->directory . \DIRECTORY_SEPARATOR . 'missing' . \DIRECTORY_SEPARATOR . 'app.log';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(\sprintf('Unable to open log file "%s" for writing.', $path));

        new StreamLogger($path);
    }

    public function testDoesNotCloseExternalStream(): void
    {
        $logger = new StreamLogger($this->stream);
        $logger->info('Message');
        unset($logger);

        self::assertIsResource($this->stream);
        self::assertStringContainsString('] INFO: Message' . "\n", $this->readStream());
    }

    public function testThrowsWhenStreamIsNotWritable(): void
    {
        $stream = fopen('php://memory', 'r');
        self::assertNotFalse($stream);

        $logger = new StreamLogger($stream);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to write log record.');

        try {
            $logger->info('Message');
        } finally {
            fclose($stream);
        }
    }

    public function testThrowsWhenDestinationIsNotStreamOrPath(): void
    {
        $stream = fopen('php://memory', 'w+');
        self::assertNotFalse($stream);
        fclose($stream);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Log destination must be a stream resource or a file path.');

        new StreamLogger($stream);
    }

    public function testCreatesStdoutLogger(): void
    {
        self::assertSame(STDOUT, $this->streamOf(StreamLogger::stdout()));
    }

    public function testCreatesStderrLogger(): void
    {
        self::assertSame(STDERR, $this->streamOf(StreamLogger::stderr()));
    }

    /**
     * @param non-empty-string $dateFormat
     */
    private function logger(
        string $minimumLevel = LogLevel::DEBUG,
        string $dateFormat = StreamLogger::DEFAULT_DATE_FORMAT,
    ): StreamLogger {
        return new StreamLogger($this->stream, $minimumLevel, $dateFormat);
    }

    private function readStream(): string
    {
        rewind($this->stream);

        $contents = stream_get_contents($this->stream);
        self::assertNotFalse($contents);

        return $contents;
    }

    /**
     * @return non-empty-string
     */
    private function filePath(): string
    {
        return $this->directory . \DIRECTORY_SEPARATOR . 'app.log';
    }

    /**
     * @return resource
     */
    private function streamOf(StreamLogger $logger): mixed
    {
        $property = new \ReflectionProperty(StreamLogger::class, 'stream');

        $stream = $property->getValue($logger);
        self::assertIsResource($stream);

        return $stream;
    }
}

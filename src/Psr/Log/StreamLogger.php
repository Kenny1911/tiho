<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Psr\Log;

use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;

/**
 * Writes log records to an arbitrary stream or file.
 *
 * The destination is either a stream resource (for example, a memory stream
 * in tests) or a file path. Files are opened in append mode.
 */
final class StreamLogger extends AbstractLogger
{
    public const string DEFAULT_DATE_FORMAT = 'Y-m-d\TH:i:sP';
    private const array SEVERITY = [
        LogLevel::DEBUG => 0,
        LogLevel::INFO => 1,
        LogLevel::NOTICE => 2,
        LogLevel::WARNING => 3,
        LogLevel::ERROR => 4,
        LogLevel::CRITICAL => 5,
        LogLevel::ALERT => 6,
        LogLevel::EMERGENCY => 7,
    ];

    private readonly bool $ownsStream;

    /**
     * @var resource
     */
    private readonly mixed $stream;

    private readonly int $minimumSeverity;

    /**
     * @param resource|non-empty-string $stream     a stream resource or a path to a file to append logs to
     * @param non-empty-string          $dateFormat
     */
    public function __construct(
        mixed $stream,
        string $minimumLevel = LogLevel::DEBUG,
        private readonly string $dateFormat = self::DEFAULT_DATE_FORMAT,
    ) {
        $this->minimumSeverity = self::parseLevel($minimumLevel)[1];

        if (\is_string($stream)) {
            $resource = @fopen($stream, 'a');

            if (false === $resource) {
                throw new \RuntimeException(\sprintf('Unable to open log file "%s" for writing.', $stream));
            }

            $stream = $resource;
            $this->ownsStream = true;
        } else {
            $this->ownsStream = false;
        }

        if (!\is_resource($stream)) {
            throw new \InvalidArgumentException('Log destination must be a stream resource or a file path.');
        }

        $this->stream = $stream;
    }

    public function __destruct()
    {
        if ($this->ownsStream) {
            @fclose($this->stream);
        }
    }

    /**
     * @param non-empty-string $dateFormat
     */
    public static function stdout(
        string $minimumLevel = LogLevel::DEBUG,
        string $dateFormat = self::DEFAULT_DATE_FORMAT,
    ): self {
        return new self(STDOUT, $minimumLevel, $dateFormat);
    }

    /**
     * @param non-empty-string $dateFormat
     */
    public static function stderr(
        string $minimumLevel = LogLevel::DEBUG,
        string $dateFormat = self::DEFAULT_DATE_FORMAT,
    ): self {
        return new self(STDERR, $minimumLevel, $dateFormat);
    }

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        [$level, $severity] = self::parseLevel($level);

        if ($severity < $this->minimumSeverity) {
            return;
        }

        $record = \sprintf(
            '[%s] %s: %s',
            new \DateTimeImmutable()->format($this->dateFormat),
            strtoupper($level),
            $this->interpolate((string) $message, $context),
        );

        if ([] !== $context) {
            $encodedContext = json_encode(
                $context,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR,
            );

            if (false !== $encodedContext) {
                $record .= ' ' . $encodedContext;
            }
        }

        if (false === @fwrite($this->stream, $record . "\n")) {
            throw new \RuntimeException('Unable to write log record.');
        }
    }

    /**
     * @param array<array-key, mixed> $context
     */
    private function interpolate(string $message, array $context): string
    {
        $replacements = [];

        foreach ($context as $key => $value) {
            if (!\is_string($key)) {
                continue;
            }

            $replacement = match (true) {
                $value instanceof \Stringable => (string) $value,
                \is_bool($value) => $value ? 'true' : 'false',
                null === $value => 'null',
                \is_scalar($value) => (string) $value,
                default => null,
            };

            if (null !== $replacement) {
                $replacements['{' . $key . '}'] = $replacement;
            }
        }

        return strtr($message, $replacements);
    }

    /**
     * @return array{string, int}
     */
    private static function parseLevel(mixed $level): array
    {
        if (!\is_string($level) || !isset(self::SEVERITY[$level])) {
            throw new InvalidArgumentException(\sprintf(
                'Unknown log level "%s". Expected one of: %s.',
                \is_string($level) ? $level : get_debug_type($level),
                implode(', ', array_keys(self::SEVERITY)),
            ));
        }

        return [$level, self::SEVERITY[$level]];
    }
}

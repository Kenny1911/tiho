<?php

declare(strict_types=1);

namespace Kenny1911\PasswordExchange\Psr\SimpleCache;

use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

final class InvalidArgumentException extends \InvalidArgumentException implements PsrInvalidArgumentException {}

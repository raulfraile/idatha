<?php

declare(strict_types=1);

namespace Idatha\Exception;

/**
 * Thrown when a key does not exist.
 */
final class KeyNotFoundException extends \OutOfBoundsException implements IdathaException
{
    /**
     * @internal
     */
    public static function fromKey(mixed $key): self
    {
        return new self('The key does not exist'.(is_scalar($key) ? ': '.var_export($key, true) : ''));
    }
}

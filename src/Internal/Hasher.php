<?php

declare(strict_types=1);

namespace Idatha\Internal;

use Idatha\Hashable;

/**
 * Compares values as === does, except for objects that implement Hashable, and NAN, which is equal to itself.
 *
 * @internal
 */
final class Hasher
{
    /**
     * Converts a value to a key of an array. Different values have different keys, except for Hashable objects.
     */
    public static function hash(mixed $value): int|string
    {
        if ($value instanceof Hashable) {
            $hash = $value->hash();

            return is_int($hash) ? 'hi'.$hash : 'hs'.$hash;
        }

        return self::hashStrictly($value);
    }

    public static function equals(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }

        if ($a instanceof Hashable) {
            return $a->equals($b);
        }

        return is_float($a) && is_float($b) && is_nan($a) && is_nan($b);
    }

    private static function hashStrictly(mixed $value): int|string
    {
        return match (true) {
            is_int($value) => $value,
            // without the prefix, PHP would convert '1' to 1
            is_string($value) => 's'.$value,
            // 0.0 and -0.0 are equal
            is_float($value) => is_nan($value) ? 'fn' : 'f'.pack('E', $value + 0.0),
            is_bool($value) => $value ? 'bt' : 'bf',
            null === $value => 'n',
            is_array($value) => 'a'.self::hashArray($value),
            is_object($value) => 'o'.spl_object_id($value),
            is_resource($value) => 'r'.get_resource_id($value),
            // closed resource
            default => 'c'.get_debug_type($value),
        };
    }

    /**
     * @param array<array-key, mixed> $array
     */
    private static function hashArray(array $array): string
    {
        $hash = '';
        foreach ($array as $key => $value) {
            // the lengths avoid that different arrays have the same result
            foreach ([$key, $value] as $part) {
                $part = self::hashStrictly($part);
                $part = is_int($part) ? 'i'.$part : $part;
                $hash .= strlen($part).':'.$part;
            }
        }

        return $hash;
    }
}

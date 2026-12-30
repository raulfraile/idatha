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
     *
     * Integers and most strings do not change. The other values start with a null byte, and also the strings that go before
     * ':', as PHP would convert '1' to 1. The digits, the minus sign and the null byte are before it.
     */
    public static function hash(mixed $value): int|string
    {
        if ($value instanceof Hashable) {
            $hash = $value->hash();

            return (is_int($hash) ? "\0hi" : "\0hs").$hash;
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
            is_string($value) => $value > ':' ? $value : "\0s".$value,
            // 0.0 and -0.0 are equal
            is_float($value) => is_nan($value) ? "\0fn" : "\0f".pack('E', $value + 0.0),
            is_bool($value) => $value ? "\0bt" : "\0bf",
            null === $value => "\0n",
            is_array($value) => "\0a".self::hashArray($value),
            is_object($value) => "\0o".spl_object_id($value),
            is_resource($value) => "\0r".get_resource_id($value),
            // closed resource
            default => "\0c".get_debug_type($value),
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
                $part = is_int($part) ? "\0i".$part : $part;
                $hash .= strlen($part).':'.$part;
            }
        }

        return $hash;
    }
}

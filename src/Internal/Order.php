<?php

declare(strict_types=1);

namespace Idatha\Internal;

/**
 * Order of the sorted structures.
 *
 * @internal
 */
final class Order
{
    /**
     * As <=> does, except for strings: it considers that '10' and '1e1' are equal.
     */
    public static function compare(mixed $a, mixed $b): int
    {
        return is_string($a) && is_string($b) ? strcmp($a, $b) : $a <=> $b;
    }
}

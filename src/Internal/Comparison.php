<?php

declare(strict_types=1);

namespace Idatha\Internal;

use Idatha\Collection;

/**
 * Compares the contents of two structures.
 *
 * @internal
 */
final class Comparison
{
    /**
     * As Hasher does, but the structures inside others are also compared by their contents.
     */
    public static function areEqual(mixed $a, mixed $b): bool
    {
        return Hasher::equals($a, $b) || ($a instanceof Collection && $a->equals($b));
    }

    /**
     * @param list<mixed> $a
     * @param list<mixed> $b
     */
    public static function areListsEqual(array $a, array $b): bool
    {
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $i => $value) {
            if ($value !== $b[$i] && !self::areEqual($value, $b[$i])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks whether two tables have the same keys, in any order, with the same values.
     *
     * @template TKeyA
     * @template TValueA
     * @template TKeyB
     * @template TValueB
     *
     * @param Table<TKeyA, TValueA>                      $a
     * @param Table<TKeyB, TValueB>                      $b
     * @param (callable(TValueA, TValueB): bool)|null $compare Compares two values
     */
    public static function areTablesEqual(Table $a, Table $b, ?callable $compare = null): bool
    {
        if (count($a->keys) !== count($b->keys)) {
            return false;
        }
        $compare ??= self::areEqual(...);
        foreach ($a->keys as $slot => $key) {
            $otherSlot = $b->find($key);
            if (null === $otherSlot || ([] !== $a->values && !$compare($a->values[$slot], $b->values[$otherSlot]))) {
                return false;
            }
        }

        return true;
    }
}

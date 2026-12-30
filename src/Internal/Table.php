<?php

declare(strict_types=1);

namespace Idatha\Internal;

use Idatha\Hashable;

/**
 * Hash table that accepts any type of key, and keeps the order in which they were added.
 *
 * Each key has a slot: the key of the internal arrays.
 *
 * @internal
 *
 * @template TKey
 * @template TValue
 */
final class Table
{
    /**
     * @var array<array-key, TKey>
     */
    public private(set) array $keys = [];

    /**
     * Values, if the keys have them.
     *
     * @var array<array-key, TValue>
     */
    public private(set) array $values = [];

    /**
     * Number of slots used by the Hashable objects that share a hash, if there are several.
     *
     * @var array<array-key, int>
     */
    private array $collisions = [];

    /**
     * Whether any key implements Hashable, or did.
     */
    private bool $hasHashables = false;

    /**
     * Gets the slot of a key, or NULL if it does not exist.
     */
    public function find(mixed $key): int|string|null
    {
        if (is_int($key)) {
            $slot = $key;
        } elseif (is_string($key)) {
            $slot = $key > ':' ? $key : "\0s".$key;
        } elseif ($key instanceof Hashable) {
            return $this->findHashable($key, Hasher::hash($key));
        } else {
            $slot = Hasher::hash($key);
        }

        // isset() is faster, but it does not work with the key NULL
        return isset($this->keys[$slot]) || array_key_exists($slot, $this->keys) ? $slot : null;
    }

    /**
     * Adds a key without a value, if it does not exist, and gets its slot.
     *
     * @param TKey $key
     *
     * @phpstan-impure
     */
    public function add(mixed $key): int|string
    {
        if (is_int($key)) {
            $slot = $key;
        } elseif (is_string($key)) {
            $slot = $key > ':' ? $key : "\0s".$key;
        } else {
            $slot = Hasher::hash($key);
            if ($key instanceof Hashable) {
                $this->hasHashables = true;
                $slot = $this->findHashable($key, $slot) ?? $this->createSlot($slot);
            }
        }

        // an existing key is kept, as it may be a different object
        if (!isset($this->keys[$slot])) {
            $this->keys[$slot] = $key;
        }

        return $slot;
    }

    /**
     * Adds a key, or replaces its value. The position of an existing key does not change.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @phpstan-impure
     *
     * @return array-key Slot of the key
     */
    public function set(mixed $key, mixed $value): int|string
    {
        $slot = $this->add($key);
        $this->values[$slot] = $value;

        return $slot;
    }

    /**
     * Adds a value to the list of a key. Reading the list and replacing it would copy all its values.
     *
     * @template TListKey
     * @template TElement
     *
     * @param self<TListKey, list<TElement>> $table
     * @param TListKey                       $key
     * @param TElement                       $value
     */
    public static function append(self $table, mixed $key, mixed $value): void
    {
        $table->values[$table->add($key)][] = $value;
    }

    /**
     * Adds several keys without values. It is faster than calling add() for each one.
     *
     * @param iterable<TKey> $keys
     *
     * @phpstan-impure
     */
    public function addAll(iterable $keys): void
    {
        foreach ($keys as $key) {
            if (is_int($key)) {
                $this->keys[$key] ??= $key;
            } elseif (is_string($key)) {
                $this->keys[$key > ':' ? $key : "\0s".$key] ??= $key;
            } else {
                $this->add($key);
            }
        }
    }

    /**
     * Adds a number to the one of a key, which is 0 if it does not exist.
     *
     * @template TCounted
     *
     * @param self<TCounted, int<1, max>> $table
     * @param TCounted                    $key
     * @param int<1, max>                 $number
     */
    public static function increment(self $table, mixed $key, int $number): void
    {
        $slot = $table->add($key);
        $current = $table->values[$slot] ?? 0;
        if ($current > PHP_INT_MAX - $number) {
            throw new \OverflowException('The number is too big');
        }
        $table->values[$slot] = $current + $number;
    }

    /**
     * Copies the table with only some of its keys.
     *
     * @param array<array-key, TKey> $keys Keys of this table, with their slots
     *
     * @return self<TKey, TValue>
     */
    public function withKeys(array $keys): self
    {
        $result = clone $this;
        $result->keys = $keys;
        if ([] !== $this->values) {
            $result->values = array_intersect_key($this->values, $keys);
        }

        return $result;
    }

    /**
     * Copies the table with other values.
     *
     * @template TNew
     *
     * @param array<array-key, TNew> $values Value of each slot
     *
     * @return self<TKey, TNew>
     */
    public function withValues(array $values): self
    {
        /** @var self<TKey, TNew> $result */
        $result = new self();
        $result->keys = $this->keys;
        $result->collisions = $this->collisions;
        $result->hasHashables = $this->hasHashables;
        $result->values = $values;

        return $result;
    }

    /**
     * Gets the keys, with their slots, that are in another table, or those that are not.
     *
     * @template TOtherKey
     * @template TOtherValue
     *
     * @param self<TOtherKey, TOtherValue> $other
     *
     * @return array<array-key, TKey>
     */
    public function compareKeys(self $other, bool $exist): array
    {
        if ($this->hasHashables && $other->hasHashables) {
            // equal objects may have different slots
            return array_filter($this->keys, static fn(mixed $key): bool => (null !== $other->find($key)) === $exist);
        }

        return $exist ? array_intersect_key($this->keys, $other->keys) : array_diff_key($this->keys, $other->keys);
    }

    /**
     * @phpstan-impure
     */
    public function removeSlot(int|string $slot): void
    {
        unset($this->keys[$slot], $this->values[$slot]);

        if ([] === $this->collisions) {
            return;
        }
        // without the number that createSlot() adds, it is the hash
        $hash = strstr((string) $slot, "\0");
        if (false === $hash || !isset($this->collisions[$hash])) {
            return;
        }
        $count = $this->collisions[$hash];
        while ($count > 1 && !array_key_exists(($count - 1).$hash, $this->keys)) {
            $count--;
        }
        if ($count > 1) {
            $this->collisions[$hash] = $count;
        } else {
            unset($this->collisions[$hash]);
        }
    }

    /**
     * @return list<array{TKey, TValue}>
     */
    public function toPairs(): array
    {
        $pairs = [];
        foreach ($this->keys as $slot => $key) {
            $pairs[] = [$key, $this->values[$slot]];
        }

        return $pairs;
    }

    private function findHashable(Hashable $key, int|string $hash): int|string|null
    {
        for ($i = 0, $count = $this->collisions[$hash] ?? 1; $i < $count; $i++) {
            $slot = 0 === $i ? $hash : $i.$hash;
            if (array_key_exists($slot, $this->keys) && Hasher::equals($this->keys[$slot], $key)) {
                return $slot;
            }
        }

        return null;
    }

    private function createSlot(int|string $hash): int|string
    {
        for ($i = 0; ; $i++) {
            $slot = 0 === $i ? $hash : $i.$hash;
            if (!array_key_exists($slot, $this->keys)) {
                if ($i > 0) {
                    $this->collisions[$hash] = max($this->collisions[$hash] ?? 1, $i + 1);
                }

                return $slot;
            }
        }
    }
}

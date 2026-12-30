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
     * @phpstan-impure
     */
    public function removeSlot(int|string $slot): void
    {
        unset($this->keys[$slot], $this->values[$slot]);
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

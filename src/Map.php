<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Values with a key of any type, in the order in which the keys were added.
 *
 * Keys are compared as === does: 1 and '1' are different. See Hashable to compare objects by value.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, TValue>
 * @implements \ArrayAccess<TKey, TValue>
 */
final class Map implements Collection, \ArrayAccess
{
    /**
     * @use Pairs<TKey, TValue>
     */
    use Pairs;

    /**
     * @var Table<TKey, TValue>
     */
    private Table $table;

    /**
     * PHP converts the keys of an array such as ['1' => 'a'] to integers. See fromPairs() to avoid it.
     *
     * @param iterable<TKey, TValue> $values
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        $this->setAll($values);
    }

    /**
     * Creates a map from a list of pairs, such as [[$key, $value], [$key2, $value2]].
     *
     * @template TPairKey
     * @template TPairValue
     *
     * @param iterable<array{TPairKey, TPairValue}> $pairs
     *
     * @return self<TPairKey, TPairValue>
     */
    public static function fromPairs(iterable $pairs): self
    {
        /** @var self<TPairKey, TPairValue> $map */
        $map = new self();
        foreach ($pairs as [$key, $value]) {
            $map->set($key, $value);
        }

        return $map;
    }

    /**
     * Adds a key, or replaces its value.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @phpstan-impure
     */
    public function set(mixed $key, mixed $value): static
    {
        $this->table->set($key, $value);

        return $this;
    }

    /**
     * @param iterable<TKey, TValue> $values
     *
     * @phpstan-impure
     */
    public function setAll(iterable $values): static
    {
        foreach ($values as $key => $value) {
            $this->table->set($key, $value);
        }

        return $this;
    }

    /**
     * Gets the value of a key, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TValue
     */
    public function get(mixed $key): mixed
    {
        // faster way for the most common keys, if the value is not NULL
        if ((is_int($key) || (is_string($key) && $key > ':')) && isset($this->table->values[$key])) {
            return $this->table->values[$key];
        }

        $slot = $this->table->find($key);
        if (null === $slot) {
            throw KeyNotFoundException::fromKey($key);
        }

        return $this->table->values[$slot];
    }

    /**
     * Gets the value of a key, or another value if the key does not exist.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TValue|TDefault
     */
    public function getOr(mixed $key, mixed $default): mixed
    {
        $slot = $this->table->find($key);

        return null === $slot ? $default : $this->table->values[$slot];
    }

    public function has(mixed $key): bool
    {
        return null !== $this->table->find($key);
    }

    /**
     * Removes a key, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): static
    {
        $slot = $this->table->find($key);
        if (null !== $slot) {
            $this->table->removeSlot($slot);
        }

        return $this;
    }

    /**
     * @return Set<TKey>
     */
    public function keys(): Set
    {
        return Set::fromTable($this->table->withValues([]));
    }

    /**
     * @return Vector<TValue>
     */
    public function values(): Vector
    {
        return new Vector($this->table->values);
    }

    /**
     * Gets a list of [key, value], for any type of key.
     *
     * @return list<array{TKey, TValue}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return $this->table->toPairs();
    }

    /**
     * Gets the keys of this map and others. If a key exists in both, it has the last value.
     *
     * @param iterable<TKey, TValue> $values
     *
     * @return self<TKey, TValue>
     */
    public function merge(iterable $values): self
    {
        return (clone $this)->setAll($values);
    }

    /**
     * Applies a function to the values, and keeps the keys.
     *
     * @template TResult
     *
     * @param callable(TValue, TKey): TResult $callback
     *
     * @return self<TKey, TResult>
     */
    public function map(callable $callback): self
    {
        $keys = $this->table->keys;
        $values = [];
        foreach ($this->table->values as $slot => $value) {
            $values[$slot] = $callback($value, $keys[$slot]);
        }

        /** @var self<TKey, TResult> $result */
        $result = new self();
        $result->table = $this->table->withValues($values);

        return $result;
    }

    /**
     * Gets the elements for which the function returns TRUE.
     *
     * @param callable(TValue, TKey): bool $callback
     *
     * @return self<TKey, TValue>
     */
    public function filter(callable $callback): self
    {
        $keys = $this->table->keys;
        foreach ($this->table->values as $slot => $value) {
            if (!$callback($value, $keys[$slot])) {
                unset($keys[$slot]);
            }
        }
        $result = clone $this;
        $result->table = $this->table->withKeys($keys);

        return $result;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areTablesEqual($this->table, $other->table);
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return [] === $this->table->keys;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->table = new Table();

        return $this;
    }

    /**
     * @return \Iterator<TKey, TValue>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        // with arguments, as a generator does not read the properties until the loop starts
        return self::iterate($this->table->keys, $this->table->values);
    }

    /**
     * As in arrays, it is FALSE if the value is NULL. See has() to check only the key.
     */
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return null !== $this->getOr($offset, null);
    }

    /**
     * @throws KeyNotFoundException
     *
     * @return TValue
     */
    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->get($offset);
    }

    /**
     * PHP does not distinguish $map[] = 1 and $map[null] = 1, so use set() for the key NULL.
     */
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (null === $offset) {
            throw new \InvalidArgumentException('A map needs a key: use $map[$key] = $value, or set() if the key is NULL');
        }

        $this->set($offset, $value);
    }

    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
        $this->remove($offset);
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return list<array{TKey, TValue}>
     */
    public function __serialize(): array
    {
        return $this->toPairs();
    }

    /**
     * @param list<array{TKey, TValue}> $data
     */
    public function __unserialize(array $data): void
    {
        $this->table = new Table();
        foreach ($data as [$key, $value]) {
            $this->table->set($key, $value);
        }
    }
}

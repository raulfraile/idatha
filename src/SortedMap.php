<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Pairs;
use Idatha\Internal\SortedTable;

/**
 * Values with a key, always in the order of the keys.
 *
 * Two keys are equal if the comparison returns 0. By default, it is <=>, except for strings, which are compared byte by
 * byte. All the keys should be of the same type.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, TValue>
 */
final class SortedMap implements Collection
{
    /**
     * @use Pairs<TKey, TValue>
     */
    use Pairs;

    /**
     * @var SortedTable<TKey, TValue>
     */
    private SortedTable $table;

    /**
     * PHP converts the keys of an array such as ['1' => 'a'] to integers. See fromPairs() to avoid it.
     *
     * @param iterable<TKey, TValue>           $values
     * @param (callable(TKey, TKey): int)|null $compare
     */
    public function __construct(iterable $values = [], ?callable $compare = null)
    {
        /** @var SortedTable<TKey, TValue> $table */
        $table = new SortedTable(null === $compare ? null : $compare(...), true);
        $this->table = $table;
        $this->setAll($values);
    }

    /**
     * Creates a map from a list of pairs, such as [[$key, $value], [$key2, $value2]].
     *
     * @template TPairKey
     * @template TPairValue
     *
     * @param iterable<array{TPairKey, TPairValue}>    $pairs
     * @param (callable(TPairKey, TPairKey): int)|null $compare
     *
     * @return self<TPairKey, TPairValue>
     */
    public static function fromPairs(iterable $pairs, ?callable $compare = null): self
    {
        /** @var self<TPairKey, TPairValue> $map */
        $map = new self([], $compare);
        $keys = $values = [];
        foreach ($pairs as [$key, $value]) {
            $keys[] = $key;
            $values[] = $value;
        }
        $map->table->setAll($keys, $values);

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
        $newKeys = $newValues = [];
        foreach ($values as $key => $value) {
            $newKeys[] = $key;
            $newValues[] = $value;
        }
        $this->table->setAll($newKeys, $newValues);

        return $this;
    }

    /**
     * Gets the value of a key, which must exist.
     *
     * @param TKey $key
     *
     * @throws KeyNotFoundException
     *
     * @return TValue
     */
    public function get(mixed $key): mixed
    {
        return ($this->table->find($key) ?? throw KeyNotFoundException::fromKey($key))[0];
    }

    /**
     * Gets the value of a key, or another value if the key does not exist.
     *
     * @template TDefault
     *
     * @param TKey     $key
     * @param TDefault $default
     *
     * @return TValue|TDefault
     */
    public function getOr(mixed $key, mixed $default): mixed
    {
        $value = $this->table->find($key);

        return null === $value ? $default : $value[0];
    }

    /**
     * @param TKey $key
     */
    public function has(mixed $key): bool
    {
        return $this->table->has($key);
    }

    /**
     * Removes a key, if it exists.
     *
     * @param TKey $key
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): static
    {
        $this->table->remove($key);

        return $this;
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return TKey
     */
    public function firstKey(): mixed
    {
        return ($this->table->first() ?? throw new EmptyCollectionException('The map is empty'))[0];
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return TKey
     */
    public function lastKey(): mixed
    {
        return ($this->table->last() ?? throw new EmptyCollectionException('The map is empty'))[0];
    }

    /**
     * Gets the last key that goes before another one, which may not be in the map, or NULL if there is not any.
     *
     * @param TKey $key
     *
     * @return TKey|null
     */
    public function keyBefore(mixed $key): mixed
    {
        return $this->table->before($key)[0] ?? null;
    }

    /**
     * Gets the first key that goes after another one, which may not be in the map, or NULL if there is not any.
     *
     * @param TKey $key
     *
     * @return TKey|null
     */
    public function keyAfter(mixed $key): mixed
    {
        return $this->table->after($key)[0] ?? null;
    }

    /**
     * Gets the elements of a range of keys, with both ends.
     *
     * @param TKey $from
     * @param TKey $to
     *
     * @return self<TKey, TValue>
     */
    public function between(mixed $from, mixed $to): self
    {
        return $this->createFrom($this->table->range([$from], [$to]));
    }

    /**
     * Gets a key and all the following ones.
     *
     * @param TKey $key
     *
     * @return self<TKey, TValue>
     */
    public function from(mixed $key): self
    {
        return $this->createFrom($this->table->range([$key], null));
    }

    /**
     * Gets a key and all the previous ones.
     *
     * @param TKey $key
     *
     * @return self<TKey, TValue>
     */
    public function upTo(mixed $key): self
    {
        return $this->createFrom($this->table->range(null, [$key]));
    }

    /**
     * @return SortedSet<TKey>
     */
    public function keys(): SortedSet
    {
        return SortedSet::fromTable($this->table->withoutValues());
    }

    /**
     * Gets the values, in the order of their keys.
     *
     * @return Vector<TValue>
     */
    public function values(): Vector
    {
        return new Vector($this->table->getValues());
    }

    /**
     * Gets a list of [key, value], for any type of key.
     *
     * @return list<array{TKey, TValue}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return array_map(null, $this->table->getKeys(), $this->table->getValues());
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
        $keys = $this->table->getKeys();
        $values = [];
        foreach ($this->table->getValues() as $i => $value) {
            $values[] = $callback($value, $keys[$i]);
        }

        /** @var self<TKey, TResult> $result */
        $result = new self();
        $result->table = $this->table->createFrom($keys, $values);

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
        $keys = $values = [];
        $allValues = $this->table->getValues();
        foreach ($this->table->getKeys() as $i => $key) {
            if ($callback($allValues[$i], $key)) {
                $keys[] = $key;
                $values[] = $allValues[$i];
            }
        }

        return $this->createFrom($this->table->createFrom($keys, $values));
    }

    /**
     * @return \Iterator<TKey, TValue>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return self::iterate($this->table->getKeys(), $this->table->getValues());
    }

    #[\Override]
    public function count(): int
    {
        return $this->table->count;
    }

    /**
     * Checks whether the other map has the same keys, with the comparison of this one, and the same values.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && $this->table->equals($other->table);
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return 0 === $this->table->count;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        /** @var SortedTable<TKey, TValue> $table */
        $table = new SortedTable($this->table->compare, true);
        $this->table = $table;

        return $this;
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * PHP cannot serialize functions, so it is only possible if the map does not have its own comparison.
     *
     * @return array{list<array{TKey, TValue}>, (\Closure(TKey, TKey): int)|null}
     */
    public function __serialize(): array
    {
        return [$this->toPairs(), $this->table->compare];
    }

    /**
     * @param array{list<array{TKey, TValue}>, (\Closure(TKey, TKey): int)|null} $data
     */
    public function __unserialize(array $data): void
    {
        /** @var SortedTable<TKey, TValue> $table */
        $table = new SortedTable($data[1], true);
        $this->table = $table;
        $this->table->setAll(array_column($data[0], 0), array_column($data[0], 1));
    }

    /**
     * @param SortedTable<TKey, TValue> $table
     *
     * @return self<TKey, TValue>
     */
    private function createFrom(SortedTable $table): self
    {
        $result = clone $this;
        $result->table = $table;

        return $result;
    }
}

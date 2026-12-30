<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Internal\Comparison;
use Idatha\Internal\Hasher;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Map with several values for each key, in the order in which they were added.
 *
 * Keys are compared as === does. See Hashable to compare objects by value.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, Vector<TValue>>
 */
final class MultiMap implements Collection
{
    /**
     * @use Pairs<TKey, list<TValue>>
     */
    use Pairs;

    /**
     * There are not any keys without values.
     *
     * @var Table<TKey, list<TValue>>
     */
    private Table $table;

    /**
     * @param iterable<TKey, iterable<TValue>>|iterable<never, TValue> $values Values of each key. The second type is only for
     *                                                                         an empty list, so that PHPStan accepts it in a
     *                                                                         property with a type
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        foreach ($values as $key => $list) {
            /** @var iterable<TValue> $list */
            $this->addAll($key, $list);
        }
    }

    /**
     * Groups some values by the key that a function returns for each one.
     *
     * @template TGroup
     * @template TElement
     *
     * @param iterable<TElement>         $values
     * @param callable(TElement): TGroup $key
     *
     * @return self<TGroup, TElement>
     */
    public static function groupBy(iterable $values, callable $key): self
    {
        /** @var self<TGroup, TElement> $map */
        $map = new self();
        foreach ($values as $value) {
            $map->add($key($value), $value);
        }

        return $map;
    }

    /**
     * Adds a value to a key, which may already have others.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @phpstan-impure
     */
    public function add(mixed $key, mixed $value): static
    {
        Table::append($this->table, $key, $value);

        return $this;
    }

    /**
     * Adds several values to a key.
     *
     * @param TKey             $key
     * @param iterable<TValue> $values
     *
     * @phpstan-impure
     */
    public function addAll(mixed $key, iterable $values): static
    {
        foreach ($values as $value) {
            Table::append($this->table, $key, $value);
        }

        return $this;
    }

    /**
     * Gets the values of a key. It is empty if the key does not exist.
     *
     * @return Vector<TValue>
     */
    public function get(mixed $key): Vector
    {
        $slot = $this->table->find($key);

        return new Vector(null === $slot ? [] : $this->table->values[$slot]);
    }

    public function has(mixed $key): bool
    {
        return null !== $this->table->find($key);
    }

    /**
     * Checks whether a key has a value.
     */
    public function contains(mixed $key, mixed $value): bool
    {
        return $this->get($key)->contains($value);
    }

    /**
     * Removes a key with all its values, if it exists.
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
     * Removes a value from a key, as many times as it has it.
     *
     * @phpstan-impure
     */
    public function removeValue(mixed $key, mixed $value): static
    {
        $slot = $this->table->find($key);
        if (null !== $slot) {
            $values = array_values(array_filter($this->table->values[$slot], static fn(mixed $current): bool => !Hasher::equals($current, $value)));
            if ([] === $values) {
                $this->table->removeSlot($slot);
            } else {
                $this->table->set($this->table->keys[$slot], $values);
            }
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
     * Gets the values of all the keys together.
     *
     * @return Vector<TValue>
     */
    public function values(): Vector
    {
        return new Vector(array_merge(...array_values($this->table->values)));
    }

    /**
     * Counts the keys. See countValues() for the values.
     */
    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    /**
     * @return int<0, max>
     */
    public function countValues(): int
    {
        return max(0, array_sum(array_map(count(...), $this->table->values)));
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areTablesEqual($this->table, $other->table, Comparison::areListsEqual(...));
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
     * Gets a list of [key, values], for any type of key.
     *
     * @return list<array{TKey, list<TValue>}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return $this->table->toPairs();
    }

    /**
     * Goes over the keys, with the values of each one.
     *
     * @return \Iterator<TKey, Vector<TValue>>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return self::iterateVectors($this->toPairs());
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return list<array{TKey, list<TValue>}>
     */
    public function __serialize(): array
    {
        return $this->toPairs();
    }

    /**
     * @param list<array{TKey, list<TValue>}> $data
     */
    public function __unserialize(array $data): void
    {
        $this->table = new Table();
        foreach ($data as [$key, $values]) {
            $this->table->set($key, $values);
        }
    }

    /**
     * @param list<array{TKey, list<TValue>}> $pairs
     *
     * @return \Generator<TKey, Vector<TValue>>
     */
    private static function iterateVectors(array $pairs): \Generator
    {
        foreach ($pairs as [$key, $values]) {
            yield $key => new Vector($values);
        }
    }
}

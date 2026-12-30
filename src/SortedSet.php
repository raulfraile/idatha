<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Internal\SortedTable;

/**
 * Values without duplicates, always in order.
 *
 * Two values are equal if the comparison returns 0. By default, it is <=>, except for strings, which are compared byte by
 * byte. All the values should be of the same type.
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class SortedSet implements Collection
{
    /**
     * @var SortedTable<T, never>
     */
    private SortedTable $table;

    /**
     * @param iterable<T>                $values
     * @param (callable(T, T): int)|null $compare
     */
    public function __construct(iterable $values = [], ?callable $compare = null)
    {
        /** @var SortedTable<T, never> $table */
        $table = new SortedTable(null === $compare ? null : $compare(...), false);
        $this->table = $table;
        $this->addAll($values);
    }

    /**
     * @internal
     *
     * @template TNew
     *
     * @param SortedTable<TNew, never> $table
     *
     * @return self<TNew>
     */
    public static function fromTable(SortedTable $table): self
    {
        /** @var self<TNew> $set */
        $set = new self();
        $set->table = $table;

        return $set;
    }

    /**
     * Adds a value, if it does not exist.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function add(mixed $value): static
    {
        $this->table->set($value);

        return $this;
    }

    /**
     * @param iterable<T> $values
     *
     * @phpstan-impure
     */
    public function addAll(iterable $values): static
    {
        $this->table->setAll(is_array($values) ? array_values($values) : iterator_to_array($values, false));

        return $this;
    }

    /**
     * Removes a value, if it exists.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function remove(mixed $value): static
    {
        $this->table->remove($value);

        return $this;
    }

    /**
     * @param T $value
     */
    public function contains(mixed $value): bool
    {
        return $this->table->has($value);
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function first(): mixed
    {
        return ($this->table->first() ?? throw new EmptyCollectionException('The set is empty'))[0];
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function last(): mixed
    {
        return ($this->table->last() ?? throw new EmptyCollectionException('The set is empty'))[0];
    }

    /**
     * Gets the last value that goes before another one, which may not be in the set, or NULL if there is not any.
     *
     * @param T $value
     *
     * @return T|null
     */
    public function before(mixed $value): mixed
    {
        return $this->table->before($value)[0] ?? null;
    }

    /**
     * Gets the first value that goes after another one, which may not be in the set, or NULL if there is not any.
     *
     * @param T $value
     *
     * @return T|null
     */
    public function after(mixed $value): mixed
    {
        return $this->table->after($value)[0] ?? null;
    }

    /**
     * Gets the values of a range, with both ends.
     *
     * @param T $from
     * @param T $to
     *
     * @return self<T>
     */
    public function between(mixed $from, mixed $to): self
    {
        return $this->createFrom($this->table->range([$from], [$to]));
    }

    /**
     * Gets a value and all the following ones.
     *
     * @param T $value
     *
     * @return self<T>
     */
    public function from(mixed $value): self
    {
        return $this->createFrom($this->table->range([$value], null));
    }

    /**
     * Gets a value and all the previous ones.
     *
     * @param T $value
     *
     * @return self<T>
     */
    public function upTo(mixed $value): self
    {
        return $this->createFrom($this->table->range(null, [$value]));
    }

    /**
     * Gets the value of a position, from 0.
     *
     * @throws IndexNotFoundException
     *
     * @return T
     */
    public function at(int $index): mixed
    {
        if ($index < 0 || $index >= $this->table->count) {
            throw new IndexNotFoundException(sprintf('The position %d does not exist: there are %d elements', $index, $this->table->count));
        }

        return $this->slice($index, 1)->first();
    }

    /**
     * Gets the position of a value, from 0, or NULL if it does not exist.
     *
     * @param T $value
     *
     * @return int<0, max>|null
     */
    public function indexOf(mixed $value): ?int
    {
        return $this->table->indexOf($value);
    }

    /**
     * Gets some values, from a position. For example, a page of results.
     *
     * @param int<0, max>      $offset
     * @param int<0, max>|null $length
     *
     * @throws \InvalidArgumentException If any of them is negative
     *
     * @return self<T>
     */
    public function slice(int $offset, ?int $length = null): self
    {
        // @phpstan-ignore smaller.alwaysFalse, smaller.alwaysFalse, booleanOr.alwaysFalse (not everybody uses static analysis)
        if ($offset < 0 || ($length ?? 0) < 0) {
            throw new \InvalidArgumentException('The position and the length cannot be negative');
        }

        return $this->createFrom($this->table->slice($offset, $length));
    }

    /**
     * Gets the values that are in this set or in the other one, in the order of this one.
     *
     * @param self<T> $other
     *
     * @return self<T>
     */
    public function union(self $other): self
    {
        return (clone $this)->addAll($other);
    }

    /**
     * Gets the values that are in both sets.
     *
     * @param self<T> $other
     *
     * @return self<T>
     */
    public function intersection(self $other): self
    {
        return $this->filter($other->contains(...));
    }

    /**
     * Gets the values that are in this set, but not in the other one.
     *
     * @param self<T> $other
     *
     * @return self<T>
     */
    public function difference(self $other): self
    {
        return $this->filter(static fn(mixed $value): bool => !$other->contains($value));
    }

    /**
     * Gets the values for which the function returns TRUE.
     *
     * @param callable(T): bool $callback
     *
     * @return self<T>
     */
    public function filter(callable $callback): self
    {
        return $this->createFrom($this->table->createFrom(array_values(array_filter($this->toArray(), $callback))));
    }

    #[\Override]
    public function count(): int
    {
        return $this->table->count;
    }

    /**
     * Checks whether the other set has the same values, with the comparison of this one.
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
        /** @var SortedTable<T, never> $table */
        $table = new SortedTable($this->table->compare, false);
        $this->table = $table;

        return $this;
    }

    /**
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->table->getKeys();
    }

    /**
     * @return \Iterator<int, T>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->toArray());
    }

    /**
     * @return list<T>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * PHP cannot serialize functions, so it is only possible if the set does not have its own comparison.
     *
     * @return array{list<T>, (\Closure(T, T): int)|null}
     */
    public function __serialize(): array
    {
        return [$this->toArray(), $this->table->compare];
    }

    /**
     * @param array{list<T>, (\Closure(T, T): int)|null} $data
     */
    public function __unserialize(array $data): void
    {
        // without the constructor, which accepts any callable: here, the name of a function must not be valid
        /** @var SortedTable<T, never> $table */
        $table = new SortedTable($data[1], false);
        $this->table = $table;
        $this->table->setAll($data[0]);
    }

    /**
     * @return list<T>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    /**
     * @param SortedTable<T, never> $table
     *
     * @return self<T>
     */
    private function createFrom(SortedTable $table): self
    {
        $result = clone $this;
        $result->table = $table;

        return $result;
    }
}

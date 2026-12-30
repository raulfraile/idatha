<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Internal\Comparison;
use Idatha\Internal\Table;

/**
 * Values without duplicates, in the order in which they were added.
 *
 * Values are compared as === does: 1 and '1' are different. See Hashable to compare objects by value.
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class Set implements Collection
{
    /**
     * @var Table<T, never>
     */
    private Table $table;

    /**
     * @param iterable<T> $values
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        $this->addAll($values);
    }

    /**
     * @internal
     *
     * @template TNew
     *
     * @param Table<TNew, never> $table
     *
     * @return self<TNew>
     */
    public static function fromTable(Table $table): self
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
        $this->table->add($value);

        return $this;
    }

    /**
     * @param iterable<T> $values
     *
     * @phpstan-impure
     */
    public function addAll(iterable $values): static
    {
        $this->table->addAll($values);

        return $this;
    }

    /**
     * Removes a value, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $value): static
    {
        $slot = $this->table->find($value);
        if (null !== $slot) {
            $this->table->removeSlot($slot);
        }

        return $this;
    }

    public function contains(mixed $value): bool
    {
        // faster way for the most common keys
        if (is_int($value) || (is_string($value) && $value > ':')) {
            return isset($this->table->keys[$value]);
        }

        return null !== $this->table->find($value);
    }

    /**
     * Gets the values that are in this set or in the other one.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     *
     * @return self<T|TOther>
     */
    public function union(self $other): self
    {
        /** @var self<T|TOther> $result */
        $result = new self();
        /** @var Table<T|TOther, never> $table */
        $table = clone $this->table;
        $result->table = $table;

        return $result->addAll($other->table->keys);
    }

    /**
     * Gets the values that are in both sets.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     *
     * @return self<T>
     */
    public function intersection(self $other): self
    {
        return $this->withKeys($this->table->compareKeys($other->table, true));
    }

    /**
     * Gets the values that are in this set, but not in the other one.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     *
     * @return self<T>
     */
    public function difference(self $other): self
    {
        return $this->withKeys($this->table->compareKeys($other->table, false));
    }

    /**
     * Gets the values that are in only one of the sets.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     *
     * @return self<T|TOther>
     */
    public function symmetricDifference(self $other): self
    {
        return $this->difference($other)->union($other->difference($this));
    }

    /**
     * Checks whether all the values of this set are in the other one.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     */
    public function isSubsetOf(self $other): bool
    {
        return count($this) <= count($other) && array_all($this->table->keys, $other->contains(...));
    }

    /**
     * @template TResult
     *
     * @param callable(T): TResult $callback
     *
     * @return self<TResult>
     */
    public function map(callable $callback): self
    {
        /** @var self<TResult> $result */
        $result = new self();
        foreach ($this->table->keys as $value) {
            $result->add($callback($value));
        }

        return $result;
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
        return $this->withKeys(array_filter($this->table->keys, $callback));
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
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        return array_values($this->table->keys);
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
     * @return list<T>
     */
    public function __serialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param list<T> $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct($data);
    }

    /**
     * @return list<T>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    /**
     * @param array<array-key, T> $keys Values of this set, with their slots
     *
     * @return self<T>
     */
    private function withKeys(array $keys): self
    {
        $result = clone $this;
        $result->table = $this->table->withKeys($keys);

        return $result;
    }
}

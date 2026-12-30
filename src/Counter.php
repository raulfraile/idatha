<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Internal\Comparison;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Counts how many times each value appears. Also known as multiset or bag.
 *
 * Values are compared as === does. See Hashable to compare objects by value.
 *
 * @template T
 *
 * @implements Collection<T, int<1, max>>
 */
final class Counter implements Collection
{
    /**
     * @use Pairs<T, int<1, max>>
     */
    use Pairs;

    /**
     * @var Table<T, int<1, max>>
     */
    private Table $table;

    /**
     * @param iterable<T> $values Values to count
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        foreach ($values as $value) {
            Table::increment($this->table, $value, 1);
        }
    }

    /**
     * Creates a counter from numbers that are already known, such as ['a' => 5, 'b' => 2].
     *
     * @template TCounted
     *
     * @param iterable<TCounted, int> $counts
     *
     * @throws \InvalidArgumentException
     *
     * @return self<TCounted>
     */
    public static function fromCounts(iterable $counts): self
    {
        /** @var self<TCounted> $counter */
        $counter = new self();
        foreach ($counts as $value => $count) {
            $counter->set($value, $count);
        }

        return $counter;
    }

    /**
     * Counts a value, once or several times.
     *
     * @param T $value
     *
     * @throws \InvalidArgumentException If the number of times is negative
     * @throws \OverflowException        If the result is bigger than PHP_INT_MAX
     *
     * @phpstan-impure
     */
    public function add(mixed $value, int $times = 1): static
    {
        self::checkNumber($times);
        if ($times > 0) {
            Table::increment($this->table, $value, $times);
        }

        return $this;
    }

    /**
     * Discounts a value, once or several times. It never goes below 0.
     *
     * @param T $value
     *
     * @throws \InvalidArgumentException If the number of times is negative
     *
     * @phpstan-impure
     */
    public function remove(mixed $value, int $times = 1): static
    {
        self::checkNumber($times);

        return $this->set($value, max(0, $this->get($value) - $times));
    }

    /**
     * Changes the number of times of a value. With 0, the value is removed.
     *
     * @param T $value
     *
     * @throws \InvalidArgumentException If the number of times is negative
     *
     * @phpstan-impure
     */
    public function set(mixed $value, int $times): static
    {
        self::checkNumber($times);
        if ($times > 0) {
            $this->table->set($value, $times);
        } else {
            $slot = $this->table->find($value);
            if (null !== $slot) {
                $this->table->removeSlot($slot);
            }
        }

        return $this;
    }

    /**
     * Gets the number of times of a value, which is 0 if it does not exist.
     *
     * @return int<0, max>
     */
    public function get(mixed $value): int
    {
        $slot = $this->table->find($value);

        return null === $slot ? 0 : $this->table->values[$slot];
    }

    public function contains(mixed $value): bool
    {
        return null !== $this->table->find($value);
    }

    /**
     * Gets the values that appear more times, with their number. If two values have the same one, the first that was added.
     *
     * @param int<0, max>|null $limit Maximum number of values
     *
     * @return Map<T, int<1, max>>
     */
    public function mostCommon(?int $limit = null): Map
    {
        $pairs = $this->toPairs();
        usort($pairs, static fn(array $a, array $b): int => $b[1] <=> $a[1]);

        return Map::fromPairs(array_slice($pairs, 0, $limit));
    }

    /**
     * Gets the sum of this counter and another one.
     *
     * @template TOther
     *
     * @param self<TOther> $other
     *
     * @return self<T|TOther>
     */
    public function merge(self $other): self
    {
        /** @var self<T|TOther> $result */
        $result = new self();
        foreach ([...$this->toPairs(), ...$other->toPairs()] as [$value, $times]) {
            $result->add($value, $times);
        }

        return $result;
    }

    /**
     * @return Set<T>
     */
    public function values(): Set
    {
        return Set::fromTable($this->table->withValues([]));
    }

    /**
     * Gets the sum of all the numbers.
     *
     * @throws \OverflowException If the sum is bigger than PHP_INT_MAX
     *
     * @return int<0, max>
     */
    public function total(): int
    {
        $total = 0;
        foreach ($this->table->values as $times) {
            if ($times > PHP_INT_MAX - $total) {
                throw new \OverflowException('The total is too big');
            }
            $total += $times;
        }

        return $total;
    }

    /**
     * Counts the different values. See total() for the sum.
     */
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
     * Gets a list of [value, times], for any type of value.
     *
     * @return list<array{T, int<1, max>}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return $this->table->toPairs();
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return list<array{T, int<1, max>}>
     */
    public function __serialize(): array
    {
        return $this->toPairs();
    }

    /**
     * @param list<array{T, int<1, max>}> $data
     */
    public function __unserialize(array $data): void
    {
        $this->table = new Table();
        foreach ($data as [$value, $times]) {
            $this->table->set($value, $times);
        }
    }

    private static function checkNumber(int $times): void
    {
        if ($times < 0) {
            throw new \InvalidArgumentException('The number of times cannot be negative');
        }
    }
}

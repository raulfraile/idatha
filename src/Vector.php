<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Internal\Comparison;

/**
 * List of values, with positions from 0.
 *
 * @template T
 *
 * @implements Collection<int, T>
 * @implements \ArrayAccess<int, T>
 */
final class Vector implements Collection, \ArrayAccess
{
    /**
     * @var list<T>
     */
    private array $values = [];

    /**
     * @param iterable<T> $values
     */
    public function __construct(iterable $values = [])
    {
        $this->addAll($values);
    }

    /**
     * Adds a value at the end.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function add(mixed $value): static
    {
        $this->values[] = $value;

        return $this;
    }

    /**
     * @param iterable<T> $values
     *
     * @phpstan-impure
     */
    public function addAll(iterable $values): static
    {
        foreach ($values as $value) {
            $this->values[] = $value;
        }

        return $this;
    }

    /**
     * Inserts a value in a position, moving the following ones.
     *
     * @param T $value
     *
     * @throws IndexNotFoundException
     *
     * @phpstan-impure
     */
    public function insert(int $index, mixed $value): static
    {
        if ($index !== count($this->values)) {
            $this->checkIndex($index);
        }
        array_splice($this->values, $index, 0, [$value]);

        return $this;
    }

    /**
     * Replaces the value of a position.
     *
     * @param T $value
     *
     * @throws IndexNotFoundException
     *
     * @phpstan-impure
     */
    public function set(int $index, mixed $value): static
    {
        $this->checkIndex($index);
        // @phpstan-ignore assign.propertyType (the position exists, so it is still a list)
        $this->values[$index] = $value;

        return $this;
    }

    /**
     * @throws IndexNotFoundException
     *
     * @return T
     */
    public function get(int $index): mixed
    {
        if (isset($this->values[$index])) {
            return $this->values[$index];
        }
        // it does not exist, or it is NULL
        $this->checkIndex($index);

        return $this->values[$index];
    }

    /**
     * Removes the first value that is equal, if there is any.
     *
     * @phpstan-impure
     */
    public function remove(mixed $value): static
    {
        $index = $this->indexOf($value);
        if (null !== $index) {
            array_splice($this->values, $index, 1);
        }

        return $this;
    }

    /**
     * Removes the value of a position, and returns it.
     *
     * @throws IndexNotFoundException
     *
     * @return T
     *
     * @phpstan-impure
     */
    public function removeAt(int $index): mixed
    {
        $this->checkIndex($index);

        return array_splice($this->values, $index, 1)[0];
    }

    public function contains(mixed $value): bool
    {
        return null !== $this->indexOf($value);
    }

    /**
     * Gets the first position of a value, or NULL if it does not exist.
     */
    public function indexOf(mixed $value): ?int
    {
        // the same as Hasher::equals(), as calling a method for each value would be slower
        $isNan = is_float($value) && is_nan($value);
        foreach ($this->values as $index => $current) {
            if ($current === $value || ($current instanceof Hashable && $current->equals($value)) || ($isNan && is_float($current) && is_nan($current))) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function first(): mixed
    {
        return $this->values[0] ?? $this->getFromEdge(0);
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function last(): mixed
    {
        return $this->getFromEdge(count($this->values) - 1);
    }

    /**
     * @template TResult
     *
     * @param callable(T, int): TResult $callback
     *
     * @return self<TResult>
     */
    public function map(callable $callback): self
    {
        /** @var self<TResult> $result */
        $result = new self();
        foreach ($this->values as $index => $value) {
            $result->values[] = $callback($value, $index);
        }

        return $result;
    }

    /**
     * Gets the values for which the function returns TRUE, with new positions.
     *
     * @param callable(T, int): bool $callback
     *
     * @return self<T>
     */
    public function filter(callable $callback): self
    {
        /** @var self<T> $result */
        $result = new self();
        foreach ($this->values as $index => $value) {
            if ($callback($value, $index)) {
                $result->values[] = $value;
            }
        }

        return $result;
    }

    /**
     * @template TResult
     *
     * @param callable(TResult, T): TResult $callback
     * @param TResult                       $initial
     *
     * @return TResult
     */
    public function reduce(callable $callback, mixed $initial): mixed
    {
        foreach ($this->values as $value) {
            $initial = $callback($initial, $value);
        }

        return $initial;
    }

    /**
     * Gets the values in order. Values that are equal keep their order.
     *
     * @param (callable(T, T): int)|null $compare
     *
     * @return self<T>
     */
    public function sorted(?callable $compare = null): self
    {
        $result = clone $this;
        usort($result->values, $compare ?? static fn(mixed $a, mixed $b): int => $a <=> $b);

        return $result;
    }

    /**
     * @return self<T>
     */
    public function reversed(): self
    {
        $result = clone $this;
        $result->values = array_reverse($this->values);

        return $result;
    }

    /**
     * Gets some values, as array_slice().
     *
     * @return self<T>
     */
    public function slice(int $offset, ?int $length = null): self
    {
        $result = clone $this;
        $result->values = array_slice($this->values, $offset, $length);

        return $result;
    }

    /**
     * Gets the values of this vector followed by others.
     *
     * @param iterable<T> $values
     *
     * @return self<T>
     */
    public function concat(iterable $values): self
    {
        return (clone $this)->addAll($values);
    }

    #[\Override]
    public function count(): int
    {
        return count($this->values);
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areListsEqual($this->values, $other->values);
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return [] === $this->values;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->values = [];

        return $this;
    }

    /**
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->values;
    }

    /**
     * @return \Iterator<int, T>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->values);
    }

    /**
     * @return list<T>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->values;
    }

    /**
     * As in arrays, it is FALSE if the value is NULL.
     */
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    /**
     * @throws IndexNotFoundException
     *
     * @return T
     */
    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->get($offset);
    }

    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        null === $offset ? $this->add($value) : $this->set($offset, $value);
    }

    /**
     * Removes the value of a position, and moves the following ones.
     */
    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
        if (array_key_exists($offset, $this->values)) {
            $this->removeAt($offset);
        }
    }

    /**
     * @return list<T>
     */
    public function __serialize(): array
    {
        return $this->values;
    }

    /**
     * @param list<T> $data
     */
    public function __unserialize(array $data): void
    {
        $this->values = $data;
    }

    /**
     * @return list<T>
     */
    public function __debugInfo(): array
    {
        return $this->values;
    }

    private function checkIndex(int $index): void
    {
        if ($index < 0 || $index >= count($this->values)) {
            throw new IndexNotFoundException(sprintf('The position %d does not exist: there are %d elements', $index, count($this->values)));
        }
    }

    /**
     * @return T
     */
    private function getFromEdge(int $index): mixed
    {
        if ([] === $this->values) {
            throw new EmptyCollectionException('The vector is empty');
        }

        return $this->values[$index];
    }
}

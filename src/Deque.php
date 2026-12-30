<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Internal\Comparison;

/**
 * Queue in which values can be added and removed at both ends.
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class Deque implements Collection
{
    /**
     * Values, by position. The positions can be negative, and the array is not in order.
     *
     * @var array<int, T>
     */
    private array $values = [];

    private int $first = 0;

    private int $next = 0;

    /**
     * @param iterable<T> $values
     */
    public function __construct(iterable $values = [])
    {
        foreach ($values as $value) {
            $this->pushBack($value);
        }
    }

    /**
     * @param T $value
     *
     * @phpstan-impure
     */
    public function pushFront(mixed $value): static
    {
        $this->values[--$this->first] = $value;

        return $this;
    }

    /**
     * @param T $value
     *
     * @phpstan-impure
     */
    public function pushBack(mixed $value): static
    {
        $this->values[$this->next++] = $value;

        return $this;
    }

    /**
     * Removes the first value, and returns it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     *
     * @phpstan-impure
     */
    public function popFront(): mixed
    {
        if ($this->first === $this->next) {
            throw new EmptyCollectionException('The deque is empty');
        }
        $value = $this->values[$this->first];
        unset($this->values[$this->first++]);

        return $value;
    }

    /**
     * Removes the last value, and returns it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     *
     * @phpstan-impure
     */
    public function popBack(): mixed
    {
        if ($this->first === $this->next) {
            throw new EmptyCollectionException('The deque is empty');
        }
        $value = $this->values[$this->next - 1];
        unset($this->values[--$this->next]);

        return $value;
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function peekFront(): mixed
    {
        $this->checkNotEmpty();

        return $this->values[$this->first];
    }

    /**
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function peekBack(): mixed
    {
        $this->checkNotEmpty();

        return $this->values[$this->next - 1];
    }

    /**
     * Gets the value of a position, from 0.
     *
     * @throws IndexNotFoundException
     *
     * @return T
     */
    public function get(int $index): mixed
    {
        if ($index < 0 || $index >= count($this)) {
            throw new IndexNotFoundException(sprintf('The position %d does not exist: there are %d elements', $index, count($this)));
        }

        return $this->values[$this->first + $index];
    }

    #[\Override]
    public function count(): int
    {
        return max(0, $this->next - $this->first);
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areListsEqual($this->toArray(), $other->toArray());
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return $this->first === $this->next;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->values = [];
        $this->first = $this->next = 0;

        return $this;
    }

    /**
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        $values = [];
        for ($i = $this->first; $i < $this->next; $i++) {
            $values[] = $this->values[$i];
        }

        return $values;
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
        $this->values = $data;
        $this->next = count($data);
    }

    /**
     * @return list<T>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    private function checkNotEmpty(): void
    {
        if ($this->first === $this->next) {
            throw new EmptyCollectionException('The deque is empty');
        }
    }
}

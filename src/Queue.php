<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Internal\Comparison;

/**
 * The first value added is the first one to go out (FIFO).
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class Queue implements Collection
{
    /**
     * Values, by position. The positions always grow, as moving all the values with array_shift() is slow.
     *
     * @var array<int, T>
     */
    private array $values = [];

    private int $first = 0;

    private int $next = 0;

    /**
     * @param iterable<T> $values The first one will be the first to go out
     */
    public function __construct(iterable $values = [])
    {
        foreach ($values as $value) {
            $this->push($value);
        }
    }

    /**
     * Adds a value at the end.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function push(mixed $value): static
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
    public function pop(): mixed
    {
        if ($this->first === $this->next) {
            throw new EmptyCollectionException('The queue is empty');
        }
        $value = $this->values[$this->first];
        unset($this->values[$this->first++]);

        return $value;
    }

    /**
     * Gets the first value, without removing it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function peek(): mixed
    {
        if ($this->first === $this->next) {
            throw new EmptyCollectionException('The queue is empty');
        }

        return $this->values[$this->first];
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
     * Gets the values in the order in which they would go out.
     *
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        return array_values($this->values);
    }

    /**
     * Goes over the values in the order in which they would go out, without removing them.
     *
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
}

<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Internal\Comparison;

/**
 * The last value added is the first one to go out (LIFO).
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class Stack implements Collection
{
    /**
     * @var list<T>
     */
    private array $values = [];

    /**
     * @param iterable<T> $values The last one will be at the top
     */
    public function __construct(iterable $values = [])
    {
        foreach ($values as $value) {
            $this->values[] = $value;
        }
    }

    /**
     * Adds a value at the top.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function push(mixed $value): static
    {
        $this->values[] = $value;

        return $this;
    }

    /**
     * Removes the value at the top, and returns it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     *
     * @phpstan-impure
     */
    public function pop(): mixed
    {
        if ([] === $this->values) {
            throw new EmptyCollectionException('The stack is empty');
        }

        return array_pop($this->values);
    }

    /**
     * Gets the value at the top, without removing it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function peek(): mixed
    {
        if ([] === $this->values) {
            throw new EmptyCollectionException('The stack is empty');
        }

        return $this->values[count($this->values) - 1];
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
     * Gets the values from the top, in the order in which they would go out.
     *
     * @return list<T>
     */
    #[\Override]
    public function toArray(): array
    {
        return array_reverse($this->values);
    }

    /**
     * Goes over the values from the top, without removing them.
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
        return $this->toArray();
    }
}

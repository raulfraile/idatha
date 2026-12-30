<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Heap;

/**
 * The value with the highest priority is the first one to go out. With the same priority, the first one that was added.
 *
 * @template T
 * @template-contravariant TPriority So that PHPStan accepts an empty queue, whose priorities are not known yet, in a
 *                                   property with a type
 *
 * @implements Collection<int, T>
 */
final class PriorityQueue implements Collection
{
    /**
     * Each priority has also a number that decreases, to keep the order of arrival.
     *
     * @var \SplPriorityQueue<array{TPriority, int}, T>
     */
    private \SplPriorityQueue $heap;

    private int $serial = 0;

    /**
     * @var (\Closure(T): TPriority)|null
     */
    private ?\Closure $priority;

    /**
     * @var (\Closure(TPriority, TPriority): int)|null
     */
    private ?\Closure $compare;

    /**
     * @param iterable<T>                                $values
     * @param (callable(T): TPriority)|null              $priority Gets the priority of a value, if push() does not have
     *                                                             it. By default, the priority is the value itself
     * @param (callable(TPriority, TPriority): int)|null $compare  Compares two priorities. By default, as <=> does. If it
     *                                                             throws an exception, the queue cannot be used again
     *                                                             until clear() is called
     */
    public function __construct(iterable $values = [], ?callable $priority = null, ?callable $compare = null)
    {
        $this->priority = null === $priority ? null : $priority(...);
        $this->compare = null === $compare ? null : $compare(...);
        $this->heap = $this->createHeap();
        foreach ($values as $value) {
            $this->push($value);
        }
    }

    /**
     * Adds a value. Without a priority, see the constructor.
     *
     * @param T         $value
     * @param TPriority $priority
     *
     * @phpstan-impure
     */
    public function push(mixed $value, mixed $priority = null): static
    {
        if (func_num_args() < 2) {
            $priority = null === $this->priority ? $value : ($this->priority)($value);
        }
        /** @var TPriority $priority */
        $this->heap->insert($value, [$priority, $this->serial--]);

        return $this;
    }

    /**
     * Removes the value with the highest priority, and returns it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     *
     * @phpstan-impure
     */
    public function pop(): mixed
    {
        $this->checkNotEmpty();

        /** @var T $value */
        $value = $this->heap->extract();

        return $value;
    }

    /**
     * Gets the value with the highest priority, without removing it.
     *
     * @throws EmptyCollectionException
     *
     * @return T
     */
    public function peek(): mixed
    {
        $this->checkNotEmpty();

        /** @var T $value */
        $value = $this->heap->top();

        return $value;
    }

    /**
     * Gets the highest priority.
     *
     * @throws EmptyCollectionException
     *
     * @return TPriority
     */
    public function peekPriority(): mixed // @phpstan-ignore generics.variance
    {
        $this->checkNotEmpty();

        $this->heap->setExtractFlags(\SplPriorityQueue::EXTR_PRIORITY);
        try {
            /** @var array{TPriority, int} $priority */
            $priority = $this->heap->top();
        } finally {
            $this->heap->setExtractFlags(\SplPriorityQueue::EXTR_DATA);
        }

        return $priority[0];
    }

    #[\Override]
    public function count(): int
    {
        return max(0, $this->heap->count());
    }

    /**
     * Checks whether the other queue has the same values, in the same order. The priorities are not compared.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areListsEqual($this->toArray(), $other->toArray());
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return $this->heap->isEmpty();
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->heap = $this->createHeap();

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
        return array_column($this->getEntries(), 0);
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

    public function __clone()
    {
        $this->heap = clone $this->heap;
    }

    /**
     * PHP cannot serialize functions, so it is only possible if the queue does not have its own ones.
     *
     * @return array{list<array{T, TPriority}>, (\Closure(T): TPriority)|null, (\Closure(TPriority, TPriority): int)|null}
     */
    public function __serialize(): array // @phpstan-ignore generics.variance, generics.variance
    {
        return [$this->getEntries(), $this->priority, $this->compare];
    }

    /**
     * @param array{list<array{T, TPriority}>, (\Closure(T): TPriority)|null, (\Closure(TPriority, TPriority): int)|null} $data
     */
    public function __unserialize(array $data): void // @phpstan-ignore generics.variance, generics.variance
    {
        [$entries, $this->priority, $this->compare] = $data;
        $this->heap = $this->createHeap();
        foreach ($entries as [$value, $priority]) {
            $this->push($value, $priority);
        }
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
        if ($this->heap->isEmpty()) {
            throw new EmptyCollectionException('The queue is empty');
        }
    }

    /**
     * @return \SplPriorityQueue<array{TPriority, int}, T>
     */
    private function createHeap(): \SplPriorityQueue
    {
        if (null === $this->compare) {
            /** @var \SplPriorityQueue<array{TPriority, int}, T> $heap */
            $heap = new \SplPriorityQueue();

            return $heap;
        }

        /** @var \SplPriorityQueue<array{TPriority, int}, T> $heap */
        $heap = new Heap($this->compare);

        return $heap;
    }

    /**
     * Gets the values and their priorities, in the order in which they would go out.
     *
     * @return list<array{T, TPriority}>
     */
    private function getEntries(): array
    {
        $heap = clone $this->heap;
        $heap->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $entries = [];
        while (!$heap->isEmpty()) {
            /** @var array{data: T, priority: array{TPriority, int}} $entry */
            $entry = $heap->extract();
            $entries[] = [$entry['data'], $entry['priority'][0]];
        }

        return $entries;
    }
}

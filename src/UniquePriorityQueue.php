<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Hasher;
use Idatha\Internal\Heap;
use Idatha\Internal\Table;

/**
 * Priority queue without duplicates, in which the priority of a value can be changed.
 *
 * Values are compared as === does. See Hashable to compare objects by value. It uses more memory than PriorityQueue.
 *
 * @template T
 * @template-contravariant TPriority So that PHPStan accepts an empty queue, whose priorities are not known yet, in a
 *                                   property with a type
 *
 * @implements Collection<int, T>
 */
final class UniquePriorityQueue implements Collection
{
    /**
     * Current priority of each value, with a number that decreases, to keep the order of arrival.
     *
     * @var Table<T, array{TPriority, int}>
     */
    private Table $table;

    /**
     * Slots of the values. PHP cannot change a priority, so the old ones stay here until they go out. The first one is
     * always current.
     *
     * @var \SplPriorityQueue<array{TPriority, int}, array-key>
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
        $this->clear();
        foreach ($values as $value) {
            $this->push($value);
        }
    }

    /**
     * Adds a value, or changes its priority if it already exists. Without a priority, see the constructor.
     *
     * With a new priority, the value goes after the others that have the same one.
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
        $slot = $this->table->find($value);
        if (null === $slot || !Hasher::equals($this->table->values[$slot][0], $priority)) {
            $entry = [$priority, $this->serial--];
            $this->heap->insert($this->table->set($value, $entry), $entry);
            $this->removeOldEntries();
        }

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
        $slot = $this->getFirstSlot();
        $value = $this->table->keys[$slot];
        $this->heap->extract();
        $this->table->removeSlot($slot);
        $this->removeOldEntries();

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
        return $this->table->keys[$this->getFirstSlot()];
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
        return $this->table->values[$this->getFirstSlot()][0];
    }

    /**
     * Gets the priority of a value, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TPriority
     */
    public function priorityOf(mixed $value): mixed // @phpstan-ignore generics.variance
    {
        return $this->table->values[$this->table->find($value) ?? throw KeyNotFoundException::fromKey($value)][0];
    }

    public function contains(mixed $value): bool
    {
        return null !== $this->table->find($value);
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
            $this->removeOldEntries();
        }

        return $this;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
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
        return [] === $this->table->keys;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->table = new Table();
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
        $this->table = clone $this->table;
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
        $this->clear();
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

    private function getFirstSlot(): int|string
    {
        if ($this->heap->isEmpty()) {
            throw new EmptyCollectionException('The queue is empty');
        }

        /** @var array{data: array-key, priority: array{TPriority, int}} $entry */
        $entry = $this->heap->top();

        return $entry['data'];
    }

    /**
     * Removes the old entries that are the first ones, or all of them if there are too many.
     */
    private function removeOldEntries(): void
    {
        if ($this->heap->count() > 2 * count($this->table->keys) + 16) {
            $this->heap = $this->createHeap();
            foreach ($this->table->values as $slot => $entry) {
                $this->heap->insert($slot, $entry);
            }

            return;
        }

        while (!$this->heap->isEmpty()) {
            /** @var array{data: array-key, priority: array{TPriority, int}} $entry */
            $entry = $this->heap->top();
            if (($this->table->values[$entry['data']][1] ?? null) === $entry['priority'][1]) {
                return;
            }
            $this->heap->extract();
        }
    }

    /**
     * @return \SplPriorityQueue<array{TPriority, int}, array-key>
     */
    private function createHeap(): \SplPriorityQueue
    {
        /** @var \SplPriorityQueue<array{TPriority, int}, array-key> $heap */
        $heap = null === $this->compare ? new \SplPriorityQueue() : new Heap($this->compare);
        $heap->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);

        return $heap;
    }

    /**
     * Gets the values and their priorities, in the order in which they would go out.
     *
     * @return list<array{T, TPriority}>
     */
    private function getEntries(): array
    {
        $queue = clone $this;
        $entries = [];
        while (!$queue->isEmpty()) {
            $priority = $queue->peekPriority();
            $entries[] = [$queue->pop(), $priority];
        }

        return $entries;
    }
}

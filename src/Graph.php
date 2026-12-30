<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\CycleException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Table;

/**
 * Values connected by arrows, such as tasks that go before others, or pages with links to others.
 *
 * Values are compared as === does. See Hashable to compare objects by value.
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class Graph implements Collection
{
    /**
     * @var Table<T, never>
     */
    private Table $table;

    /**
     * Slots to which each one is connected, as keys.
     *
     * @var array<array-key, array<array-key, true>>
     */
    private array $next = [];

    /**
     * Slots that are connected to each one, as keys.
     *
     * @var array<array-key, array<array-key, true>>
     */
    private array $previous = [];

    /**
     * @param iterable<T> $values Values without connections
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        foreach ($values as $value) {
            $this->table->add($value);
        }
    }

    /**
     * Adds a value without connections, if it does not exist.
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
     * Connects a value to another one, only in this direction. They are added if they do not exist.
     *
     * @param T $from
     * @param T $to
     *
     * @phpstan-impure
     */
    public function connect(mixed $from, mixed $to): static
    {
        $from = $this->table->add($from);
        $to = $this->table->add($to);
        $this->next[$from][$to] = true;
        $this->previous[$to][$from] = true;

        return $this;
    }

    /**
     * Removes a connection, if it exists. The values are not removed.
     *
     * @phpstan-impure
     */
    public function disconnect(mixed $from, mixed $to): static
    {
        $from = $this->table->find($from);
        $to = $this->table->find($to);
        if (null !== $from && null !== $to) {
            unset($this->next[$from][$to], $this->previous[$to][$from]);
        }

        return $this;
    }

    /**
     * Removes a value with all its connections, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $value): static
    {
        $slot = $this->table->find($value);
        if (null !== $slot) {
            foreach ($this->next[$slot] ?? [] as $to => $_) {
                unset($this->previous[$to][$slot]);
            }
            foreach ($this->previous[$slot] ?? [] as $from => $_) {
                unset($this->next[$from][$slot]);
            }
            unset($this->next[$slot], $this->previous[$slot]);
            $this->table->removeSlot($slot);
        }

        return $this;
    }

    public function contains(mixed $value): bool
    {
        return null !== $this->table->find($value);
    }

    /**
     * Checks whether a value is directly connected to another one. See canReach() for the indirect connections.
     */
    public function isConnected(mixed $from, mixed $to): bool
    {
        $from = $this->table->find($from);
        $to = $this->table->find($to);

        return null !== $from && null !== $to && isset($this->next[$from][$to]);
    }

    /**
     * Gets the values to which another one is directly connected. It is empty if the value does not exist.
     *
     * @return Set<T>
     */
    public function nextOf(mixed $value): Set
    {
        $slot = $this->table->find($value);

        return new Set($this->getValues(null === $slot ? [] : array_keys($this->next[$slot] ?? [])));
    }

    /**
     * Gets the values that are directly connected to another one. It is empty if the value does not exist.
     *
     * @return Set<T>
     */
    public function previousOf(mixed $value): Set
    {
        $slot = $this->table->find($value);

        return new Set($this->getValues(null === $slot ? [] : array_keys($this->previous[$slot] ?? [])));
    }

    /**
     * Checks whether there is a path from a value to another one. A value can always reach itself.
     */
    public function canReach(mixed $from, mixed $to): bool
    {
        return !$this->shortestPath($from, $to)->isEmpty();
    }

    /**
     * Gets the values of the path with fewer steps, with both ends. It is empty if there is not any path.
     *
     * @return Vector<T>
     */
    public function shortestPath(mixed $from, mixed $to): Vector
    {
        $from = $this->table->find($from);
        $to = $this->table->find($to);
        if (null === $from || null === $to) {
            return new Vector($this->getValues([]));
        }

        // slot from which each one was reached
        $origins = [$from => null];
        $pending = [$from];
        for ($i = 0; $i < count($pending) && !array_key_exists($to, $origins); $i++) {
            foreach ($this->next[$pending[$i]] ?? [] as $slot => $_) {
                if (!array_key_exists($slot, $origins)) {
                    $origins[$slot] = $pending[$i];
                    $pending[] = $slot;
                }
            }
        }

        $path = [];
        if (array_key_exists($to, $origins)) {
            for ($slot = $to; null !== $slot; $slot = $origins[$slot]) {
                $path[] = $slot;
            }
        }

        return new Vector($this->getValues(array_reverse($path)));
    }

    /**
     * Gets the values in an order in which each one goes before those to which it is connected.
     *
     * @throws CycleException If it is not possible. See findCycle()
     *
     * @return Vector<T>
     */
    public function sorted(): Vector
    {
        $sorted = $this->sortSlots();
        if (count($sorted) !== count($this->table->keys)) {
            throw new CycleException('The values cannot be sorted, as there is a cycle');
        }

        return new Vector($this->getValues($sorted));
    }

    /**
     * Gets the values of a cycle, in order. The last one is connected to the first one. It is empty if there are not any cycles.
     *
     * @return Vector<T>
     */
    public function findCycle(): Vector
    {
        // each value that cannot be sorted has another one before with the same problem
        $remaining = array_diff_key($this->table->keys, array_flip($this->sortSlots()));
        $slot = array_key_first($remaining);
        /** @var array<array-key, int> $visited */
        $visited = [];
        while (null !== $slot && !isset($visited[$slot])) {
            $visited[$slot] = count($visited);
            $slot = array_key_first(array_intersect_key($this->previous[$slot] ?? [], $remaining));
        }

        $cycle = null === $slot ? [] : array_slice(array_keys($visited), $visited[$slot]);

        return new Vector($this->getValues(array_reverse($cycle)));
    }

    /**
     * Gets a list of [from, to].
     *
     * @return list<array{T, T}>
     */
    public function connections(): array
    {
        $connections = [];
        foreach ($this->table->keys as $from => $value) {
            foreach ($this->next[$from] ?? [] as $to => $_) {
                $connections[] = [$value, $this->table->keys[$to]];
            }
        }

        return $connections;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    /**
     * Checks whether the other graph has the same values and connections, in any order.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        if (!$other instanceof self || !Comparison::areTablesEqual($this->table, $other->table)) {
            return false;
        }
        $connections = $this->connections();
        if (count($connections) !== count($other->connections())) {
            return false;
        }
        foreach ($connections as [$from, $to]) {
            if (!$other->isConnected($from, $to)) {
                return false;
            }
        }

        return true;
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
        $this->next = $this->previous = [];

        return $this;
    }

    /**
     * Gets the values, in the order in which they were added. See connections() and sorted().
     *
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
     * @return array{values: list<T>, connections: list<array{T, T}>}
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return ['values' => $this->toArray(), 'connections' => $this->connections()];
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return array{values: list<T>, connections: list<array{T, T}>}
     */
    public function __serialize(): array
    {
        return $this->jsonSerialize();
    }

    /**
     * @param array{values: list<T>, connections: list<array{T, T}>} $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct($data['values']);
        foreach ($data['connections'] as [$from, $to]) {
            $this->connect($from, $to);
        }
    }

    /**
     * @return array{values: list<T>, connections: list<array{T, T}>}
     */
    public function __debugInfo(): array
    {
        return $this->jsonSerialize();
    }

    /**
     * Gets the slots in order. Those of a cycle, or after it, are not included.
     *
     * @return list<array-key>
     */
    private function sortSlots(): array
    {
        $missing = [];
        $sorted = [];
        foreach ($this->table->keys as $slot => $_) {
            $missing[$slot] = count($this->previous[$slot] ?? []);
            if (0 === $missing[$slot]) {
                $sorted[] = $slot;
            }
        }
        for ($i = 0; $i < count($sorted); $i++) {
            foreach ($this->next[$sorted[$i]] ?? [] as $slot => $_) {
                if (0 === --$missing[$slot]) {
                    $sorted[] = $slot;
                }
            }
        }

        return $sorted;
    }

    /**
     * @param list<array-key> $slots
     *
     * @return list<T>
     */
    private function getValues(array $slots): array
    {
        return array_map(fn(int|string $slot): mixed => $this->table->keys[$slot], $slots);
    }
}

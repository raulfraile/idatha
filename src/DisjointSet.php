<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Internal\Comparison;
use Idatha\Internal\Table;

/**
 * Values in groups that can be joined, to know quickly whether two values are connected. Also known as union-find.
 *
 * Values are compared as === does. See Hashable to compare objects by value. It is not possible to remove only one value.
 *
 * @template T
 *
 * @implements Collection<int, T>
 */
final class DisjointSet implements Collection
{
    /**
     * @var Table<T, never>
     */
    private Table $table;

    /**
     * Another slot of the same group. The root of a group has itself.
     *
     * @var array<array-key, array-key>
     */
    private array $parents = [];

    /**
     * Number of values of each group, by root.
     *
     * @var array<array-key, int<1, max>>
     */
    private array $sizes = [];

    /**
     * @param iterable<T> $values Each one will be in its own group
     */
    public function __construct(iterable $values = [])
    {
        $this->table = new Table();
        foreach ($values as $value) {
            $this->add($value);
        }
    }

    /**
     * Adds a value in its own group, if it does not exist.
     *
     * @param T $value
     *
     * @phpstan-impure
     */
    public function add(mixed $value): static
    {
        $this->addSlot($value);

        return $this;
    }

    /**
     * Joins the groups of two values, which are added if they do not exist.
     *
     * @param T $a
     * @param T $b
     *
     * @phpstan-impure
     */
    public function join(mixed $a, mixed $b): static
    {
        $a = $this->findRoot($this->addSlot($a));
        $b = $this->findRoot($this->addSlot($b));
        if ($a !== $b) {
            // the smallest group goes inside the other one
            [$small, $big] = $this->sizes[$a] < $this->sizes[$b] ? [$a, $b] : [$b, $a];
            $this->parents[$small] = $big;
            $this->sizes[$big] += $this->sizes[$small];
            unset($this->sizes[$small]);
        }

        return $this;
    }

    /**
     * Checks whether two values are in the same group. If any of them does not exist, they are not.
     */
    public function areJoined(mixed $a, mixed $b): bool
    {
        $a = $this->table->find($a);
        $b = $this->table->find($b);

        return null !== $a && null !== $b && $this->findRoot($a) === $this->findRoot($b);
    }

    public function contains(mixed $value): bool
    {
        return null !== $this->table->find($value);
    }

    /**
     * Gets the values that are in the same group as another one, which is included. It goes over all the values.
     *
     * @return Set<T> It is empty if the value does not exist
     */
    public function groupOf(mixed $value): Set
    {
        /** @var Set<T> $group */
        $group = new Set();
        $slot = $this->table->find($value);
        if (null !== $slot) {
            $root = $this->findRoot($slot);
            foreach ($this->table->keys as $current => $member) {
                if ($this->findRoot($current) === $root) {
                    $group->add($member);
                }
            }
        }

        return $group;
    }

    /**
     * Gets all the groups, in the order of their first value.
     *
     * @return Vector<Set<T>>
     */
    public function groups(): Vector
    {
        /** @var array<array-key, Set<T>> $groups */
        $groups = [];
        foreach ($this->table->keys as $slot => $value) {
            $root = $this->findRoot($slot);
            $groups[$root] ??= new Set();
            $groups[$root]->add($value);
        }

        return new Vector($groups);
    }

    /**
     * @return int<0, max>
     */
    public function countGroups(): int
    {
        return count($this->sizes);
    }

    /**
     * Counts the values. See countGroups() for the groups.
     */
    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    /**
     * Checks whether the other set has the same values, in the same groups.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        if (!$other instanceof self || !Comparison::areTablesEqual($this->table, $other->table)) {
            return false;
        }
        // a group of this set must be always the same one of the other set, and the opposite
        $groups = $otherGroups = [];
        foreach ($this->table->keys as $slot => $value) {
            $otherSlot = $other->table->find($value);
            if (null === $otherSlot) {
                return false;
            }
            $root = $this->findRoot($slot);
            $otherRoot = $other->findRoot($otherSlot);
            $groups[$root] ??= $otherRoot;
            $otherGroups[$otherRoot] ??= $root;
            if ($groups[$root] !== $otherRoot || $otherGroups[$otherRoot] !== $root) {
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
        $this->parents = $this->sizes = [];

        return $this;
    }

    /**
     * Gets the values, without their groups. See groups() for them.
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
     * Gets a list of values for each group.
     *
     * @return list<list<T>>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->groups()->map(static fn(Set $group): array => $group->toArray())->toArray();
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * Gets the values, and the position of a value of the same group for each one.
     *
     * @return array{list<T>, list<int>}
     */
    public function __serialize(): array
    {
        $positions = [];
        $groups = [];
        $position = 0;
        foreach ($this->table->keys as $slot => $value) {
            $groups[] = $positions[$this->findRoot($slot)] ??= $position;
            $position++;
        }

        return [$this->toArray(), $groups];
    }

    /**
     * @param array{list<T>, list<int>} $data
     */
    public function __unserialize(array $data): void
    {
        [$values, $groups] = $data;
        $this->__construct($values);
        foreach ($groups as $i => $position) {
            $this->join($values[$position], $values[$i]);
        }
    }

    /**
     * @return list<list<T>>
     */
    public function __debugInfo(): array
    {
        return $this->jsonSerialize();
    }

    /**
     * @param T $value
     */
    private function addSlot(mixed $value): int|string
    {
        $slot = $this->table->add($value);
        if (!isset($this->parents[$slot])) {
            $this->parents[$slot] = $slot;
            $this->sizes[$slot] = 1;
        }

        return $slot;
    }

    private function findRoot(int|string $slot): int|string
    {
        while ($slot !== $this->parents[$slot]) {
            // makes the next searches shorter
            $slot = $this->parents[$slot] = $this->parents[$this->parents[$slot]];
        }

        return $slot;
    }
}

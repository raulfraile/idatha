<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\CycleException;
use Idatha\Exception\DuplicateKeyException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Hasher;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Values with a key and a parent, such as categories, menus or comments. There can be several roots.
 *
 * The elements go from the roots to the leaves: each one is followed by its children. Keys are compared as === does, and
 * cannot be NULL, which means that there is not any parent.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, TValue>
 */
final class Tree implements Collection
{
    /**
     * @use Pairs<TKey, TValue>
     */
    use Pairs;

    /**
     * @var Table<TKey, TValue>
     */
    private Table $table;

    /**
     * Slot of the parent of each slot, if it has it.
     *
     * @var array<array-key, array-key>
     */
    private array $parents = [];

    /**
     * Slots of the children of each slot, as keys.
     *
     * @var array<array-key, array<array-key, true>>
     */
    private array $children = [];

    /**
     * Slots without a parent, as keys.
     *
     * @var array<array-key, true>
     */
    private array $roots = [];

    /**
     * See also fromRows().
     *
     * @param iterable<TKey, TValue> $roots
     *
     * @throws DuplicateKeyException
     */
    public function __construct(iterable $roots = [])
    {
        $this->table = new Table();
        foreach ($roots as $key => $value) {
            $this->add($key, $value);
        }
    }

    /**
     * Creates a tree from a list in any order, such as the rows of a table with the columns "id" and "parent_id".
     *
     * @template TRowKey
     * @template TRow
     *
     * @param iterable<TRow>               $rows
     * @param callable(TRow): TRowKey      $key    Gets the key of a row
     * @param callable(TRow): ?TRowKey     $parent Gets the key of its parent, or NULL if it does not have it
     *
     * @throws KeyNotFoundException  If a parent does not exist
     * @throws DuplicateKeyException
     * @throws CycleException
     *
     * @return self<TRowKey, TRow>
     */
    public static function fromRows(iterable $rows, callable $key, callable $parent): self
    {
        /** @var self<TRowKey, TRow> $tree */
        $tree = new self();
        $parents = [];
        foreach ($rows as $row) {
            $parents[$tree->addSlot($key($row), $row)] = $parent($row);
        }
        foreach ($parents as $slot => $parentKey) {
            $tree->link($slot, null === $parentKey ? null : $tree->getSlot($parentKey));
        }
        if (count($tree->collect(array_keys($tree->roots))) !== count($parents)) {
            throw new CycleException('Some elements are their own ancestors');
        }

        return $tree;
    }

    /**
     * Adds an element after the other children of its parent, or as a root if it does not have a parent.
     *
     * @param TKey      $key
     * @param TValue    $value
     * @param TKey|null $parent
     *
     * @throws DuplicateKeyException
     * @throws KeyNotFoundException  If the parent does not exist
     *
     * @phpstan-impure
     */
    public function add(mixed $key, mixed $value, mixed $parent = null): static
    {
        $parentSlot = null === $parent ? null : $this->getSlot($parent);
        $this->link($this->addSlot($key, $value), $parentSlot);

        return $this;
    }

    /**
     * Replaces the value of an element.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @throws KeyNotFoundException
     *
     * @phpstan-impure
     */
    public function set(mixed $key, mixed $value): static
    {
        $this->getSlot($key);
        $this->table->set($key, $value);

        return $this;
    }

    /**
     * Moves an element, with all its descendants, after the other children of a new parent, or as a root.
     *
     * @param TKey      $key
     * @param TKey|null $parent
     *
     * @throws KeyNotFoundException
     * @throws CycleException       If the new parent is the element itself or one of its descendants
     *
     * @phpstan-impure
     */
    public function move(mixed $key, mixed $parent): static
    {
        $slot = $this->getSlot($key);
        $parentSlot = null === $parent ? null : $this->getSlot($parent);
        for ($current = $parentSlot; null !== $current; $current = $this->parents[$current] ?? null) {
            if ($current === $slot) {
                throw new CycleException('An element cannot be inside itself');
            }
        }
        $this->unlink($slot);
        $this->link($slot, $parentSlot);

        return $this;
    }

    /**
     * Removes an element with all its descendants, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): static
    {
        $slot = $this->table->find($key);
        if (null !== $slot) {
            $this->unlink($slot);
            foreach ($this->collect([$slot]) as $current) {
                unset($this->parents[$current], $this->children[$current]);
                $this->table->removeSlot($current);
            }
        }

        return $this;
    }

    /**
     * Gets the value of a key, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TValue
     */
    public function get(mixed $key): mixed
    {
        return $this->table->values[$this->getSlot($key)];
    }

    /**
     * Gets the value of a key, or another value if the key does not exist.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TValue|TDefault
     */
    public function getOr(mixed $key, mixed $default): mixed
    {
        $slot = $this->table->find($key);

        return null === $slot ? $default : $this->table->values[$slot];
    }

    public function has(mixed $key): bool
    {
        return null !== $this->table->find($key);
    }

    /**
     * Gets the elements without a parent.
     *
     * @return Map<TKey, TValue>
     */
    public function roots(): Map
    {
        return $this->createMap(array_keys($this->roots));
    }

    /**
     * Gets the key of the parent of an element, or NULL if it is a root.
     *
     * @throws KeyNotFoundException
     *
     * @return TKey|null
     */
    public function parentOf(mixed $key): mixed
    {
        $parent = $this->parents[$this->getSlot($key)] ?? null;

        return null === $parent ? null : $this->table->keys[$parent];
    }

    /**
     * @throws KeyNotFoundException
     *
     * @return Map<TKey, TValue>
     */
    public function childrenOf(mixed $key): Map
    {
        return $this->createMap(array_keys($this->children[$this->getSlot($key)] ?? []));
    }

    /**
     * Gets the elements from the root to another one, which is included. For example, for a breadcrumb.
     *
     * @throws KeyNotFoundException
     *
     * @return Map<TKey, TValue>
     */
    public function pathTo(mixed $key): Map
    {
        $path = [];
        for ($slot = $this->getSlot($key); null !== $slot; $slot = $this->parents[$slot] ?? null) {
            $path[] = $slot;
        }

        return $this->createMap(array_reverse($path));
    }

    /**
     * Gets the children of an element, the children of its children, and so on.
     *
     * @throws KeyNotFoundException
     *
     * @return Map<TKey, TValue>
     */
    public function descendantsOf(mixed $key): Map
    {
        return $this->createMap($this->collect(array_keys($this->children[$this->getSlot($key)] ?? [])));
    }

    /**
     * Gets the number of ancestors of an element. The roots have 0.
     *
     * @throws KeyNotFoundException
     *
     * @return int<0, max>
     */
    public function depthOf(mixed $key): int
    {
        $depth = 0;
        for ($slot = $this->getSlot($key); isset($this->parents[$slot]); $slot = $this->parents[$slot]) {
            $depth++;
        }

        return $depth;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    /**
     * Checks whether the other tree has the same elements, with the same parents and in the same order.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        if (!$other instanceof self || $this->count() !== $other->count()) {
            return false;
        }
        $otherRows = $other->__serialize();
        foreach ($this->__serialize() as $i => [$key, $value, $parent]) {
            [$otherKey, $otherValue, $otherParent] = $otherRows[$i];
            if (!Hasher::equals($key, $otherKey) || !Hasher::equals($parent, $otherParent) || !Comparison::areEqual($value, $otherValue)) {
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
        $this->parents = $this->children = $this->roots = [];

        return $this;
    }

    /**
     * Gets a list of [key, value], for any type of key.
     *
     * @return list<array{TKey, TValue}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return array_map(
            fn(int|string $slot): array => [$this->table->keys[$slot], $this->table->values[$slot]],
            $this->collect(array_keys($this->roots)),
        );
    }

    /**
     * Converts the tree to nested arrays or objects, with a function that receives the children already converted.
     *
     * @template TNode
     *
     * @param callable(TValue, list<TNode>, TKey): TNode $callback
     *
     * @return list<TNode> Converted roots
     */
    public function toNested(callable $callback): array
    {
        /** @var array<array-key, TNode> $nodes */
        $nodes = [];
        // from the leaves to the roots, so that the children are ready
        foreach (array_reverse($this->collect(array_keys($this->roots))) as $slot) {
            $children = [];
            foreach ($this->children[$slot] ?? [] as $child => $_) {
                $children[] = $nodes[$child];
                unset($nodes[$child]);
            }
            $nodes[$slot] = $callback($this->table->values[$slot], $children, $this->table->keys[$slot]);
        }

        return array_values(array_reverse($nodes, true));
    }

    /**
     * Gets a list of objects with the properties "key", "value" and "children". See toNested() for other formats.
     *
     * @return list<array{key: TKey, value: TValue, children: list<mixed>}>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->toNested(static fn(mixed $value, array $children, mixed $key): array => ['key' => $key, 'value' => $value, 'children' => $children]);
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * Gets the key, the value and the key of the parent of each element. The parents go before their children.
     *
     * @return list<array{TKey, TValue, TKey|null}>
     */
    public function __serialize(): array
    {
        return array_map(
            fn(int|string $slot): array => [
                $this->table->keys[$slot],
                $this->table->values[$slot],
                isset($this->parents[$slot]) ? $this->table->keys[$this->parents[$slot]] : null,
            ],
            $this->collect(array_keys($this->roots)),
        );
    }

    /**
     * @param list<array{TKey, TValue, TKey|null}> $data
     */
    public function __unserialize(array $data): void
    {
        $this->table = new Table();
        foreach ($data as [$key, $value, $parent]) {
            $this->add($key, $value, $parent);
        }
    }

    /**
     * @throws KeyNotFoundException
     */
    private function getSlot(mixed $key): int|string
    {
        return $this->table->find($key) ?? throw KeyNotFoundException::fromKey($key);
    }

    /**
     * @param TKey   $key
     * @param TValue $value
     */
    private function addSlot(mixed $key, mixed $value): int|string
    {
        if (null === $key) {
            throw new \InvalidArgumentException('The key cannot be NULL');
        }
        if (null !== $this->table->find($key)) {
            throw new DuplicateKeyException('The key already exists'.(is_scalar($key) ? ': '.var_export($key, true) : ''));
        }

        return $this->table->set($key, $value);
    }

    private function link(int|string $slot, int|string|null $parent): void
    {
        if (null === $parent) {
            $this->roots[$slot] = true;
        } else {
            $this->parents[$slot] = $parent;
            $this->children[$parent][$slot] = true;
        }
    }

    private function unlink(int|string $slot): void
    {
        if (isset($this->parents[$slot])) {
            unset($this->children[$this->parents[$slot]][$slot], $this->parents[$slot]);
        } else {
            unset($this->roots[$slot]);
        }
    }

    /**
     * Gets some slots and all their descendants. Without recursion, as a tree may be very deep.
     *
     * @param list<array-key> $slots
     *
     * @return list<array-key>
     */
    private function collect(array $slots): array
    {
        $result = [];
        $pending = array_reverse($slots);
        while ([] !== $pending) {
            $slot = array_pop($pending);
            $result[] = $slot;
            foreach (array_reverse($this->children[$slot] ?? [], true) as $child => $_) {
                $pending[] = $child;
            }
        }

        return $result;
    }

    /**
     * @param list<array-key> $slots
     *
     * @return Map<TKey, TValue>
     */
    private function createMap(array $slots): Map
    {
        /** @var Map<TKey, TValue> $map */
        $map = new Map();
        foreach ($slots as $slot) {
            $map->set($this->table->keys[$slot], $this->table->values[$slot]);
        }

        return $map;
    }
}

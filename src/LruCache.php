<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Map with a maximum size. When it is full, it forgets the key that has not been used for the longest time.
 *
 * Only set(), get() and getOr() count as a use. The keys go from the least to the most recently used.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, TValue>
 */
final class LruCache implements Collection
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
     * Slot that was used after each one.
     *
     * The order is a linked list, as PHP is slow to find the first element of an array after removing many of them.
     *
     * @var array<array-key, array-key|null>
     */
    private array $next = [];

    /**
     * Slot that was used before each one.
     *
     * @var array<array-key, array-key|null>
     */
    private array $previous = [];

    private int|string|null $oldest = null;

    private int|string|null $newest = null;

    /**
     * @param int<1, max>            $capacity Maximum number of keys
     * @param iterable<TKey, TValue> $values
     */
    public function __construct(public readonly int $capacity, iterable $values = [])
    {
        // @phpstan-ignore smaller.alwaysFalse (not everybody uses static analysis)
        if ($capacity < 1) {
            throw new \InvalidArgumentException('The capacity must be 1 or more');
        }

        $this->table = new Table();
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }
    }

    /**
     * Adds a key, or replaces its value.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @phpstan-impure
     */
    public function set(mixed $key, mixed $value): static
    {
        $slot = $this->table->find($key);
        if (null !== $slot) {
            $this->unlink($slot);
        } elseif (null !== $this->oldest && count($this->table->keys) >= $this->capacity) {
            $this->removeSlot($this->oldest);
        }
        $this->link($this->table->set($key, $value));

        return $this;
    }

    /**
     * Gets the value of a key, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TValue
     *
     * @phpstan-impure
     */
    public function get(mixed $key): mixed
    {
        $slot = $this->table->find($key) ?? throw KeyNotFoundException::fromKey($key);
        $this->use($slot);

        return $this->table->values[$slot];
    }

    /**
     * Gets the value of a key, or another value if the key does not exist.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TValue|TDefault
     *
     * @phpstan-impure
     */
    public function getOr(mixed $key, mixed $default): mixed
    {
        $slot = $this->table->find($key);
        if (null === $slot) {
            return $default;
        }
        $this->use($slot);

        return $this->table->values[$slot];
    }

    /**
     * Checks whether a key exists. It does not count as a use.
     */
    public function has(mixed $key): bool
    {
        return null !== $this->table->find($key);
    }

    /**
     * Removes a key, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): static
    {
        $slot = $this->table->find($key);
        if (null !== $slot) {
            $this->removeSlot($slot);
        }

        return $this;
    }

    /**
     * Gets a list of [key, value], for any type of key. It does not count as a use.
     *
     * @return list<array{TKey, TValue}>
     */
    #[\Override]
    public function toPairs(): array
    {
        $pairs = [];
        for ($slot = $this->oldest; null !== $slot; $slot = $this->next[$slot]) {
            $pairs[] = [$this->table->keys[$slot], $this->table->values[$slot]];
        }

        return $pairs;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->table->keys);
    }

    /**
     * Checks whether the other cache has the same keys and values. Their last use is not compared.
     */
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
        $this->next = $this->previous = [];
        $this->oldest = $this->newest = null;

        return $this;
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return array{int<1, max>, list<array{TKey, TValue}>}
     */
    public function __serialize(): array
    {
        return [$this->capacity, $this->toPairs()];
    }

    /**
     * @param array{int<1, max>, list<array{TKey, TValue}>} $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct($data[0]);
        foreach ($data[1] as [$key, $value]) {
            $this->set($key, $value);
        }
    }

    private function use(int|string $slot): void
    {
        if ($slot !== $this->newest) {
            $this->unlink($slot);
            $this->link($slot);
        }
    }

    private function removeSlot(int|string $slot): void
    {
        $this->unlink($slot);
        unset($this->next[$slot], $this->previous[$slot]);
        $this->table->removeSlot($slot);
    }

    /**
     * Adds a slot at the end of the list.
     */
    private function link(int|string $slot): void
    {
        $this->previous[$slot] = $this->newest;
        $this->next[$slot] = null;
        if (null === $this->newest) {
            $this->oldest = $slot;
        } else {
            $this->next[$this->newest] = $slot;
        }
        $this->newest = $slot;
    }

    private function unlink(int|string $slot): void
    {
        $previous = $this->previous[$slot];
        $next = $this->next[$slot];
        if (null === $previous) {
            $this->oldest = $next;
        } else {
            $this->next[$previous] = $next;
        }
        if (null === $next) {
            $this->newest = $previous;
        } else {
            $this->previous[$next] = $previous;
        }
    }
}

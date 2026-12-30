<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\DuplicateValueException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Comparison;
use Idatha\Internal\Pairs;
use Idatha\Internal\Table;

/**
 * Map that can also be searched by value, as each value has only one key.
 *
 * Keys and values are compared as === does. See Hashable to compare objects by value.
 *
 * @template TKey
 * @template TValue
 *
 * @implements Collection<TKey, TValue>
 */
final class BiMap implements Collection
{
    /**
     * @use Pairs<TKey, TValue>
     */
    use Pairs;

    /**
     * @var Table<TKey, TValue>
     */
    private Table $values;

    /**
     * @var Table<TValue, TKey>
     */
    private Table $keys;

    /**
     * PHP converts the keys of an array such as ['1' => 'a'] to integers. See fromPairs() to avoid it.
     *
     * @param iterable<TKey, TValue> $values
     *
     * @throws DuplicateValueException
     */
    public function __construct(iterable $values = [])
    {
        $this->values = new Table();
        $this->keys = new Table();
        $this->setAll($values);
    }

    /**
     * Creates a map from a list of pairs, such as [[$key, $value], [$key2, $value2]].
     *
     * @template TPairKey
     * @template TPairValue
     *
     * @param iterable<array{TPairKey, TPairValue}> $pairs
     *
     * @throws DuplicateValueException
     *
     * @return self<TPairKey, TPairValue>
     */
    public static function fromPairs(iterable $pairs): self
    {
        /** @var self<TPairKey, TPairValue> $map */
        $map = new self();
        foreach ($pairs as [$key, $value]) {
            $map->set($key, $value);
        }

        return $map;
    }

    /**
     * Adds a key, or replaces its value.
     *
     * @param TKey   $key
     * @param TValue $value
     *
     * @throws DuplicateValueException If the value already has another key
     *
     * @phpstan-impure
     */
    public function set(mixed $key, mixed $value): static
    {
        $keySlot = $this->values->find($key);
        $valueSlot = $this->keys->find($value);
        if (null !== $valueSlot && ($keySlot ?? false) !== $this->values->find($this->keys->values[$valueSlot])) {
            throw new DuplicateValueException('The value already has another key'.(is_scalar($value) ? ': '.var_export($value, true) : ''));
        }

        if (null !== $keySlot && null === $valueSlot) {
            $this->removeValueSlot($this->values->values[$keySlot]);
        }
        if (null === $valueSlot) {
            $this->values->set($key, $value);
            $this->keys->set($value, $key);
        }

        return $this;
    }

    /**
     * @param iterable<TKey, TValue> $values
     *
     * @throws DuplicateValueException
     *
     * @phpstan-impure
     */
    public function setAll(iterable $values): static
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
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
        return $this->values->values[$this->values->find($key) ?? throw KeyNotFoundException::fromKey($key)];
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
        $slot = $this->values->find($key);

        return null === $slot ? $default : $this->values->values[$slot];
    }

    /**
     * Gets the key of a value, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TKey
     */
    public function getKey(mixed $value): mixed
    {
        return $this->keys->values[$this->keys->find($value) ?? throw new KeyNotFoundException('The value does not exist'.(is_scalar($value) ? ': '.var_export($value, true) : ''))];
    }

    /**
     * Gets the key of a value, or something else if the value does not exist.
     *
     * @template TDefault
     *
     * @param TDefault $default
     *
     * @return TKey|TDefault
     */
    public function getKeyOr(mixed $value, mixed $default): mixed
    {
        $slot = $this->keys->find($value);

        return null === $slot ? $default : $this->keys->values[$slot];
    }

    public function has(mixed $key): bool
    {
        return null !== $this->values->find($key);
    }

    public function hasValue(mixed $value): bool
    {
        return null !== $this->keys->find($value);
    }

    /**
     * Removes a key and its value, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): static
    {
        $slot = $this->values->find($key);
        if (null !== $slot) {
            $this->removeValueSlot($this->values->values[$slot]);
            $this->values->removeSlot($slot);
        }

        return $this;
    }

    /**
     * Removes a value and its key, if it exists.
     *
     * @phpstan-impure
     */
    public function removeValue(mixed $value): static
    {
        $slot = $this->keys->find($value);

        return null === $slot ? $this : $this->remove($this->keys->values[$slot]);
    }

    /**
     * Gets a new map in which the values are the keys.
     *
     * @return self<TValue, TKey>
     */
    public function inverse(): self
    {
        return self::fromPairs(array_map(static fn(array $pair): array => [$pair[1], $pair[0]], $this->toPairs()));
    }

    /**
     * @return Set<TKey>
     */
    public function keys(): Set
    {
        return Set::fromTable($this->values->withValues([]));
    }

    /**
     * @return Set<TValue>
     */
    public function values(): Set
    {
        return new Set($this->values->values);
    }

    /**
     * Gets a list of [key, value], for any type of key.
     *
     * @return list<array{TKey, TValue}>
     */
    #[\Override]
    public function toPairs(): array
    {
        return $this->values->toPairs();
    }

    #[\Override]
    public function count(): int
    {
        return count($this->values->keys);
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && Comparison::areTablesEqual($this->values, $other->values);
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return [] === $this->values->keys;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->values = new Table();
        $this->keys = new Table();

        return $this;
    }

    public function __clone()
    {
        $this->values = clone $this->values;
        $this->keys = clone $this->keys;
    }

    /**
     * @return list<array{TKey, TValue}>
     */
    public function __serialize(): array
    {
        return $this->toPairs();
    }

    /**
     * @param list<array{TKey, TValue}> $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct();
        foreach ($data as [$key, $value]) {
            $this->set($key, $value);
        }
    }

    private function removeValueSlot(mixed $value): void
    {
        $slot = $this->keys->find($value);
        if (null !== $slot) {
            $this->keys->removeSlot($slot);
        }
    }
}

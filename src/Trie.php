<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\SortedTable;

/**
 * Map of strings that can be searched by prefix, for example to complete words. The keys are always in order.
 *
 * Strings are compared byte by byte. It is safe with UTF-8, but it distinguishes upper and lower case, and accents.
 *
 * @template TValue
 *
 * @implements Collection<string, TValue>
 */
final class Trie implements Collection
{
    /**
     * The words that start in the same way are together, so nodes for each letter are not needed.
     *
     * @var SortedTable<string, TValue>
     */
    private SortedTable $table;

    /**
     * @param iterable<array-key, TValue> $values The keys are converted to strings, as PHP converts '1' to an integer
     */
    public function __construct(iterable $values = [])
    {
        /** @var SortedTable<string, TValue> $table */
        $table = new SortedTable(null, true);
        $this->table = $table;
        $this->setAll($values);
    }

    /**
     * Creates a trie from a list of words. The value of each one is the word itself.
     *
     * @param iterable<string> $words
     *
     * @return self<string>
     */
    public static function fromWords(iterable $words): self
    {
        /** @var self<string> $trie */
        $trie = new self();
        $list = [];
        foreach ($words as $word) {
            $list[] = $word;
        }
        $trie->table->setAll($list, $list);

        return $trie;
    }

    /**
     * Adds a key, or replaces its value.
     *
     * @param TValue $value
     *
     * @phpstan-impure
     */
    public function set(string $key, mixed $value): static
    {
        $this->table->set($key, $value);

        return $this;
    }

    /**
     * @param iterable<array-key, TValue> $values
     *
     * @phpstan-impure
     */
    public function setAll(iterable $values): static
    {
        $newKeys = $newValues = [];
        foreach ($values as $key => $value) {
            $newKeys[] = (string) $key;
            $newValues[] = $value;
        }
        $this->table->setAll($newKeys, $newValues);

        return $this;
    }

    /**
     * Gets the value of a key, which must exist.
     *
     * @throws KeyNotFoundException
     *
     * @return TValue
     */
    public function get(string $key): mixed
    {
        return ($this->table->find($key) ?? throw KeyNotFoundException::fromKey($key))[0];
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
    public function getOr(string $key, mixed $default): mixed
    {
        $value = $this->table->find($key);

        return null === $value ? $default : $value[0];
    }

    public function has(string $key): bool
    {
        return $this->table->has($key);
    }

    /**
     * Removes a key, if it exists.
     *
     * @phpstan-impure
     */
    public function remove(string $key): static
    {
        $this->table->remove($key);

        return $this;
    }

    /**
     * Gets the elements whose key starts with a prefix, in order.
     *
     * @param int<0, max>|null $limit Maximum number of elements
     *
     * @return self<TValue>
     */
    public function startingWith(string $prefix, ?int $limit = null): self
    {
        $result = clone $this;
        $result->table = $this->table->range([$prefix], self::getEnd($prefix), true, $limit);

        return $result;
    }

    /**
     * Checks whether any key starts with a prefix.
     */
    public function hasPrefix(string $prefix): bool
    {
        return 0 !== $this->table->range([$prefix], self::getEnd($prefix), true, 1)->count;
    }

    /**
     * Gets the longest key with which a string starts, or NULL if there is not any. For example, to find a route.
     */
    public function longestPrefixOf(string $string): ?string
    {
        while (true) {
            $key = $this->table->before($string, true)[0] ?? null;
            if (null === $key || str_starts_with($string, $key)) {
                return $key;
            }
            // a shorter key can only be in the part that both have in common
            $string = substr($string, 0, strspn($string ^ $key, "\0"));
        }
    }

    /**
     * @return Vector<string>
     */
    public function keys(): Vector
    {
        return new Vector($this->table->getKeys());
    }

    /**
     * Gets the values, in the order of their keys.
     *
     * @return Vector<TValue>
     */
    public function values(): Vector
    {
        return new Vector($this->table->getValues());
    }

    #[\Override]
    public function count(): int
    {
        return $this->table->count;
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && $this->table->equals($other->table);
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return 0 === $this->table->count;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        /** @var SortedTable<string, TValue> $table */
        $table = new SortedTable(null, true);
        $this->table = $table;

        return $this;
    }

    /**
     * Converts it to an array, in which PHP converts keys such as '1' to integers.
     *
     * @return array<array-key, TValue>
     */
    #[\Override]
    public function toArray(): array
    {
        return array_combine($this->table->getKeys(), $this->table->getValues());
    }

    /**
     * @return \Iterator<string, TValue>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return self::iterate($this->table->getKeys(), $this->table->getValues());
    }

    #[\Override]
    public function jsonSerialize(): object
    {
        return (object) $this->toArray();
    }

    public function __clone()
    {
        $this->table = clone $this->table;
    }

    /**
     * @return array<array-key, TValue>
     */
    public function __serialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param array<array-key, TValue> $data
     */
    public function __unserialize(array $data): void
    {
        $this->__construct($data);
    }

    /**
     * @return array<array-key, TValue>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    /**
     * @param list<string> $keys
     * @param list<TValue> $values
     *
     * @return \Generator<string, TValue>
     */
    private static function iterate(array $keys, array $values): \Generator
    {
        foreach ($keys as $i => $key) {
            yield $key => $values[$i];
        }
    }

    /**
     * Gets a list with the first string that goes after all the ones with a prefix, or NULL if there is not any.
     *
     * @return array{string}|null
     */
    private static function getEnd(string $prefix): ?array
    {
        $prefix = rtrim($prefix, "\xff");

        return '' === $prefix ? null : [substr($prefix, 0, -1).chr((ord($prefix[-1]) + 1) & 0xFF)];
    }
}

<?php

declare(strict_types=1);

namespace Idatha\Internal;

/**
 * Sorted keys, with values or without them.
 *
 * The keys are in blocks, and a new one only moves the keys of its block. In PHP it uses much less
 * memory than a tree.
 *
 * @internal
 *
 * @template TKey
 * @template TValue
 */
final class SortedTable
{
    /**
     * Moving the keys of a block is the slowest part. With smaller blocks, there would be too many of them.
     */
    private const int BLOCK_SIZE = 128;

    /**
     * Adding a key costs about the same as sorting this number of keys.
     */
    private const int BULK_RATIO = 4;

    /**
     * There are not any empty blocks.
     *
     * @var list<list<TKey>>
     */
    private array $keys = [];

    /**
     * Values, in the same positions as their keys.
     *
     * @var list<list<TValue>>
     */
    private array $values = [];

    /**
     * @var int<0, max>
     */
    public private(set) int $count = 0;

    /**
     * @param (\Closure(TKey, TKey): int)|null $compare
     */
    public function __construct(public readonly ?\Closure $compare, private readonly bool $hasValues) {}

    /**
     * Adds a key, or replaces its value. An existing key is kept, as it may be a different object.
     *
     * @param TKey    $key
     * @param ?TValue $value It is ignored if the table does not have values
     *
     * @phpstan-impure
     */
    public function set(mixed $key, mixed $value = null): void
    {
        [$block, $index, $found] = $this->search($key);
        /** @var TValue $value */
        if ($found) {
            if ($this->hasValues) {
                // @phpstan-ignore assign.propertyType (the position exists, so it is still a list)
                $this->values[$block][$index] = $value;
            }

            return;
        }

        $this->count++;
        if ([] === $this->keys) {
            $this->keys = [[$key]];
            if ($this->hasValues) {
                $this->values = [[$value]];
            }

            return;
        }

        array_splice($this->keys[$block], $index, 0, [$key]);
        if ($this->hasValues) {
            array_splice($this->values[$block], $index, 0, [$value]);
        }
        if (count($this->keys[$block]) > self::BLOCK_SIZE) {
            array_splice($this->keys, $block, 1, array_chunk($this->keys[$block], intdiv(self::BLOCK_SIZE, 2) + 1));
            if ($this->hasValues) {
                array_splice($this->values, $block, 1, array_chunk($this->values[$block], intdiv(self::BLOCK_SIZE, 2) + 1));
            }
        }
    }

    /**
     * Adds several keys, as set() does with each one. With many of them, sorting all once is much faster.
     *
     * @param list<TKey>   $keys
     * @param list<TValue> $values Empty if the table does not have values
     *
     * @phpstan-impure
     */
    public function setAll(array $keys, array $values = []): void
    {
        if (count($keys) * self::BULK_RATIO < $this->count) {
            foreach ($keys as $i => $key) {
                $this->set($key, $values[$i] ?? null);
            }

            return;
        }

        if (0 !== $this->count) {
            $keys = [...$this->getKeys(), ...$keys];
            $values = [...$this->getValues(), ...$values];
        }
        $isExact = $this->sort($keys);

        // the first key and the last value are kept
        $newKeys = $newValues = [];
        $last = null;
        foreach ($keys as $i => $key) {
            if ([] !== $newKeys && ($key === $last || (!$isExact && 0 === $this->compare($last, $key)))) {
                array_pop($newValues);
            } else {
                $newKeys[] = $last = $key;
            }
            if ($this->hasValues) {
                $newValues[] = $values[$i];
            }
        }
        $this->fill($newKeys, $newValues);
    }

    /**
     * Creates another table with the same comparison, from keys that are already in order and without duplicates.
     *
     * @template TNew
     *
     * @param list<TKey> $keys
     * @param list<TNew> $values Empty if the table does not have values
     *
     * @return self<TKey, TNew>
     */
    public function createFrom(array $keys, array $values = []): self
    {
        /** @var self<TKey, TNew> $result */
        $result = new self($this->compare, $this->hasValues);
        $result->fill($keys, $values);

        return $result;
    }

    /**
     * Copies the keys, without their values.
     *
     * @return self<TKey, never>
     */
    public function withoutValues(): self
    {
        /** @var self<TKey, never> $result */
        $result = new self($this->compare, false);
        $result->keys = $this->keys;
        $result->count = $this->count;

        return $result;
    }

    /**
     * @param TKey $key
     *
     * @phpstan-impure
     */
    public function remove(mixed $key): void
    {
        [$block, $index, $found] = $this->search($key);
        if (!$found) {
            return;
        }

        $this->count = max(0, $this->count - 1);
        array_splice($this->keys[$block], $index, 1);
        if ($this->hasValues) {
            array_splice($this->values[$block], $index, 1);
        }
        if ([] === $this->keys[$block]) {
            array_splice($this->keys, $block, 1);
            array_splice($this->values, $block, 1);
        }
    }

    /**
     * @param TKey $key
     */
    public function has(mixed $key): bool
    {
        return $this->search($key)[2];
    }

    /**
     * Gets a list with the value of a key, or NULL if the key does not exist.
     *
     * @param TKey $key
     *
     * @return array{TValue}|null
     */
    public function find(mixed $key): ?array
    {
        [$block, $index, $found] = $this->search($key);

        return $found ? [$this->values[$block][$index]] : null;
    }

    /**
     * Gets a list with the first key, or NULL if it is empty.
     *
     * @return array{TKey}|null
     */
    public function first(): ?array
    {
        return isset($this->keys[0][0]) || 0 !== $this->count ? [$this->keys[0][0]] : null;
    }

    /**
     * @return array{TKey}|null
     */
    public function last(): ?array
    {
        if ([] === $this->keys) {
            return null;
        }
        $block = $this->keys[count($this->keys) - 1];

        return [$block[count($block) - 1]];
    }

    /**
     * Gets a list with the last key that goes before another one, which may not exist.
     *
     * @param TKey $key
     *
     * @return array{TKey}|null
     */
    public function before(mixed $key, bool $orEqual = false): ?array
    {
        [$block, $index, $found] = $this->search($key);
        if ($found && $orEqual) {
            return [$this->keys[$block][$index]];
        }
        if ($index > 0) {
            return [$this->keys[$block][$index - 1]];
        }

        // the search only gets the start of a block if the key exists, or if it goes before all the others
        return $block > 0 ? [$this->keys[$block - 1][count($this->keys[$block - 1]) - 1]] : null;
    }

    /**
     * Gets a list with the first key that goes after another one, which may not exist.
     *
     * @param TKey $key
     *
     * @return array{TKey}|null
     */
    public function after(mixed $key): ?array
    {
        [$block, $index, $found] = $this->search($key);
        if ($found) {
            $index++;
        }
        if (isset($this->keys[$block]) && $index < count($this->keys[$block])) {
            return [$this->keys[$block][$index]];
        }

        return isset($this->keys[$block + 1]) ? [$this->keys[$block + 1][0]] : null;
    }

    /**
     * Copies the keys of a range, with both ends. Each end is a list with a key, or NULL if there is not any limit.
     *
     * @param array{TKey}|null $from
     * @param array{TKey}|null $to
     * @param int|null         $limit Maximum number of keys
     *
     * @return self<TKey, TValue>
     */
    public function range(?array $from, ?array $to, bool $withoutTo = false, ?int $limit = null): self
    {
        /** @var self<TKey, TValue> $result */
        $result = new self($this->compare, $this->hasValues);
        if ([] === $this->keys || (null !== $from && null !== $to && $this->compare($from[0], $to[0]) > 0)) {
            return $result;
        }

        [$firstBlock, $start] = null === $from ? [0, 0] : $this->search($from[0]);
        $lastBlock = count($this->keys) - 1;
        $end = count($this->keys[$lastBlock]);
        if (null !== $to) {
            [$lastBlock, $end, $found] = $this->search($to[0]);
            $end += $found && !$withoutTo ? 1 : 0;
        }

        $limit ??= $this->count;
        for ($block = $firstBlock; $block <= $lastBlock && $result->count < $limit; $block++) {
            $offset = $block === $firstBlock ? $start : 0;
            $length = min(($block === $lastBlock ? $end : count($this->keys[$block])) - $offset, $limit - $result->count);
            if ($length > 0) {
                $result->keys[] = array_slice($this->keys[$block], $offset, $length);
                if ($this->hasValues) {
                    $result->values[] = array_slice($this->values[$block], $offset, $length);
                }
                $result->count += $length;
            }
        }

        return $result;
    }

    /**
     * Gets the position of a key, or NULL if it does not exist.
     *
     * @param TKey $key
     *
     * @return int<0, max>|null
     */
    public function indexOf(mixed $key): ?int
    {
        [$block, $index, $found] = $this->search($key);
        if (!$found) {
            return null;
        }
        for ($i = 0; $i < $block; $i++) {
            $index += count($this->keys[$i]);
        }

        return $index;
    }

    /**
     * Copies some keys, from a position.
     *
     * @param int<0, max>      $offset
     * @param int<0, max>|null $length
     *
     * @return self<TKey, TValue>
     */
    public function slice(int $offset, ?int $length): self
    {
        /** @var self<TKey, TValue> $result */
        $result = new self($this->compare, $this->hasValues);
        $length ??= $this->count;
        foreach ($this->keys as $block => $keys) {
            if ($result->count >= $length) {
                break;
            }
            $size = count($keys);
            if ($offset >= $size) {
                $offset -= $size;
                continue;
            }
            $part = array_slice($keys, $offset, $length - $result->count);
            $result->keys[] = $part;
            if ($this->hasValues) {
                $result->values[] = array_slice($this->values[$block], $offset, $length - $result->count);
            }
            $result->count += count($part);
            $offset = 0;
        }

        return $result;
    }

    /**
     * @return list<TKey>
     */
    public function getKeys(): array
    {
        return array_merge(...$this->keys);
    }

    /**
     * @return list<TValue>
     */
    public function getValues(): array
    {
        return array_merge(...$this->values);
    }

    /**
     * Checks whether another table has the same keys, in the same order, and the same values.
     *
     * @template TOtherKey
     * @template TOtherValue
     *
     * @param self<TOtherKey, TOtherValue> $other
     */
    public function equals(self $other): bool
    {
        if ($this->count !== $other->count) {
            return false;
        }
        $otherKeys = $other->getKeys();
        foreach ($this->getKeys() as $i => $key) {
            // @phpstan-ignore argument.type (they may have other types, and then they are different)
            if ($key !== $otherKeys[$i] && 0 !== $this->compare($key, $otherKeys[$i])) {
                return false;
            }
        }

        return Comparison::areListsEqual($this->getValues(), $other->getValues());
    }

    /**
     * Sorts the keys and keeps their indexes.
     *
     * @param array<int, TKey> $keys
     *
     * @return bool Whether two keys are equal only if they are identical
     */
    private function sort(array &$keys): bool
    {
        if (null !== $this->compare) {
            uasort($keys, $this->compare);

            return false;
        }

        $integers = $strings = 0;
        foreach ($keys as $key) {
            if (is_int($key)) {
                $integers++;
            } elseif (is_string($key)) {
                $strings++;
            }
        }
        // the functions of PHP give the same order as Order, unless there are strings and other types
        $count = count($keys);
        if ($strings === $count) {
            // @phpstan-ignore argument.type (they are strings)
            asort($keys, SORT_STRING);
        } elseif (0 === $strings) {
            asort($keys);
        } else {
            uasort($keys, Order::compare(...));
        }

        return $strings === $count || $integers === $count;
    }

    /**
     * @param list<TKey>   $keys
     * @param list<TValue> $values
     */
    private function fill(array $keys, array $values): void
    {
        $this->count = count($keys);
        $this->keys = array_chunk($keys, intdiv(self::BLOCK_SIZE, 2) + 1);
        $this->values = array_chunk($values, intdiv(self::BLOCK_SIZE, 2) + 1);
    }

    /**
     * @param TKey $a
     * @param TKey $b
     */
    public function compare(mixed $a, mixed $b): int
    {
        return null === $this->compare ? Order::compare($a, $b) : ($this->compare)($a, $b);
    }

    /**
     * Gets the block and the position of a key, or where it should be added, and whether it exists.
     *
     * @param TKey $key
     *
     * @return array{int<0, max>, int<0, max>, bool}
     */
    private function search(mixed $key): array
    {
        if ([] === $this->keys) {
            return [0, 0, false];
        }

        // calling a method for each comparison would be slower
        $compare = $this->compare;
        $isString = is_string($key);

        // last block that starts with the key, or with one that goes before it
        $block = 0;
        $high = count($this->keys) - 1;
        while ($block < $high) {
            $middle = ($block + $high + 1) >> 1;
            $current = $this->keys[$middle][0];
            $result = null !== $compare ? $compare($current, $key) : ($isString && is_string($current) ? strcmp($current, $key) : $current <=> $key);
            if ($result <= 0) {
                $block = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        $keys = $this->keys[$block];
        $low = 0;
        $high = count($keys);
        while ($low < $high) {
            $middle = ($low + $high) >> 1;
            $current = $keys[$middle];
            $result = null !== $compare ? $compare($current, $key) : ($isString && is_string($current) ? strcmp($current, $key) : $current <=> $key);
            if (0 === $result) {
                return [max(0, $block), max(0, $middle), true];
            }
            if ($result < 0) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        return [max(0, $block), max(0, $low), false];
    }
}

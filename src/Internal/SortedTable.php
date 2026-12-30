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
     *
     * @return self<TKey, TValue>
     */
    public function range(?array $from, ?array $to): self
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
            $end += $found ? 1 : 0;
        }

        for ($block = $firstBlock; $block <= $lastBlock; $block++) {
            $offset = $block === $firstBlock ? $start : 0;
            $length = ($block === $lastBlock ? $end : count($this->keys[$block])) - $offset;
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
     * Goes over the keys that start in a position.
     *
     * @param TKey $key
     *
     * @return \Generator<int, array{TKey, TValue}>
     */
    public function iterateFrom(mixed $key): \Generator
    {
        [$block, $index] = $this->search($key);
        for ($blocks = count($this->keys); $block < $blocks; $block++, $index = 0) {
            for ($size = count($this->keys[$block]); $index < $size; $index++) {
                yield [$this->keys[$block][$index], $this->values[$block][$index]];
            }
        }
    }

    /**
     * @param TKey $a
     * @param TKey $b
     */
    private function compare(mixed $a, mixed $b): int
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

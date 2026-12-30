<?php

declare(strict_types=1);

namespace Idatha;

use Idatha\Internal\Comparison;
use Idatha\Internal\Hasher;
use Idatha\Internal\Order;

/**
 * Intervals, such as bookings, that can be searched by the points that they include.
 *
 * The end of an interval is not included: one from 10 to 11 and another one from 11 to 12 do not overlap.
 *
 * @template TPoint
 * @template TValue
 *
 * @implements Collection<int, Interval<TPoint, TValue>>
 */
final class IntervalTree implements Collection
{
    /**
     * Intervals sorted by their start. Those with the same start are in order of arrival.
     *
     * It is also a balanced tree: the root of each part of the list is in the middle.
     *
     * @var list<Interval<TPoint, TValue>>
     */
    private array $sorted = [];

    /**
     * Highest end of the part of the list whose root is in each position.
     *
     * @var array<int, TPoint>
     */
    private array $ends = [];

    /**
     * Last intervals, in order of arrival. The searches go over all of them, until it is worth sorting them.
     *
     * @var list<Interval<TPoint, TValue>>
     */
    private array $pending = [];

    /**
     * Number of pending intervals that the searches have gone over since the last time they were sorted.
     */
    private int $visited = 0;

    /**
     * @var (\Closure(TPoint, TPoint): int)|null
     */
    private ?\Closure $compare;

    /**
     * @param iterable<Interval<TPoint, TValue>>   $intervals
     * @param (callable(TPoint, TPoint): int)|null $compare   Compares two points. By default, as the sorted structures do
     */
    public function __construct(iterable $intervals = [], ?callable $compare = null)
    {
        $this->compare = null === $compare ? null : $compare(...);
        foreach ($intervals as $interval) {
            $this->add($interval->from, $interval->to, $interval->value);
        }
    }

    /**
     * @param TPoint $from
     * @param TPoint $to    It is not included, and must be after the start
     * @param TValue $value
     *
     * @throws \InvalidArgumentException
     *
     * @phpstan-impure
     */
    public function add(mixed $from, mixed $to, mixed $value): static
    {
        $this->checkOrder($from, $to);
        $this->pending[] = new Interval($from, $to, $value);

        return $this;
    }

    /**
     * Removes the intervals with these ends and this value, if there are any. It goes over all the intervals.
     *
     * @param TPoint $from
     * @param TPoint $to
     *
     * @phpstan-impure
     */
    public function remove(mixed $from, mixed $to, mixed $value): static
    {
        $keep = fn(Interval $interval): bool => 0 !== $this->compare($interval->from, $from)
            || 0 !== $this->compare($interval->to, $to)
            || !Hasher::equals($interval->value, $value);

        $sorted = array_values(array_filter($this->sorted, $keep));
        $pending = array_values(array_filter($this->pending, $keep));
        if (count($sorted) !== count($this->sorted)) {
            $this->sorted = $sorted;
            $this->ends = [];
            $this->build(0, count($sorted) - 1);
        }
        $this->pending = $pending;

        return $this;
    }

    /**
     * Gets the intervals that include a point, sorted by their start.
     *
     * @param TPoint $point
     *
     * @return Vector<Interval<TPoint, TValue>>
     */
    public function containing(mixed $point): Vector
    {
        return new Vector($this->search($point, $point, true));
    }

    /**
     * Gets the intervals that have any point in common with another one, sorted by their start.
     *
     * @param TPoint $from
     * @param TPoint $to   It is not included, and must be after the start
     *
     * @throws \InvalidArgumentException
     *
     * @return Vector<Interval<TPoint, TValue>>
     */
    public function overlapping(mixed $from, mixed $to): Vector
    {
        $this->checkOrder($from, $to);

        return new Vector($this->search($from, $to, false));
    }

    #[\Override]
    public function count(): int
    {
        return count($this->sorted) + count($this->pending);
    }

    /**
     * Checks whether the other tree has the same intervals. Those with the same points must have been added in the same order.
     */
    #[\Override]
    public function equals(mixed $other): bool
    {
        if (!$other instanceof self || $this->count() !== $other->count()) {
            return false;
        }
        $otherIntervals = $other->toArray();
        foreach ($this->toArray() as $i => $interval) {
            $otherInterval = $otherIntervals[$i];
            if (0 !== $this->compare($interval->from, $otherInterval->from) || 0 !== $this->compare($interval->to, $otherInterval->to)
                || !Comparison::areEqual($interval->value, $otherInterval->value)) {
                return false;
            }
        }

        return true;
    }

    #[\Override]
    public function isEmpty(): bool
    {
        return [] === $this->sorted && [] === $this->pending;
    }

    /**
     * @phpstan-impure
     */
    #[\Override]
    public function clear(): static
    {
        $this->sorted = $this->ends = $this->pending = [];

        return $this;
    }

    /**
     * Gets the intervals, sorted by their start.
     *
     * @return list<Interval<TPoint, TValue>>
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->sort([...$this->sorted, ...$this->pending]);
    }

    /**
     * @return \Iterator<int, Interval<TPoint, TValue>>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->toArray());
    }

    /**
     * @return list<Interval<TPoint, TValue>>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * PHP cannot serialize functions, so it is only possible if the tree does not have its own comparison.
     *
     * @return array{list<Interval<TPoint, TValue>>, (\Closure(TPoint, TPoint): int)|null}
     */
    public function __serialize(): array
    {
        return [$this->toArray(), $this->compare];
    }

    /**
     * @param array{list<Interval<TPoint, TValue>>, (\Closure(TPoint, TPoint): int)|null} $data
     */
    public function __unserialize(array $data): void
    {
        [$this->pending, $this->compare] = $data;
    }

    /**
     * @return list<Interval<TPoint, TValue>>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    /**
     * @param TPoint $a
     * @param TPoint $b
     */
    private function compare(mixed $a, mixed $b): int
    {
        return null === $this->compare ? Order::compare($a, $b) : ($this->compare)($a, $b);
    }

    /**
     * @param TPoint $from
     * @param TPoint $to
     */
    private function checkOrder(mixed $from, mixed $to): void
    {
        if ($this->compare($from, $to) >= 0) {
            throw new \InvalidArgumentException('An interval must end after its start');
        }
    }

    /**
     * @param list<Interval<TPoint, TValue>> $intervals
     *
     * @return list<Interval<TPoint, TValue>>
     */
    private function sort(array $intervals): array
    {
        usort($intervals, fn(Interval $a, Interval $b): int => $this->compare($a->from, $b->from));

        return $intervals;
    }

    /**
     * Calculates the highest end of each part of the list.
     *
     * @return TPoint|null
     */
    private function build(int $low, int $high): mixed
    {
        if ($low > $high) {
            return null;
        }

        $middle = ($low + $high) >> 1;
        $end = $this->sorted[$middle]->to;
        if ($low < $middle) {
            /** @var TPoint $left */
            $left = $this->build($low, $middle - 1);
            $end = $this->compare($left, $end) > 0 ? $left : $end;
        }
        if ($middle < $high) {
            /** @var TPoint $right */
            $right = $this->build($middle + 1, $high);
            $end = $this->compare($right, $end) > 0 ? $right : $end;
        }

        return $this->ends[$middle] = $end;
    }

    /**
     * @param TPoint $from
     * @param TPoint $to
     * @param bool   $includeTo Whether the intervals that start in the end are also valid
     *
     * @return list<Interval<TPoint, TValue>>
     */
    private function search(mixed $from, mixed $to, bool $includeTo): array
    {
        // sorting is slow, so it is only done when the searches have already lost a similar time
        $this->visited += count($this->pending);
        if ($this->visited > 16 + 8 * count($this->sorted)) {
            $this->sorted = $this->toArray();
            $this->pending = $this->ends = [];
            $this->visited = 0;
            $this->build(0, count($this->sorted) - 1);
        }

        $limit = $includeTo ? 0 : -1;
        $found = [];
        $this->collect(0, count($this->sorted) - 1, $from, $to, $limit, $found);
        $sorted = count($found);
        foreach ($this->pending as $interval) {
            if ($this->compare($interval->from, $to) <= $limit && $this->compare($interval->to, $from) > 0) {
                $found[] = $interval;
            }
        }

        return $sorted === count($found) ? $found : $this->sort($found);
    }

    /**
     * @param TPoint                         $from
     * @param TPoint                         $to
     * @param list<Interval<TPoint, TValue>> $found
     */
    private function collect(int $low, int $high, mixed $from, mixed $to, int $limit, array &$found): void
    {
        while ($low <= $high) {
            $middle = ($low + $high) >> 1;
            // all the intervals of this part end before
            if ($this->compare($this->ends[$middle], $from) <= 0) {
                return;
            }

            $this->collect($low, $middle - 1, $from, $to, $limit, $found);
            $interval = $this->sorted[$middle];
            // the following ones start after
            if ($this->compare($interval->from, $to) > $limit) {
                return;
            }
            if ($this->compare($interval->to, $from) > 0) {
                $found[] = $interval;
            }
            $low = $middle + 1;
        }
    }
}

<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\IntervalTree;
use Idatha\PriorityQueue;
use Idatha\SortedMap;
use Idatha\SortedSet;
use Idatha\UniquePriorityQueue;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SortedTest extends TestCase
{
    public function testSet(): void
    {
        $set = new SortedSet([30, 10, 20, 10]);
        $this->assertSame([10, 20, 30], $set->toArray());
        $this->assertSame(10, $set->first());
        $this->assertSame(30, $set->last());
        $this->assertSame([10, 20, null, 30], [$set->before(20), $set->before(25), $set->before(10), $set->before(99)]);
        $this->assertSame([30, 30, null, 10], [$set->after(20), $set->after(25), $set->after(30), $set->after(0)]);
        $this->assertSame([10, 20], $set->between(10, 20)->toArray());
        $this->assertSame([20], $set->between(11, 29)->toArray());
        $this->assertSame([], $set->between(21, 29)->toArray());
        $this->assertSame([], $set->between(30, 10)->toArray());
        $this->assertSame([20, 30], $set->from(20)->toArray());
        $this->assertSame([10, 20], $set->upTo(29)->toArray());

        $this->assertSame([5, 10, 20, 30], $set->union(new SortedSet([5, 10]))->toArray());
        $this->assertSame([10], $set->intersection(new SortedSet([5, 10]))->toArray());
        $this->assertSame([20, 30], $set->difference(new SortedSet([5, 10]))->toArray());
        $this->assertSame([10, 20, 30], $set->toArray());
    }

    public function testPositions(): void
    {
        $set = new SortedSet([30, 10, 20]);
        $this->assertSame([10, 30], [$set->at(0), $set->at(2)]);
        $this->assertSame([1, null], [$set->indexOf(20), $set->indexOf(25)]);
        $this->assertSame([20, 30], $set->slice(1)->toArray());
        $this->assertSame([20], $set->slice(1, 1)->toArray());
        $this->assertSame([], $set->slice(3, 1)->toArray());
        $this->assertSame([], $set->slice(1, 0)->toArray());

        $this->expectException(IndexNotFoundException::class);
        $set->at(3);
    }

    /**
     * With <=>, '10' and '1e1' would be the same value.
     */
    public function testStrings(): void
    {
        $this->assertSame(['10', '1e1', '9', 'a'], new SortedSet(['a', '9', '1e1', '10'])->toArray());
    }

    public function testComparisonIsKept(): void
    {
        $set = new SortedSet([1, 3, 2], static fn(int $a, int $b): int => $b <=> $a);
        $this->assertSame([3, 2, 1], $set->toArray());
        $this->assertSame([3, 2], $set->between(3, 2)->toArray());
        $this->assertSame([5, 3, 1], $set->filter(static fn(int $value): bool => 2 !== $value)->add(5)->toArray());
        $this->assertSame([5, 1], $set->from(1)->add(5)->toArray());
        $this->assertSame([2, 1], $set->clear()->add(1)->add(2)->toArray());

        $map = new SortedMap(['a' => 1, 'B' => 2, 'A' => 3], strcasecmp(...));
        $this->assertSame(['a' => 3, 'B' => 2], $map->toArray());
        $this->assertSame(['a', 'B', 'c'], $map->keys()->add('c')->add('b')->toArray());
        $this->assertSame(3, $map->map(static fn(int $value): int => $value)->get('A'));
    }

    public function testMap(): void
    {
        $map = new SortedMap(['c' => 3, 'a' => 1, 'b' => null]);
        $this->assertSame(['a' => 1, 'b' => null, 'c' => 3], $map->toArray());
        $this->assertSame([1, null, 3], $map->values()->toArray());
        $this->assertSame(['a', 'c'], [$map->firstKey(), $map->lastKey()]);
        $this->assertSame(['a', 'c', null], [$map->keyBefore('b'), $map->keyAfter('bb'), $map->keyAfter('c')]);
        $this->assertSame(['b' => null, 'c' => 3], $map->between('b', 'z')->toArray());
        $this->assertSame(['b' => null, 'c' => 3], $map->from('b')->toArray());
        $this->assertSame(['a' => 1, 'b' => null], $map->upTo('b')->toArray());
        $this->assertTrue($map->has('b'));
        $this->assertNull($map->getOr('b', 5));
        $this->assertSame(5, $map->getOr('z', 5));
        $this->assertSame(['a' => 1, 'c' => 4, 'd' => 5], $map->remove('b')->merge(['d' => 5, 'c' => 4])->toArray());
        $this->assertSame(['c' => 3], $map->filter(static fn(?int $value, string $key): bool => 'c' === $key)->toArray());

        $this->expectException(KeyNotFoundException::class);
        $map->get('z');
    }

    public function testDates(): void
    {
        $map = SortedMap::fromPairs([
            [new \DateTimeImmutable('2026-05-01'), 'May'],
            [new \DateTimeImmutable('2026-01-01'), 'January'],
        ]);
        $this->assertSame('January', $map->get(new \DateTimeImmutable('2026-01-01')));
        $this->assertSame(['May'], $map->from(new \DateTimeImmutable('2026-02-01'))->values()->toArray());
    }

    public function testEmpty(): void
    {
        /** @var SortedSet<int> $set */
        $set = new SortedSet();
        /** @var SortedMap<int, int> $map */
        $map = new SortedMap();
        $this->assertNull($set->before(1));
        $this->assertNull($set->after(1));
        $this->assertSame([], $set->between(1, 2)->toArray());
        foreach ([$set->first(...), $set->last(...), $map->firstKey(...), $map->lastKey(...)] as $callback) {
            try {
                $callback();
                $this->fail('It is empty');
            } catch (EmptyCollectionException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * Serialized data can be manipulated, so the name of a function must not be valid as a comparison.
     *
     * @param class-string $class
     * @param list<mixed>  $data
     */
    #[TestWith([SortedSet::class, [[2, 1], 'max']])]
    #[TestWith([SortedMap::class, [[[2, 1], [1, 1]], 'max']])]
    #[TestWith([IntervalTree::class, [[], 'max']])]
    #[TestWith([PriorityQueue::class, [[[1, 1], [2, 2]], 'max', null]])]
    #[TestWith([PriorityQueue::class, [[[1, 1], [2, 2]], null, 'max']])]
    #[TestWith([UniquePriorityQueue::class, [[[1, 1], [2, 2]], 'max', null]])]
    #[TestWith([UniquePriorityQueue::class, [[[1, 1], [2, 2]], null, 'max']])]
    public function testUnserializeDoesNotAcceptFunctionNames(string $class, array $data): void
    {
        $this->expectException(\TypeError::class);
        unserialize(sprintf('O:%d:"%s":%s', strlen($class), $class, substr(serialize($data), 2)));
    }
}

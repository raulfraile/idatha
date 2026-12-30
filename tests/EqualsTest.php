<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Counter;
use Idatha\Deque;
use Idatha\DisjointSet;
use Idatha\Graph;
use Idatha\Interval;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\MultiMap;
use Idatha\Queue;
use Idatha\Set;
use Idatha\SortedMap;
use Idatha\SortedSet;
use Idatha\Tree;
use Idatha\Vector;
use PHPUnit\Framework\TestCase;

final class EqualsTest extends TestCase
{
    public function testOrder(): void
    {
        $this->assertFalse(new Vector([1, 2])->equals(new Vector([2, 1])));
        $this->assertTrue(new Set([1, 2])->equals(new Set([2, 1])));
        $this->assertTrue(new Map(['a' => 1, 'b' => 2])->equals(new Map(['b' => 2, 'a' => 1])));
        $this->assertTrue(new LruCache(5, ['a' => 1, 'b' => 2])->equals(new LruCache(9, ['b' => 2, 'a' => 1])));
        $this->assertFalse(new Map(['a' => 1, 'b' => 2])->equals(new Map(['a' => 2, 'b' => 1])));
        $this->assertTrue(new SortedSet([2, 1])->equals(new SortedSet([1, 2])));

        // the positions inside are different
        $this->assertTrue(new Queue([0, 1, 2])->equals($this->withoutFirst(new Queue([9, 0, 1, 2]))));
        $this->assertTrue(new Deque([0, 1])->pushFront(5)->equals(new Deque([5, 0, 1])));
    }

    public function testTypes(): void
    {
        $this->assertFalse(new Vector([1])->equals(new Vector(['1'])));
        $this->assertFalse(new Vector([1])->equals(new Vector([1.0])));
        $this->assertFalse(new Set([1])->equals(new Set(['1'])));
        $this->assertFalse(new Vector([1])->equals(new Set([1])));
        $this->assertTrue(new Vector([NAN])->equals(new Vector([NAN])));
        $this->assertTrue(new Map(['a' => null])->equals(new Map(['a' => null])));
        $this->assertFalse(new Map(['a' => null])->equals(new Map(['b' => null])));
    }

    public function testObjects(): void
    {
        $this->assertTrue(new Vector([new UserId(1)])->equals(new Vector([new UserId(1)])));
        $this->assertFalse(new Vector([new UserId(1)])->equals(new Vector([new UserId(2)])));
        $this->assertTrue(new Set([new UserId(1), new UserId(2)])->equals(new Set([new UserId(2), new UserId(1)])));
        $this->assertFalse(new Vector([new \stdClass()])->equals(new Vector([new \stdClass()])));

        // the order of the set decides whether two dates are equal
        $dates = static fn(): SortedSet => new SortedSet([new \DateTimeImmutable('2026-01-02'), new \DateTimeImmutable('2026-01-01')]);
        $this->assertTrue($dates()->equals($dates()));
    }

    public function testStructuresInside(): void
    {
        $create = static fn(int $value): Map => new Map(['a' => new Vector([new Set([1, $value])])]);
        $this->assertTrue($create(2)->equals($create(2)));
        $this->assertFalse($create(2)->equals($create(3)));
        $this->assertTrue(new SortedMap(['a' => new Vector([1])])->equals(new SortedMap(['a' => new Vector([1])])));
    }

    public function testMultiMapAndCounter(): void
    {
        $map = new MultiMap(['a' => [1, 2], 'b' => [3]]);
        $this->assertTrue($map->equals(new MultiMap(['b' => [3], 'a' => [1, 2]])));
        $this->assertFalse($map->equals(new MultiMap(['b' => [3], 'a' => [2, 1]])));
        $this->assertFalse($map->equals(new MultiMap(['a' => [1, 2, 3]])));
        $this->assertTrue(new Counter(['a', 'b', 'a'])->equals(new Counter(['b', 'a', 'a'])));
        $this->assertFalse(new Counter(['a', 'b', 'a'])->equals(new Counter(['a', 'b'])));
    }

    public function testTreeAndGraph(): void
    {
        $tree = new Tree(['a' => 1])->add('b', 2, 'a')->add('c', 3, 'b');
        $this->assertTrue($tree->equals(clone $tree));
        $this->assertFalse($tree->equals((clone $tree)->move('c', 'a')));
        $this->assertFalse($tree->equals((clone $tree)->set('c', 4)));
        $this->assertFalse($tree->equals((clone $tree)->remove('c')));

        $graph = new Graph()->connect('a', 'b')->connect('b', 'c');
        $this->assertTrue($graph->equals(new Graph(['c'])->connect('b', 'c')->connect('a', 'b')));
        $this->assertFalse($graph->equals(new Graph()->connect('a', 'b')->connect('c', 'b')));
        $this->assertFalse($graph->equals((clone $graph)->connect('a', 'c')));
        $this->assertFalse($graph->equals((clone $graph)->add('d')));
    }

    public function testDisjointSet(): void
    {
        $set = new DisjointSet([1, 2, 3, 4])->join(1, 2)->join(3, 4);
        $this->assertTrue($set->equals(new DisjointSet([4, 3, 2, 1])->join(4, 3)->join(2, 1)));
        $this->assertFalse($set->equals(new DisjointSet([1, 2, 3, 4])->join(1, 3)->join(2, 4)));
        $this->assertFalse($set->equals(new DisjointSet([1, 2, 3, 4])->join(1, 2)));
        $this->assertFalse(new DisjointSet([1, 2, 3, 4])->join(1, 2)->equals($set));
        $this->assertFalse($set->equals(new DisjointSet([1, 2, 3, 5])));
    }

    public function testIntervalTree(): void
    {
        $tree = new IntervalTree([new Interval(1, 5, 'a'), new Interval(3, 4, 'b')]);
        $this->assertTrue($tree->equals(new IntervalTree([new Interval(3, 4, 'b'), new Interval(1, 5, 'a')])));
        $this->assertFalse($tree->equals(new IntervalTree([new Interval(1, 5, 'a'), new Interval(3, 5, 'b')])));
        $this->assertFalse($tree->equals(new IntervalTree([new Interval(1, 5, 'a'), new Interval(3, 4, 'c')])));
        $this->assertFalse($tree->equals(new IntervalTree([new Interval(1, 5, 'a')])));
    }

    /**
     * @param Queue<int> $queue
     *
     * @return Queue<int>
     */
    private function withoutFirst(Queue $queue): Queue
    {
        $queue->pop();

        return $queue;
    }
}

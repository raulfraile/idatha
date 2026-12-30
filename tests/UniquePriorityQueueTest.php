<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\UniquePriorityQueue;
use PHPUnit\Framework\TestCase;

final class UniquePriorityQueueTest extends TestCase
{
    public function testChangePriorities(): void
    {
        /** @var UniquePriorityQueue<string, int> $queue */
        $queue = new UniquePriorityQueue();
        $queue->push('a', 1)->push('b', 2)->push('c', 3);
        $this->assertSame(['c', 'b', 'a'], $queue->toArray());

        $queue->push('a', 5)->push('c', 0);
        $this->assertSame(['a', 'b', 'c'], $queue->toArray());
        $this->assertCount(3, $queue);
        $this->assertSame([5, 0], [$queue->peekPriority(), $queue->priorityOf('c')]);
        $this->assertSame(['a', 'b', 'c'], [$queue->pop(), $queue->pop(), $queue->pop()]);
        $this->assertTrue($queue->isEmpty());
    }

    public function testRemove(): void
    {
        $queue = new UniquePriorityQueue([1, 2, 3]);
        $this->assertSame(2, $queue->remove(3)->remove(99)->peek());
        $this->assertFalse($queue->contains(3));
        // the old priority must not come back
        $this->assertSame([2, 3, 1], $queue->push(3, 2)->toArray());
    }

    public function testArrival(): void
    {
        /** @var UniquePriorityQueue<string, int> $queue */
        $queue = new UniquePriorityQueue();
        $queue->push('a', 1)->push('b', 1)->push('c', 1);
        // the same priority does not change anything
        $this->assertSame(['a', 'b', 'c'], $queue->push('a', 1)->toArray());
        $this->assertSame(['b', 'c', 'a'], $queue->push('a', 2)->push('a', 1)->toArray());
    }

    public function testFunctions(): void
    {
        $queue = new UniquePriorityQueue(['three', 'a', 'to'], strlen(...), static fn(int $a, int $b): int => $b <=> $a);
        $this->assertSame(['a', 'to', 'three'], $queue->toArray());
        $this->assertSame(['a', 'three', 'to'], $queue->push('to', 9)->toArray());
    }

    public function testHashable(): void
    {
        /** @var UniquePriorityQueue<UserId, int> $queue */
        $queue = new UniquePriorityQueue();
        $queue->push(new UserId(1), 1)->push(new UserId(2), 2)->push(new UserId(1), 3);
        $this->assertCount(2, $queue);
        $this->assertSame(3, $queue->priorityOf(new UserId(1)));
    }

    public function testErrors(): void
    {
        $queue = new UniquePriorityQueue([1]);
        try {
            $queue->priorityOf(2);
            $this->fail('It does not exist');
        } catch (KeyNotFoundException) {
            $queue->remove(1);
        }
        foreach ([$queue->pop(...), $queue->peek(...), $queue->peekPriority(...)] as $callback) {
            try {
                $callback();
                $this->fail('It is empty');
            } catch (EmptyCollectionException) {
                $this->assertCount(0, $queue);
            }
        }
    }
}

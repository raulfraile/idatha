<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\EmptyCollectionException;
use Idatha\PriorityQueue;
use PHPUnit\Framework\TestCase;

final class PriorityQueueTest extends TestCase
{
    public function testPriorities(): void
    {
        /** @var PriorityQueue<string, int> $queue */
        $queue = new PriorityQueue();
        $queue->push('low', 1)->push('high', 10)->push('low 2', 1)->push('high 2', 10)->push('medium', 5);
        $this->assertSame(['high', 'high 2', 'medium', 'low', 'low 2'], $queue->toArray());
        $this->assertSame('high', $queue->peek());
        $this->assertSame(10, $queue->peekPriority());

        $values = [];
        while (!$queue->isEmpty()) {
            $values[] = $queue->pop();
        }
        $this->assertSame(['high', 'high 2', 'medium', 'low', 'low 2'], $values);

        $this->expectException(EmptyCollectionException::class);
        $queue->pop();
    }

    public function testDefaultPriorities(): void
    {
        $this->assertSame([3, 2, 1], new PriorityQueue([2, 3, 1])->toArray());
        $this->assertSame(['ccc', 'bb', 'a'], new PriorityQueue(['a', 'ccc', 'bb'], strlen(...))->toArray());
        $this->assertSame(['a', 'c'], new PriorityQueue(['c'], strlen(...))->push('a', 5)->toArray());
        // NULL is also a priority
        $this->assertSame([1, 5], new PriorityQueue([1])->push(5, null)->toArray());
    }

    public function testComparison(): void
    {
        $queue = new PriorityQueue([2, 3, 1], compare: static fn(int $a, int $b): int => $b <=> $a);
        $this->assertSame([1, 2, 3], $queue->toArray());
        $this->assertSame(1, $queue->pop());
        $this->assertSame([2, 3], (clone $queue)->toArray());
    }

    /**
     * A failed comparison does not lose the queue forever.
     */
    public function testFailedComparison(): void
    {
        $queue = new PriorityQueue([1], compare: static fn(int $a, int $b): int => 5 === $a || 5 === $b ? throw new \DomainException() : $a <=> $b);
        try {
            $queue->push(5);
            $this->fail('The comparison should fail');
        } catch (\DomainException) {
            $this->assertSame([3, 2], $queue->clear()->push(2)->push(3)->toArray());
        }
    }

    public function testSerializePriorities(): void
    {
        $queue = new PriorityQueue();
        $queue->push('a', 1)->push('b', 2)->push('c', 2);
        $copy = unserialize(serialize($queue));
        $this->assertInstanceOf(PriorityQueue::class, $copy);
        $this->assertSame(2, $copy->peekPriority());
        $this->assertSame(['b', 'c', 'd', 'a'], $copy->push('d', 2)->toArray());
    }
}

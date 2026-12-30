<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Deque;
use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Queue;
use Idatha\Stack;
use PHPUnit\Framework\TestCase;

final class StackAndQueuesTest extends TestCase
{
    public function testStack(): void
    {
        /** @var Stack<int|null> $stack */
        $stack = new Stack([1, 2]);
        $stack->push(null)->push(4);
        $this->assertSame([4, null, 2, 1], $stack->toArray());
        $this->assertSame(4, $stack->peek());
        $this->assertSame(4, $stack->pop());
        $this->assertNull($stack->peek());
        $this->assertNull($stack->pop());
        $this->assertSame([2, 1], $stack->toArray());
    }

    public function testQueue(): void
    {
        /** @var Queue<int|null> $queue */
        $queue = new Queue([1, null]);
        $queue->push(3);
        $this->assertSame(1, $queue->peek());
        $this->assertSame(1, $queue->pop());
        $this->assertNull($queue->peek());
        $this->assertNull($queue->pop());
        $this->assertSame([3, 4], $queue->push(4)->toArray());
    }

    public function testDeque(): void
    {
        /** @var Deque<int|null> $deque */
        $deque = new Deque([2, 3]);
        $deque->pushFront(1)->pushBack(4)->pushFront(null);
        $this->assertSame([null, 1, 2, 3, 4], $deque->toArray());
        $this->assertNull($deque->peekFront());
        $this->assertSame(4, $deque->peekBack());
        $this->assertSame(1, $deque->get(1));
        $this->assertNull($deque->popFront());
        $this->assertSame(4, $deque->popBack());
        $this->assertSame([1, 2, 3], $deque->toArray());

        foreach ([-1, 3] as $index) {
            try {
                $deque->get($index);
                $this->fail('The position does not exist');
            } catch (IndexNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testEmptyStructuresStillWork(): void
    {
        /** @var Stack<int> $stack */
        $stack = new Stack();
        /** @var Queue<int> $queue */
        $queue = new Queue();
        /** @var Deque<int> $deque */
        $deque = new Deque();
        foreach ([$stack->pop(...), $stack->peek(...), $queue->pop(...), $queue->peek(...), $deque->popFront(...), $deque->popBack(...), $deque->peekFront(...), $deque->peekBack(...)] as $callback) {
            try {
                $callback();
                $this->fail('It is empty');
            } catch (EmptyCollectionException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame([1], $stack->push(1)->toArray());
        $this->assertSame([1], $queue->push(1)->toArray());
        $this->assertSame([1], $deque->pushFront(1)->toArray());
    }

    /**
     * The memory must depend on the values that are inside, and not on those that have already gone out.
     */
    public function testRemovedValuesDoNotUseMemory(): void
    {
        $queue = new Queue(range(1, 10));
        $deque = new Deque(range(1, 10));
        $rotate = static function () use ($queue, $deque): int {
            for ($i = 0; $i < 20000; $i++) {
                $queue->push($queue->pop());
                $deque->pushBack($deque->popFront());
            }

            return memory_get_usage();
        };

        $memory = $rotate();
        $this->assertLessThan($memory + 20000, max($rotate(), $rotate(), $rotate()));
        $this->assertSame(range(1, 10), $queue->toArray());
        $this->assertSame(range(1, 10), $deque->toArray());
    }
}

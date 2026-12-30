<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Deque;
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Queue;
use Idatha\Set;
use Idatha\Stack;
use Idatha\Vector;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Compares each structure with a slow and simple version, made with arrays, after thousands of random operations.
 */
final class RandomOperationsTest extends TestCase
{
    private const int OPERATIONS = 4000;

    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function testLists(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var Vector<int> $vector */
        $vector = new Vector();
        /** @var Stack<int> $stack */
        $stack = new Stack();
        /** @var Queue<int> $queue */
        $queue = new Queue();
        /** @var Deque<int> $deque */
        $deque = new Deque();
        /** @var array{vector: list<int>, stack: list<int>, queue: list<int>, deque: list<int>} $lists */
        $lists = ['vector' => [], 'stack' => [], 'queue' => [], 'deque' => []];

        for ($i = 0; $i < self::OPERATIONS; $i++) {
            // periods in which they grow, and periods in which they get empty
            if ($random->getInt(0, 9) < (0 === intdiv($i, 500) % 2 ? 6 : 3)) {
                $position = $random->getInt(0, count($lists['vector']));
                $vector->insert($position, $i);
                array_splice($lists['vector'], $position, 0, [$i]);
                $stack->push($i);
                array_unshift($lists['stack'], $i);
                $queue->push($i);
                $lists['queue'][] = $i;
                if (0 === $random->getInt(0, 1)) {
                    $deque->pushFront($i);
                    array_unshift($lists['deque'], $i);
                } else {
                    $deque->pushBack($i);
                    $lists['deque'][] = $i;
                }
            } elseif ([] !== $lists['queue']) {
                $position = $random->getInt(0, count($lists['vector']) - 1);
                $this->assertSame(array_splice($lists['vector'], $position, 1)[0], $vector->removeAt($position));
                $this->assertSame(array_shift($lists['stack']), $stack->pop());
                $this->assertSame(array_shift($lists['queue']), $queue->pop());
                0 === $random->getInt(0, 1)
                    ? $this->assertSame(array_shift($lists['deque']), $deque->popFront())
                    : $this->assertSame(array_pop($lists['deque']), $deque->popBack());
            }

            $this->assertSame($lists, ['vector' => $vector->toArray(), 'stack' => $stack->toArray(), 'queue' => $queue->toArray(), 'deque' => $deque->toArray()]);
            $this->assertCount(count($lists['queue']), $queue);
            $this->assertCount(count($lists['deque']), $deque);
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function testSetAndMap(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var Set<mixed> $set */
        $set = new Set();
        /** @var Map<mixed, int> $map */
        $map = new Map();
        // compared one by one
        /** @var list<array{mixed, int}> $pairs */
        $pairs = [];

        for ($i = 0; $i < self::OPERATIONS; $i++) {
            $number = $random->getInt(0, 12);
            $key = match ($random->getInt(0, 4)) {
                0 => $number,
                1 => (string) $number,
                2 => (float) $number,
                3 => [$number],
                // with only three hashes, there are many collisions
                default => new UserId($number, $number % 3),
            };
            $position = null;
            foreach ($pairs as $j => [$current]) {
                if ($current instanceof UserId ? $current->equals($key) : $current === $key) {
                    $position = $j;
                }
            }

            $this->assertSame(null !== $position, $set->contains($key));
            $this->assertSame(null === $position ? 'missing' : $pairs[$position][1], $map->getOr($key, 'missing'));

            if ($random->getInt(0, 9) < 6) {
                $set->add($key);
                $map->set($key, $i);
                null === $position ? $pairs[] = [$key, $i] : $pairs[$position][1] = $i;
            } else {
                $set->remove($key);
                $map->remove($key);
                if (null !== $position) {
                    array_splice($pairs, $position, 1);
                }
            }

            $this->assertSame(array_column($pairs, 0), $set->toArray());
            $this->assertSame($pairs, $map->toPairs());
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function testPriorityQueue(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var PriorityQueue<int, int> $queue */
        $queue = new PriorityQueue();
        /** @var list<array{int, int}> $entries */
        $entries = [];

        for ($i = 0; $i < self::OPERATIONS; $i++) {
            if ($random->getInt(0, 9) < (0 === intdiv($i, 500) % 2 ? 6 : 3)) {
                $priority = $random->getInt(0, 20);
                $queue->push($i, $priority);
                $entries[] = [$priority, $i];
                // sort() is stable, so the order of arrival is kept
                usort($entries, static fn(array $a, array $b): int => $b[0] <=> $a[0]);
            } elseif ([] !== $entries) {
                $this->assertSame($entries[0][0], $queue->peekPriority());
                $this->assertSame(array_shift($entries)[1], $queue->pop());
            }

            $this->assertCount(count($entries), $queue);
            if (0 === $i % 10) {
                $this->assertSame(array_column($entries, 1), $queue->toArray());
            }
        }
    }
}

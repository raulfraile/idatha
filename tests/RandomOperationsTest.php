<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\BiMap;
use Idatha\Deque;
use Idatha\DisjointSet;
use Idatha\Exception\DuplicateValueException;
use Idatha\Interval;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Queue;
use Idatha\Set;
use Idatha\SortedMap;
use Idatha\SortedSet;
use Idatha\Stack;
use Idatha\Trie;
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

    /**
     * With enough keys to have several blocks.
     */
    #[TestWith([1])]
    #[TestWith([2])]
    public function testSortedSetAndMap(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var SortedSet<int> $set */
        $set = new SortedSet();
        /** @var SortedMap<int, int> $map */
        $map = new SortedMap();
        /** @var array<int, int> $array */
        $array = [];

        for ($i = 0; $i < 12000; $i++) {
            $key = $random->getInt(0, 4000);
            if ($random->getInt(0, 9) < ($i < 7000 ? 8 : 2)) {
                $set->add($key);
                $map->set($key, $i);
                $array[$key] = $i;
            } else {
                $set->remove($key);
                $map->remove($key);
                unset($array[$key]);
            }

            if (0 === $i % 100) {
                ksort($array);
                $keys = array_keys($array);
                $this->assertSame($keys, $set->toArray());
                $this->assertSame($array, $map->toArray());
                $this->assertCount(count($array), $map);

                $from = $random->getInt(-10, 4010);
                $to = $random->getInt(-10, 4010);
                $filter = static fn(callable $callback): array => array_values(array_filter($keys, $callback));
                $this->assertSame($filter(static fn(int $key): bool => $key >= $from && $key <= $to), $set->between($from, $to)->toArray());
                $this->assertCount(count($set->between($from, $to)->toArray()), $set->between($from, $to));
                $before = $filter(static fn(int $key): bool => $key < $from);
                $after = $filter(static fn(int $key): bool => $key > $from);
                $this->assertSame([] === $before ? null : max($before), $set->before($from));
                $this->assertSame([] === $after ? null : min($after), $set->after($from));
                $this->assertSame($array[$from] ?? null, $map->getOr($from, null));
                $this->assertSame(array_filter($array, static fn(int $key): bool => $key >= $from, ARRAY_FILTER_USE_KEY), $map->from($from)->toArray());
            }
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function testLruCacheAndBiMap(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var LruCache<int, int> $cache */
        $cache = new LruCache(8);
        /** @var BiMap<int, int> $map */
        $map = new BiMap();
        /** @var array<int, int> $recent */
        $recent = [];
        /** @var array<int, int> $array */
        $array = [];

        for ($i = 0; $i < self::OPERATIONS; $i++) {
            $key = $random->getInt(0, 14);
            $value = $random->getInt(0, 14);
            $action = $random->getInt(0, 9);

            if ($action < 5) {
                $cache->set($key, $i);
                unset($recent[$key]);
                $recent[$key] = $i;
                $recent = array_slice($recent, -8, null, true);
            } elseif ($action < 8) {
                $this->assertSame($recent[$key] ?? null, $cache->getOr($key, null));
                if (isset($recent[$key])) {
                    $used = $recent[$key];
                    unset($recent[$key]);
                    $recent[$key] = $used;
                }
            } else {
                $cache->remove($key);
                unset($recent[$key]);
            }
            $this->assertSame($recent, $cache->toArray());

            if ($action < 7) {
                $current = array_search($value, $array, true);
                try {
                    $map->set($key, $value);
                    $this->assertTrue(false === $current || $current === $key);
                    $array[$key] = $value;
                } catch (DuplicateValueException) {
                    $this->assertNotFalse($current);
                    $this->assertNotSame($key, $current);
                }
            } elseif ($action < 9) {
                $map->remove($key);
                unset($array[$key]);
            } else {
                $map->removeValue($value);
                $array = array_diff($array, [$value]);
            }
            $this->assertSame($array, $map->toArray());
            $this->assertSame(array_flip($array), $map->inverse()->toArray());
            $this->assertSame(array_search($value, $array, true), $map->getKeyOr($value, false));
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function testTrie(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var Trie<int> $trie */
        $trie = new Trie();
        /** @var array<string, int> $array */
        $array = [];

        for ($i = 0; $i < self::OPERATIONS; $i++) {
            // few letters, one of them with two bytes, so many words start in the same way
            $word = '';
            for ($j = $random->getInt(0, 6); $j > 0; $j--) {
                $word .= ['a', 'b', 'ñ'][$random->getInt(0, 2)];
            }

            $prefixes = array_filter(array_keys($array), static fn(string $key): bool => str_starts_with($word, $key));
            usort($prefixes, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
            $this->assertSame($prefixes[0] ?? null, $trie->longestPrefixOf($word));
            $found = array_filter($array, static fn(string $key): bool => str_starts_with($key, $word), ARRAY_FILTER_USE_KEY);
            ksort($found, SORT_STRING);
            $this->assertSame($found, $trie->startingWith($word)->toArray());
            $this->assertSame(array_slice($found, 0, 2), $trie->startingWith($word, 2)->toArray());
            $this->assertSame([] !== $found, $trie->hasPrefix($word));

            if ($random->getInt(0, 9) < 6) {
                $trie->set($word, $i);
                $array[$word] = $i;
            } else {
                $trie->remove($word);
                unset($array[$word]);
            }
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function testIntervalTree(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var IntervalTree<int, int> $tree */
        $tree = new IntervalTree();
        /** @var list<Interval<int, int>> $intervals */
        $intervals = [];

        for ($i = 0; $i < 2000; $i++) {
            $from = $random->getInt(0, 500);
            $to = $from + $random->getInt(1, 0 === $i % 20 ? 200 : 20);
            if ($random->getInt(0, 9) < 7) {
                $tree->add($from, $to, $i);
                $intervals[] = new Interval($from, $to, $i);
                usort($intervals, static fn(Interval $a, Interval $b): int => $a->from <=> $b->from);
            } elseif ([] !== $intervals) {
                [$removed] = array_splice($intervals, $random->getInt(0, count($intervals) - 1), 1);
                $tree->remove($removed->from, $removed->to, $removed->value);
            }

            /** @param iterable<Interval<int, int>> $found */
            $values = static fn(iterable $found): array => array_column([...$found], 'value');
            $this->assertSame(
                $values(array_filter($intervals, static fn(Interval $interval): bool => $interval->from < $to && $interval->to > $from)),
                $values($tree->overlapping($from, $to)),
            );
            $this->assertSame(
                $values(array_filter($intervals, static fn(Interval $interval): bool => $interval->from <= $from && $interval->to > $from)),
                $values($tree->containing($from)),
            );
            $this->assertCount(count($intervals), $tree);
        }
        $this->assertEquals($intervals, $tree->toArray());
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function testDisjointSet(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var DisjointSet<int> $set */
        $set = new DisjointSet(range(0, 199));
        // number of the group of each value
        $groups = range(0, 199);

        for ($i = 0; $i < 250; $i++) {
            $a = $random->getInt(0, 199);
            $b = $random->getInt(0, 199);
            $this->assertSame($groups[$a] === $groups[$b], $set->areJoined($a, $b));
            $set->join($a, $b);
            $old = $groups[$b];
            $groups = array_map(static fn(int $group): int => $group === $old ? $groups[$a] : $group, $groups);

            $this->assertSame(count(array_unique($groups)), $set->countGroups());
            $this->assertSame(array_keys($groups, $groups[$a], true), $set->groupOf($b)->toArray());
        }
        $this->assertCount($set->countGroups(), $set->groups());
    }
}

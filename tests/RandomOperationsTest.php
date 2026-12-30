<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\BiMap;
use Idatha\Deque;
use Idatha\DisjointSet;
use Idatha\Exception\CycleException;
use Idatha\Exception\DuplicateValueException;
use Idatha\Graph;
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
use Idatha\Tree;
use Idatha\Trie;
use Idatha\UniquePriorityQueue;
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
                $this->assertSame(array_slice($keys, abs($from), 300), $set->slice(abs($from), 300)->toArray());
                $this->assertSame(array_slice($keys, abs($to)), $set->slice(abs($to))->toArray());
                $position = array_search($from, $keys, true);
                $this->assertSame(false === $position ? null : $position, $set->indexOf($from));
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

    #[TestWith([1])]
    #[TestWith([2])]
    public function testTree(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var Tree<int, string> $tree */
        $tree = new Tree();
        // parent of each key, in the order of the children
        /** @var array<int, int|null> $parents */
        $parents = [];
        /** @return list<int> */
        $descendants = static function (int $key) use (&$parents, &$descendants): array {
            /** @var list<int> $result */
            $result = [];
            foreach (array_keys($parents, $key, true) as $child) {
                $result = [...$result, $child, ...$descendants($child)];
            }

            return $result;
        };

        for ($i = 0; $i < 1500; $i++) {
            $keys = array_keys($parents);
            $key = [] === $keys ? null : $keys[$random->getInt(0, count($keys) - 1)];
            $action = $random->getInt(0, 9);
            if ($action < 6 || null === $key) {
                $parent = 0 === $action ? null : $key;
                $tree->add($i, 'v'.$i, $parent);
                $parents[$i] = $parent;
            } elseif ($action < 9) {
                $parent = 8 === $action ? null : $keys[$random->getInt(0, count($keys) - 1)];
                try {
                    $tree->move($key, $parent);
                    $this->assertNotContains($parent, [$key, ...$descendants($key)]);
                    unset($parents[$key]);
                    $parents[$key] = $parent;
                } catch (CycleException) {
                    $this->assertContains($parent, [$key, ...$descendants($key)]);
                }
            } else {
                $removed = [$key, ...$descendants($key)];
                $tree->remove($key);
                $parents = array_filter($parents, static fn(int $current): bool => !in_array($current, $removed, true), ARRAY_FILTER_USE_KEY);
            }

            $this->assertCount(count($parents), $tree);
            if (0 === $i % 20) {
                $expected = [];
                foreach (array_keys($parents, null, true) as $root) {
                    $expected = [...$expected, $root, ...$descendants($root)];
                }
                $this->assertSame($expected, array_keys($tree->toArray()));
                foreach ($parents as $current => $parent) {
                    $this->assertSame($parent, $tree->parentOf($current));
                    $this->assertSame($descendants($current), $tree->descendantsOf($current)->keys()->toArray());
                    $this->assertSame($tree->depthOf($current) + 1, $tree->pathTo($current)->count());
                }
            }
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function testGraph(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        for ($i = 0; $i < 300; $i++) {
            /** @var Graph<int> $graph */
            $graph = new Graph(range(0, 7));
            // number of steps between each two values
            $steps = array_fill(0, 8, array_fill(0, 8, INF));
            $connections = [];
            for ($j = $random->getInt(0, 14); $j > 0; $j--) {
                $from = $random->getInt(0, 7);
                $to = $random->getInt(0, 7);
                $graph->connect($from, $to);
                $connections[$from.'-'.$to] = [$from, $to];
                $steps[$from][$to] = 1;
            }
            for ($k = 0; $k < 8; $k++) {
                for ($from = 0; $from < 8; $from++) {
                    for ($to = 0; $to < 8; $to++) {
                        $steps[$from][$to] = min($steps[$from][$to], $steps[$from][$k] + $steps[$k][$to]);
                    }
                }
            }

            $this->assertEqualsCanonicalizing(array_values($connections), $graph->connections());
            $hasCycle = false;
            for ($from = 0; $from < 8; $from++) {
                $hasCycle = $hasCycle || INF !== $steps[$from][$from];
                for ($to = 0; $to < 8; $to++) {
                    $path = $graph->shortestPath($from, $to)->toArray();
                    $expected = $from === $to ? 0 : $steps[$from][$to];
                    $this->assertSame(INF === $expected ? 0 : (int) $expected + 1, count($path));
                    for ($j = 1; $j < count($path); $j++) {
                        $this->assertTrue($graph->isConnected($path[$j - 1], $path[$j]));
                    }
                }
            }

            $cycle = $graph->findCycle()->toArray();
            $this->assertSame($hasCycle, [] !== $cycle);
            foreach ($cycle as $j => $value) {
                $this->assertTrue($graph->isConnected($value, $cycle[($j + 1) % count($cycle)]));
            }
            if (!$hasCycle) {
                $positions = array_flip($graph->sorted()->toArray());
                $this->assertCount(8, $positions);
                foreach ($connections as [$from, $to]) {
                    $this->assertLessThan($positions[$to], $positions[$from]);
                }
            }
        }
    }

    /**
     * Adding many keys together must be the same as adding them one by one.
     */
    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function testSortedInBulk(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        $types = [
            static fn(int $i): int => $i - 50,
            static fn(int $i): string => (string) $i,
            static fn(int $i): string => 0 === $i % 3 ? $i.'e1' : 'k'.$i,
            static fn(int $i): float|int => 0 === $i % 2 ? $i / 2 : (float) ($i >> 2),
            static fn(int $i): \DateTimeImmutable => new \DateTimeImmutable('2026-01-01')->modify('+'.$i.' days'),
        ];
        $reverse = static fn(mixed $a, mixed $b): int => $b <=> $a;
        // some keys are equal, but different
        $lengths = static fn(mixed $a, mixed $b): int => strlen(serialize($a)) <=> strlen(serialize($b));
        foreach ($types as $type) {
            foreach ([null, $reverse, $lengths] as $compare) {
                /** @var SortedMap<mixed, int> $bulk */
                $bulk = new SortedMap([], $compare);
                /** @var SortedMap<mixed, int> $single */
                $single = new SortedMap([], $compare);
                /** @var SortedSet<mixed> $bulkSet */
                $bulkSet = new SortedSet([], $compare);
                /** @var SortedSet<mixed> $singleSet */
                $singleSet = new SortedSet([], $compare);
                foreach ([0, 1, 300, 5, 200, 2, 700] as $size) {
                    $pairs = [];
                    for ($i = 0; $i < $size; $i++) {
                        $pairs[] = [$type($random->getInt(0, 900)), $random->getInt(0, 1000)];
                    }
                    $bulk->setAll((static function () use ($pairs): \Generator {
                        foreach ($pairs as [$key, $value]) {
                            yield $key => $value;
                        }
                    })());
                    $bulkSet->addAll(array_column($pairs, 0));
                    foreach ($pairs as [$key, $value]) {
                        $single->set($key, $value);
                        $singleSet->add($key);
                    }
                    $this->assertSame($single->toPairs(), $bulk->toPairs());
                    $this->assertSame($singleSet->toArray(), $bulkSet->toArray());
                    $this->assertCount(count($single->toPairs()), $bulk);
                    $this->assertTrue($single->equals($bulk));
                    $this->assertSame($singleSet->toArray(), $bulk->keys()->toArray());
                }

                // the results are complete tables
                $filtered = $bulk->filter(static fn(int $value): bool => 0 !== $value % 3);
                $mapped = $bulk->map(static fn(int $value): int => $value * 2);
                $this->assertSame(array_values(array_filter($single->toPairs(), static fn(array $pair): bool => 0 !== $pair[1] % 3)), $filtered->toPairs());
                foreach ($single->toPairs() as [$key, $value]) {
                    $this->assertSame(0 !== $value % 3, $filtered->has($key));
                    $this->assertSame($value * 2, $mapped->get($key));
                    $filtered->set($key, $value);
                    $this->assertTrue($bulkSet->contains($key));
                }
                $this->assertSame($single->toPairs(), $filtered->toPairs());
            }
        }
    }

    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function testUniquePriorityQueue(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        /** @var UniquePriorityQueue<int, int> $queue */
        $queue = new UniquePriorityQueue();
        // [priority, arrival] of each value
        $expected = [];
        for ($i = 0; $i < 6000; $i++) {
            $value = $random->getInt(0, 60);
            $action = $random->getInt(0, 9);
            uasort($expected, static fn(array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
            if ($action < 7) {
                $priority = $random->getInt(0, 20);
                $queue->push($value, $priority);
                if (($expected[$value][0] ?? null) !== $priority) {
                    $expected[$value] = [$priority, $i];
                }
            } elseif ($action < 8) {
                $queue->remove($value);
                unset($expected[$value]);
            } elseif ([] !== $expected) {
                $first = array_key_first($expected);
                $this->assertSame($expected[$first][0], $queue->peekPriority());
                $this->assertSame($first, $queue->peek());
                $this->assertSame($first, $queue->pop());
                unset($expected[$first]);
            }
            $this->assertCount(count($expected), $queue);
            $this->assertSame(isset($expected[$value]), $queue->contains($value));
            if (0 === $i % 50) {
                uasort($expected, static fn(array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
                $this->assertSame(array_keys($expected), $queue->toArray());
                foreach ($expected as $current => [$priority]) {
                    $this->assertSame($priority, $queue->priorityOf($current));
                }
            }
        }
    }

    /**
     * Hashable objects may have the same hash, and mixed types.
     */
    #[TestWith([1])]
    #[TestWith([2])]
    public function testSetOperations(int $seed): void
    {
        $random = new Randomizer(new Mt19937($seed));
        $objects = array_map(static fn(int $i): UserId => new UserId($i, $i % 5), range(0, 30));
        for ($i = 0; $i < 300; $i++) {
            $withObjects = $random->getInt(0, 1);
            $create = static function () use ($random, $withObjects, $objects): array {
                $values = [];
                for ($j = $random->getInt(0, 40); $j > 0; $j--) {
                    $number = $random->getInt(0, 30);
                    $values[] = match ($random->getInt(0, 3 + $withObjects)) {
                        0 => $number,
                        1 => (string) $number,
                        2 => (float) $number,
                        3 => 'k'.$number,
                        // equal, but sometimes another object
                        default => 0 === $number % 2 ? $objects[$number] : new UserId($number, $number % 5),
                    };
                }

                return $values;
            };
            $a = new Set($create());
            $b = new Set($create());
            $filter = static fn(bool $exist): array => array_values(array_filter($a->toArray(), static fn(mixed $value): bool => $b->contains($value) === $exist));
            $this->assertSame($filter(true), $a->intersection($b)->toArray());
            $this->assertSame($filter(false), $a->difference($b)->toArray());
            $union = new Set();
            foreach ([...$a->toArray(), ...$b->toArray()] as $value) {
                $union->add($value);
            }
            $this->assertSame($union->toArray(), $a->union($b)->toArray());
            $this->assertTrue($union->equals($b->union($a)));
            // the results can be changed
            foreach ($b as $value) {
                $this->assertTrue($a->intersection($b)->add($value)->contains($value));
            }
        }
    }
}

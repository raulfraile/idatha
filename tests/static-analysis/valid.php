<?php

declare(strict_types=1);

/**
 * Code of a project that uses the library. PHPStan and Psalm must not find any error, and must know all the types.
 *
 * It is only analysed, never run.
 */

namespace Idatha\Tests\StaticAnalysis;

use Idatha\BiMap;
use Idatha\Collection;
use Idatha\Counter;
use Idatha\Deque;
use Idatha\DisjointSet;
use Idatha\Graph;
use Idatha\Hashable;
use Idatha\Interval;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\MultiMap;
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

use function PHPStan\Testing\assertType;

final readonly class ProductId implements Hashable
{
    public function __construct(public int $id) {}

    #[\Override]
    public function hash(): int
    {
        return $this->id;
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && $other->id === $this->id;
    }
}

/**
 * Empty structures in properties, which get their type from the property.
 */
final class Shop
{
    /** @var Map<ProductId, int> */
    private Map $stock;

    /** @var Set<string> */
    private Set $tags;

    /** @var PriorityQueue<string, int> */
    private PriorityQueue $orders;

    /** @var SortedMap<string, float> */
    private SortedMap $prices;

    /** @var LruCache<string, ProductId> */
    private LruCache $cache;

    /** @var IntervalTree<\DateTimeImmutable, string> */
    private IntervalTree $bookings;

    public function __construct()
    {
        $this->stock = new Map();
        $this->tags = new Set();
        $this->orders = new PriorityQueue();
        $this->prices = new SortedMap();
        $this->cache = new LruCache(100);
        $this->bookings = new IntervalTree();
    }

    public function addProduct(ProductId $id, string $name, float $price): void
    {
        $this->stock->set($id, $this->stock->getOr($id, 0) + 1);
        $this->tags->add($name)->add('new');
        $this->orders->push($name, priority: 5);
        $this->prices->set($name, $price);
        $this->cache->set($name, $id);
    }

    public function book(\DateTimeImmutable $from, \DateTimeImmutable $to, string $name): bool
    {
        if (!$this->bookings->overlapping($from, $to)->isEmpty()) {
            return false;
        }
        $this->bookings->add($from, $to, $name);

        return true;
    }

    /**
     * @return list<string>
     */
    public function processOrders(): array
    {
        $names = [];
        // the analysers must know that the queue changes inside the loop
        while (!$this->orders->isEmpty()) {
            $names[] = $this->orders->pop();
        }

        return $names;
    }

    /**
     * @return Set<string>
     */
    public function getTags(): Set
    {
        return $this->tags;
    }

    public function find(string $name): ?ProductId
    {
        return $this->cache->getOr($name, null);
    }
}

/**
 * A function that accepts any structure.
 *
 * @template T
 *
 * @param Collection<array-key, T> $collection
 *
 * @return list<T>
 */
function getValues(Collection $collection): array
{
    $values = [];
    foreach ($collection as $value) {
        $values[] = $value;
    }

    return $values;
}

/**
 * @param Vector<int>        $vector
 * @param Stack<string>      $stack
 * @param Queue<string>      $queue
 * @param Deque<string>      $deque
 * @param DisjointSet<string> $groups
 */
function checkLists(Vector $vector, Stack $stack, Queue $queue, Deque $deque, DisjointSet $groups): void
{
    $list = $vector->toArray();
    /** @psalm-check-type-exact $list = list<int> */
    assertType('list<int>', $list);

    $dates = $vector->map(static fn(int $value): \DateTime => new \DateTime('@'.$value));
    /** @psalm-check-type-exact $dates = Vector<\DateTime> */
    assertType('Idatha\Vector<DateTime>', $dates);

    $some = $vector->filter(static fn(int $value): bool => $value > 1)->reversed()->sorted(static fn(int $a, int $b): int => $b - $a);
    /** @psalm-check-type-exact $some = Vector<int> */
    assertType('Idatha\Vector<int>', $some);

    $first = $vector[0];
    /** @psalm-check-type-exact $first = int */
    assertType('int', $first);

    $value = $stack->push('a')->pop();
    /** @psalm-check-type-exact $value = string */
    assertType('string', $value);

    $value = $queue->push('a')->peek();
    /** @psalm-check-type-exact $value = string */
    assertType('string', $value);

    $value = $deque->pushFront('a')->popBack();
    /** @psalm-check-type-exact $value = string */
    assertType('string', $value);

    $group = $groups->join('a', 'b')->groupOf('a');
    /** @psalm-check-type-exact $group = Set<string> */
    assertType('Idatha\Set<string>', $group);

    $values = getValues($queue);
    /** @psalm-check-type-exact $values = list<string> */
    assertType('list<string>', $values);
}

/**
 * @param Set<int>       $set
 * @param Set<string>    $names
 * @param SortedSet<int> $sorted
 */
function checkSets(Set $set, Set $names, SortedSet $sorted): void
{
    $union = $set->union($names);
    /** @psalm-check-type-exact $union = Set<int|string> */
    assertType('Idatha\Set<int|string>', $union);

    $both = $set->intersection($names);
    /** @psalm-check-type-exact $both = Set<int> */
    assertType('Idatha\Set<int>', $both);

    $range = $sorted->between(1, 5);
    /** @psalm-check-type-exact $range = SortedSet<int> */
    assertType('Idatha\SortedSet<int>', $range);

    $before = $sorted->before(5);
    /** @psalm-check-type-exact $before = int|null */
    assertType('int|null', $before);
}

/**
 * @param Map<string, \DateTime>       $map
 * @param SortedMap<string, \DateTime> $sorted
 * @param BiMap<string, int>           $biMap
 * @param LruCache<string, int>        $cache
 * @param Trie<int>                    $trie
 */
function checkMaps(Map $map, SortedMap $sorted, BiMap $biMap, LruCache $cache, Trie $trie): void
{
    $value = $map->get('a');
    /** @psalm-check-type-exact $value = \DateTime */
    assertType('DateTime', $value);

    $value = $map->getOr('a', null);
    /** @psalm-check-type-exact $value = \DateTime|null */
    assertType('DateTime|null', $value);

    $value = $map['a'];
    /** @psalm-check-type-exact $value = \DateTime */
    assertType('DateTime', $value);

    foreach ($map as $key => $value) {
        /** @psalm-check-type-exact $key = string */
        assertType('string', $key);
        /** @psalm-check-type-exact $value = \DateTime */
        assertType('DateTime', $value);
    }

    $pairs = $sorted->toPairs();
    /** @psalm-check-type-exact $pairs = list<list{string, \DateTime}> */
    assertType('list<array{string, DateTime}>', $pairs);

    $array = $map->toArray();
    /** @psalm-check-type-exact $array = array<array-key, \DateTime> */
    assertType('array<DateTime>', $array);

    $times = $sorted->map(static fn(\DateTime $date): int => $date->getTimestamp());
    /** @psalm-check-type-exact $times = SortedMap<string, int> */
    assertType('Idatha\SortedMap<string, int>', $times);

    $inverse = $biMap->inverse();
    /** @psalm-check-type-exact $inverse = BiMap<int, string> */
    assertType('Idatha\BiMap<int, string>', $inverse);

    $key = $biMap->getKey(5);
    /** @psalm-check-type-exact $key = string */
    assertType('string', $key);

    $number = $cache->get('a');
    /** @psalm-check-type-exact $number = int */
    assertType('int', $number);

    $found = $trie->startingWith('a', 5);
    /** @psalm-check-type-exact $found = Trie<int> */
    assertType('Idatha\Trie<int>', $found);

    foreach ($trie as $key => $_) {
        /** @psalm-check-type-exact $key = string */
        assertType('string', $key);
    }
}

/**
 * @param PriorityQueue<string, int>               $queue
 * @param IntervalTree<\DateTimeImmutable, string> $bookings
 */
function checkOthers(PriorityQueue $queue, IntervalTree $bookings): void
{
    $priority = $queue->peekPriority();
    /** @psalm-check-type-exact $priority = int */
    assertType('int', $priority);

    $interval = $bookings->containing(new \DateTimeImmutable())->first();
    /** @psalm-check-type-exact $interval = Interval<\DateTimeImmutable, string> */
    assertType('Idatha\Interval<DateTimeImmutable, string>', $interval);

    $name = $interval->value;
    /** @psalm-check-type-exact $name = string */
    assertType('string', $name);
}

/**
 * Types that are known from the values, without any comment.
 *
 * @param list<\DateTime>        $dates
 * @param array<string, float>   $prices
 */
function checkConstructors(array $dates, array $prices): void
{
    $set = new Set($dates);
    /** @psalm-check-type-exact $set = Set<\DateTime> */
    assertType('Idatha\Set<DateTime>', $set);

    $map = new SortedMap($prices, static fn(string $a, string $b): int => strcasecmp($a, $b));
    /** @psalm-check-type-exact $map = SortedMap<string, float> */
    assertType('Idatha\SortedMap<string, float>', $map);

    $cache = new LruCache(10, $prices);
    /** @psalm-check-type-exact $cache = LruCache<string, float> */
    assertType('Idatha\LruCache<string, float>', $cache);

    $queue = new PriorityQueue($dates, static fn(\DateTime $date): int => $date->getTimestamp(), static fn(int $a, int $b): int => $b - $a);
    /** @psalm-check-type-exact $queue = PriorityQueue<\DateTime, int> */
    assertType('Idatha\PriorityQueue<DateTime, int>', $queue);

    // without a function, the type of the priorities is not known
    $queue = new PriorityQueue($prices);
    /** @psalm-check-type-exact $queue = PriorityQueue<float, mixed> */
    assertType('Idatha\PriorityQueue<float, mixed>', $queue);

    $intervals = new IntervalTree(array_map(static fn(float $price): Interval => new Interval($price, $price + 1.0, 'a'), $prices));
    foreach ($intervals as $interval) {
        $from = $interval->from;
        /** @psalm-check-type-exact $from = float */
        assertType('float', $from);
    }
}

/**
 * @param array{id: int, parent_id: int|null, name: string} $row
 * @param list<string>                                      $children
 */
function toHtml(array $row, array $children): string
{
    return $row['name'].implode('', $children);
}

/**
 * @param list<array{id: int, parent_id: int|null, name: string}> $rows
 * @param MultiMap<string, int>                                   $map
 * @param Graph<string>                                           $graph
 * @param Counter<string>                                         $counter
 */
function checkWeb(array $rows, MultiMap $map, Graph $graph, Counter $counter): void
{
    $tree = Tree::fromRows($rows, static fn(array $row): int => $row['id'], static fn(array $row): ?int => $row['parent_id']);
    $name = $tree->get(5)['name'];
    /** @psalm-check-type-exact $name = string */
    assertType('string', $name);

    $parent = $tree->parentOf(5);
    /** @psalm-check-type-exact $parent = int|null */
    assertType('int|null', $parent);

    $html = $tree->toNested(toHtml(...));
    /** @psalm-check-type-exact $html = list<string> */
    assertType('list<string>', $html);

    $names = MultiMap::groupBy($rows, static fn(array $row): string => $row['name'])->keys();
    /** @psalm-check-type-exact $names = Set<string> */
    assertType('Idatha\Set<string>', $names);

    foreach ($map as $key => $values) {
        /** @psalm-check-type-exact $key = string */
        assertType('string', $key);
        /** @psalm-check-type-exact $values = Vector<int> */
        assertType('Idatha\Vector<int>', $values);
    }

    $sorted = $graph->connect('a', 'b')->sorted();
    /** @psalm-check-type-exact $sorted = Vector<string> */
    assertType('Idatha\Vector<string>', $sorted);

    $common = $counter->add('a')->mostCommon(5);
    /** @psalm-check-type-exact $common = Map<string, int<1, max>> */
    assertType('Idatha\Map<string, int<1, max>>', $common);
}

/**
 * Empty structures in properties.
 */
final class Site
{
    /** @var Tree<int, string> */
    public Tree $menu;

    /** @var MultiMap<string, string> */
    public MultiMap $errors;

    /** @var Counter<string> */
    public Counter $visits;

    /** @var Graph<string> */
    public Graph $links;

    /** @var UniquePriorityQueue<string, int> */
    public UniquePriorityQueue $tasks;

    public function __construct()
    {
        $this->menu = new Tree();
        $this->errors = new MultiMap();
        $this->visits = new Counter();
        $this->links = new Graph();
        $this->tasks = new UniquePriorityQueue();
    }

    public function getTaskPriority(string $task): int
    {
        $first = $this->tasks->push($task, 5)->peek();
        /** @psalm-check-type-exact $first = string */
        assertType('string', $first);

        return $this->links->equals(new Graph()) ? 0 : $this->tasks->priorityOf($task);
    }
}

<p align="center">
  <img src="doc/images/logo.svg" width="128" height="128" alt="">
</p>

<h1 align="center">Idatha</h1>

Data structures for PHP, with the same simple API in all of them. It does not need any extension.

It needs PHP 8.4 or later:

```bash
composer require raulfraile/idatha
```

> [!NOTE]
> Until version 1.0, the API may change in a minor version, such as 0.2. The [changelog](CHANGELOG.md) explains the changes.

```php
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Set;

$set = new Set([1, 2]);
$set->add(3)->add(3)->remove(1);
$set->contains(3);                   // true
$set->union(new Set([4]))->toArray(); // [2, 3, 4]

$queue = new PriorityQueue();
$queue->push('can wait', priority: 1);
$queue->push('urgent', priority: 10);
$queue->pop();                       // 'urgent'

$map = new Map();
$map->set(new DateTimeImmutable('2026-01-01'), 'New Year'); // keys of any type
```

## Which one do I need?

| I need... | Use | Documentation |
|---|---|---|
| Values without duplicates, or to know quickly whether a value exists | `Set` | [Basic](doc/basic.md#set) |
| Keys that are objects, or that an array would change, such as `'1'` | `Map` | [Basic](doc/basic.md#map) |
| A list with methods such as `map()` and `filter()` | `Vector` | [Basic](doc/basic.md#vector) |
| The last value first, such as in "undo" | `Stack` | [Basic](doc/basic.md#stack) |
| The first value first, such as in pending tasks | `Queue` | [Basic](doc/basic.md#queue) |
| To add and remove values at both ends | `Deque` | [Basic](doc/basic.md#deque) |
| The most important value first | `PriorityQueue` | [Basic](doc/basic.md#priorityqueue) |
| The same, but the priorities can change | `UniquePriorityQueue` | [Basic](doc/basic.md#uniquepriorityqueue) |
| Values always in order, or ranges of dates or prices | `SortedSet`, `SortedMap` | [Sorted](doc/sorted.md) |
| To search by key and by value | `BiMap` | [Maps](doc/maps.md#bimap) |
| To keep only the last results that were used | `LruCache` | [Maps](doc/maps.md#lrucache) |
| To complete words, or to find a route by its start | `Trie` | [Search](doc/search.md#trie) |
| To know which bookings or ranges overlap | `IntervalTree` | [Search](doc/search.md#intervaltree) |
| To know whether two things are connected | `DisjointSet` | [Search](doc/search.md#disjointset) |
| Categories, menus or comments with a parent | `Tree` | [Web](doc/web.md#tree) |
| To group values, or several values for each key | `MultiMap` | [Web](doc/web.md#multimap) |
| To count, and get the most common values | `Counter` | [Web](doc/web.md#counter) |
| To sort tasks by their dependencies | `Graph` | [Web](doc/web.md#graph) |

**Often, an array is enough.** It is faster for simple operations, and everybody knows it. Use an array for a short list, for
a few keys that are strings, or for data that you only go over once. See the [benchmarks](doc/benchmarks.md).

```php
use Idatha\BiMap;
use Idatha\DisjointSet;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\SortedMap;
use Idatha\Trie;

$prices = new SortedMap(['pear' => 3, 'apple' => 2, 'fig' => 5]);
$prices->between('a', 'g')->toArray(); // ['apple' => 2, 'fig' => 5]

$countries = new BiMap(['es' => 'Spain', 'fr' => 'France']);
$countries->getKey('France');        // 'fr'

$cache = new LruCache(2, ['a' => 1, 'b' => 2]);
$cache->get('a');
$cache->set('c', 3)->toArray();      // ['a' => 1, 'c' => 3]

$words = Trie::fromWords(['car', 'care', 'dog']);
$words->startingWith('ca')->keys()->toArray(); // ['car', 'care']
$words->longestPrefixOf('careful');  // 'care'

$bookings = new IntervalTree();
$bookings->add(10, 12, 'Ana');       // the end is not included
$bookings->overlapping(11, 14)->first()->value; // 'Ana'
$bookings->overlapping(12, 14)->isEmpty(); // true

$network = new DisjointSet();
$network->join('laptop', 'router')->join('router', 'printer');
$network->areJoined('laptop', 'printer'); // true
```

## Rules

- **The same names:** `add()`, `remove()` and `contains()` for values, `set()`, `get()`, `remove()` and `has()` for keys, and
  `push()`, `pop()` and `peek()` for stacks and queues.
- **Changes:** those methods change the object. Others, such as `map()`, `filter()` or `union()`, return a new one.
- **Missing elements:** `get()`, `pop()` and `peek()` throw an exception. `Map::getOr()` returns another value instead.
- **Loops:** `foreach` never removes the elements, and it is safe to change the structure inside the loop.
- **Equality:** values are compared as `===` does, so `1` and `'1'` are different. Two objects are equal only if they are the
  same one, unless they implement [`Idatha\Hashable`](doc/equality.md):

```php
final readonly class UserId implements Idatha\Hashable
{
    public function __construct(private int $id) {}

    public function hash(): int
    {
        return $this->id;
    }

    public function equals(mixed $other): bool
    {
        return $other instanceof self && $other->id === $this->id;
    }
}

$users = new Set([new UserId(1)]);
$users->contains(new UserId(1)); // true
```

## Static analysis

All the classes have generic types, such as `Map<string, int>`, for PHPStan and Psalm. They work at their strictest levels
without any extension or configuration, and the tests of the library check it. See
[more details](doc/static-analysis.md).

The types are known from the values. An empty structure gets its type from the property, or from a comment:

```php
final class Post
{
    /** @var Set<string> */
    private Set $tags;

    public function __construct()
    {
        $this->tags = new Set();
    }
}

/** @var Set<string> $names */
$names = new Set();
```

## Requirements

PHP 8.4 or later.

## License

Idatha is released under the [MIT License](LICENSE).

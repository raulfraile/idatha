<p align="center">
  <img src="doc/images/logo.svg" width="128" height="128" alt="">
</p>

<h1 align="center">Idatha</h1>

Data structures for PHP, with the same simple API in all of them. It does not need any extension.

> [!NOTE]
> Idatha is being written again from scratch, and it does not have any stable version yet.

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

## Structures

| Class | What it is |
|---|---|
| `Vector` | List of values, with positions |
| `Stack` | The last value added is the first one to go out |
| `Queue` | The first value added is the first one to go out |
| `Deque` | Queue with two ends |
| `PriorityQueue` | The value with the highest priority goes out first |
| `Set` | Values without duplicates |
| `Map` | Values with a key of any type |
| `SortedSet`, `SortedMap` | Always in order, with ranges such as `between()`, `from()` and `upTo()` |
| `BiMap` | Map that can also be searched by value |
| `LruCache` | Map with a maximum size, which forgets the key that has not been used for the longest time |
| `Trie` | Map of strings that can be searched by prefix, for example to complete words |
| `IntervalTree` | Intervals, such as bookings, with quick searches of those that overlap |
| `DisjointSet` | Groups of values that can be joined, to know whether two of them are connected |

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
  same one, unless they implement `Idatha\Hashable`:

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
without any extension or configuration, and the tests of the library check it.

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

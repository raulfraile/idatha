# Trie, IntervalTree and DisjointSet

[Back to the README](../README.md)

## Trie

Map of strings that can be searched by prefix. The keys are always in order.

```php
use Idatha\Trie;

$words = Trie::fromWords(['car', 'care', 'cat', 'dog']);
$words->startingWith('car')->keys()->toArray(); // ['car', 'care']
$words->startingWith('ca', limit: 2)->keys()->toArray(); // ['car', 'care']
$words->hasPrefix('do');             // true

$routes = new Trie(['/' => 'home', '/blog/' => 'posts']);
$routes->get($routes->longestPrefixOf('/blog/2026')); // 'posts'
```

It works with UTF-8, but it distinguishes upper and lower case, and accents. To ignore them, use the simplified word as the
key and the original one as the value:

```php
$cities = new Trie(['avila' => 'Ávila', 'aviles' => 'Avilés']);
$cities->startingWith('avil')->values()->toArray(); // ['Ávila', 'Avilés']
```

`n` is the number of keys, and `k` the number of keys of the result.

| Operation | Cost |
|---|---|
| `get()`, `getOr()`, `has()`, `hasPrefix()` | log n |
| `set()`, `remove()` | log n, plus moving up to 128 elements |
| `startingWith()` | log n + k log k |
| `longestPrefixOf()` | log n for each letter, at most |

## IntervalTree

Intervals that can be searched by the points that they include.

```php
use Idatha\IntervalTree;

$bookings = new IntervalTree();
$bookings->add(new DateTimeImmutable('2026-05-01'), new DateTimeImmutable('2026-05-05'), 'Ana');
$bookings->add(new DateTimeImmutable('2026-05-05'), new DateTimeImmutable('2026-05-08'), 'Luis');

$bookings->containing(new DateTimeImmutable('2026-05-05'))->first()->value; // 'Luis'
$bookings->overlapping(new DateTimeImmutable('2026-05-04'), new DateTimeImmutable('2026-05-06'))->count(); // 2
$bookings->overlapping(new DateTimeImmutable('2026-05-08'), new DateTimeImmutable('2026-05-09'))->isEmpty(); // true
```

**The end is not included**, so a booking can start when another one ends. With integers, the interval from 1 to 10, with
both ends, is `add(1, 11, $value)`. The points can be of any type that can be compared, as in the
[sorted structures](sorted.md#order).

The searches return a `Vector` of `Interval`, with the properties `from`, `to` and `value`, sorted by their start.

| Operation | Cost |
|---|---|
| `add()`, `count()` | 1 |
| `containing()`, `overlapping()` | log n + k log n, with k results |
| `remove()` | n |

The first search after adding many intervals is slower, as it has to sort them.

## DisjointSet

Values in groups that can be joined, to know whether two of them are connected, directly or through others. Also known as
union-find.

```php
use Idatha\DisjointSet;

$accounts = new DisjointSet(['Ana', 'Luis', 'Eva']);
$accounts->join('Ana', 'ana@example.com')->join('ana@example.com', 'Luis');
$accounts->areJoined('Ana', 'Luis'); // true
$accounts->areJoined('Ana', 'Eva');  // false
$accounts->groupOf('Luis')->toArray(); // ['Ana', 'Luis', 'ana@example.com']
$accounts->countGroups();            // 2
```

`count()`, `foreach` and `toArray()` use the values. For the groups, see `countGroups()` and `groups()`. It is not possible to
separate a group, or to remove a single value.

| Operation | Cost |
|---|---|
| `add()`, `join()`, `areJoined()`, `contains()`, `count()`, `countGroups()` | Almost 1 |
| `groupOf()`, `groups()` | n |

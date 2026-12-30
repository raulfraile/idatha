# Sorted structures

[Back to the README](../README.md)

They are always in order, whatever the order in which the elements are added. They are useful when there are changes and
searches at the same time. If you only need to sort once, `sort()` is faster.

## SortedSet

```php
use Idatha\SortedSet;

$scores = new SortedSet([30, 10, 20]);
$scores->add(15)->toArray();         // [10, 15, 20, 30]
$scores->first();                    // 10
$scores->last();                     // 30
$scores->between(12, 20)->toArray(); // [15, 20]
$scores->from(20)->toArray();        // [20, 30]
$scores->upTo(14)->toArray();        // [10]

// the value does not need to be in the set
$scores->before(18);                 // 15
$scores->after(18);                  // 20
$scores->after(30);                  // null
```

The ranges include both ends.

It also has positions, for example for a ranking or for pages of results:

```php
$ranking = new SortedSet([[90, 'Ana'], [70, 'Eva'], [85, 'Luis']], fn(array $a, array $b): int => $b <=> $a);
$ranking->indexOf([85, 'Luis']);     // 1
$ranking->at(0);                     // [90, 'Ana']
$ranking->slice(1, 10)->toArray();   // [[85, 'Luis'], [70, 'Eva']]
```

## SortedMap

The same, with a value for each key:

```php
use Idatha\SortedMap;

$rates = SortedMap::fromPairs([
    [new DateTimeImmutable('2026-01-01'), 1.5],
    [new DateTimeImmutable('2026-07-01'), 1.8],
]);

// rate on a date: the last one that had already started
$rates->upTo(new DateTimeImmutable('2026-03-15'))->values()->last(); // 1.5
$rates->firstKey()->format('Y-m-d'); // '2026-01-01'
$rates->keyAfter(new DateTimeImmutable('2026-03-15'))->format('Y-m-d'); // '2026-07-01'
```

## Order

- Numbers, dates and other values are compared as `<=>` does.
- Strings are compared byte by byte, so upper case goes before lower case, and `'10'` before `'9'`. PHP's `<=>` considers
  that `'10'` and `'1e1'` are equal, and one of them would be lost.
- Two elements are equal if the comparison returns 0, so `1` and `1.0` are the same one. `Hashable` is not used.
- All the elements should be of the same type.

Any other order is possible with a function:

```php
$names = new SortedSet(['b', 'A', 'a'], strcasecmp(...));
$names->toArray();                   // ['A', 'b']
```

A structure with its own function cannot be serialized, as PHP does not support it.

## Costs

`n` is the number of elements, and `k` the number of elements of the result.

| Operation | Cost |
|---|---|
| `contains()`, `get()`, `getOr()`, `has()`, `before()`, `after()`, `keyBefore()`, `keyAfter()` | log n |
| `add()`, `set()`, `remove()` | log n, plus moving up to 128 elements |
| `between()`, `from()`, `upTo()` | log n + k |
| `at()`, `indexOf()`, `slice()` | n / 64, at most, + k |
| `first()`, `last()`, `firstKey()`, `lastKey()`, `count()` | 1 |

With more than about 100,000 elements, adding one also has to move the list of blocks sometimes, but it is still fast: see
the [benchmarks](benchmarks.md).

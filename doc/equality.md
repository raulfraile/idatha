# Equality and Hashable

[Back to the README](../README.md)

`Vector`, `UniquePriorityQueue`, `Set`, `Map`, `BiMap`, `LruCache`, `DisjointSet`, `Tree`, `MultiMap`, `Counter` and `Graph`
compare values as `===` does:

```php
use Idatha\Set;

$set = new Set([1, '1', 1.0, true]);
$set->count();                       // 4
```

There is only one difference: `NAN` is equal to itself, so that it can be found.

Two objects are equal only if they are the same one. To compare them by value, their class must implement `Hashable`:

```php
use Idatha\Hashable;

final readonly class Money implements Hashable
{
    public function __construct(public int $amount, public string $currency) {}

    public function hash(): string
    {
        return $this->amount.$this->currency;
    }

    public function equals(mixed $other): bool
    {
        return $other instanceof self && $other->amount === $this->amount && $other->currency === $this->currency;
    }
}

$set = new Set([new Money(5, 'EUR')]);
$set->contains(new Money(5, 'EUR')); // true
$set->contains(new Money(5, 'USD')); // false
```

- Equal objects must have the same hash. Different objects may share it, and everything still works, but the searches are
  slower if many of them do.
- The hash must not change while the object is in a structure. With `readonly` properties, as here, it cannot.
- If an equal object is added again, the first one is kept.
- Objects inside an array, such as `[new Money(5, 'EUR')]`, are always compared by identity.

`SortedSet`, `SortedMap` and the points of `IntervalTree` do not use it: see [their order](sorted.md#order).

## Compare two structures

All the structures have `equals()`, which compares their contents:

```php
use Idatha\Map;
use Idatha\Vector;

new Vector([1, 2])->equals(new Vector([1, 2]));   // true
new Vector([1, 2])->equals(new Vector([2, 1]));   // false
new Set([1, 2])->equals(new Set([2, 1]));         // true
new Vector([1, 2])->equals(new Vector(['1', 2])); // false

// also with other structures inside
new Map(['a' => new Vector([1])])->equals(new Map(['a' => new Vector([1])])); // true
```

- Both must be of the same class. The order matters in vectors, stacks, queues and trees, but not in sets and maps.
- The sorted structures use their own comparison for the keys.
- `PriorityQueue` compares the values and their order, but not the priorities.
- Do not use `==`: it compares how the data is stored, so two equal structures may be different. For the same reason, in
  PHPUnit use `assertTrue($a->equals($b))` and not `assertEquals()`.
- As a value of a `Set`, or a key of a `Map`, a structure is only equal to itself, because its contents may change.

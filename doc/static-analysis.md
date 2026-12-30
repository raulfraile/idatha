# Static analysis

[Back to the README](../README.md)

The library works with PHPStan and Psalm at their strictest levels, without any extension or configuration.

## Types

| Class | Type |
|---|---|
| `Vector`, `Stack`, `Queue`, `Deque`, `Set`, `SortedSet`, `DisjointSet`, `Counter`, `Graph` | `Set<int>` |
| `Map`, `SortedMap`, `BiMap`, `LruCache`, `Tree` | `Map<string, User>` |
| `MultiMap` | `MultiMap<string, Error>`, with the type of each value |
| `Trie` | `Trie<User>`, as the keys are always strings |
| `PriorityQueue`, `UniquePriorityQueue` | `PriorityQueue<Task, int>`, with the type of the priorities |
| `IntervalTree` | `IntervalTree<DateTimeImmutable, Booking>` |

A function that only reads can accept any structure with the interface `Collection<TKey, TValue>`.

## Empty structures

`new Set()` does not say what it will have. In a property or a parameter with a type, nothing else is needed. In a local
variable, write it in a comment. Otherwise, PHPStan considers that it is always empty, and may say that the code after
`pop()` or `get()` is never run:

```php
use Idatha\Stack;

/** @var Stack<string> $stack */
$stack = new Stack();
$stack->push('a')->pop();            // 'a'
```

## Other details

- `Set<int>` is not accepted where `Set<int|string>` is expected, as a string could be added to it. Use `Collection` if the
  function only reads.
- `union()` of a `Set<int>` and a `Set<string>` is a `Set<int|string>`.
- The analysers know which methods change a structure, so two calls to `pop()` or `isEmpty()` can have different results.
- The exceptions are declared with `@throws`.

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

All the classes have generic types for PHPStan, such as `Map<string, int>`. For an empty structure, write its type:

```php
/** @var Set<string> $names */
$names = new Set();
```

## Requirements

PHP 8.4 or later.

## License

Idatha is released under the [MIT License](LICENSE).

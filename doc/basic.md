# Basic structures

[Back to the README](../README.md)

`n` is the number of elements. The costs of adding are the average, as PHP sometimes has to make the array bigger.

## Vector

List of values, with positions from 0.

```php
use Idatha\Vector;

$vector = new Vector(['b', 'c']);
$vector->add('d')->insert(0, 'a');
$vector->get(1);                     // 'b'
$vector[1];                          // 'b'
$vector->first();                    // 'a'
$vector->indexOf('d');               // 3
$vector->reversed()->toArray();      // ['d', 'c', 'b', 'a']
$vector->get(10);                    // throws IndexNotFoundException
```

`map()`, `filter()`, `sorted()`, `reversed()`, `slice()` and `concat()` return a new vector. The positions are always
consecutive, unlike in an array after `unset()` or `array_filter()`.

| Operation | Cost |
|---|---|
| `add()`, `get()`, `set()`, `first()`, `last()`, `count()` | 1 |
| `insert()`, `remove()`, `removeAt()`, `contains()`, `indexOf()` | n |
| `sorted()` | n log n |

## Stack

The last value added is the first one to go out.

```php
use Idatha\Stack;

$stack = new Stack(['first']);
$stack->push('last');
$stack->peek();                      // 'last'
$stack->pop();                       // 'last'
$stack->pop();                       // 'first'
$stack->pop();                       // throws EmptyCollectionException
```

`foreach` and `toArray()` go from the top, in the order in which the values would go out, and do not remove them.

| Operation | Cost |
|---|---|
| `push()`, `pop()`, `peek()`, `count()` | 1 |

## Queue

The first value added is the first one to go out.

```php
use Idatha\Queue;

$queue = new Queue(['first']);
$queue->push('last');
$queue->pop();                       // 'first'
$queue->peek();                      // 'last'
```

| Operation | Cost |
|---|---|
| `push()`, `pop()`, `peek()`, `count()` | 1 |

## Deque

Queue in which values can be added and removed at both ends.

```php
use Idatha\Deque;

$deque = new Deque([2, 3]);
$deque->pushFront(1)->pushBack(4);
$deque->popFront();                  // 1
$deque->popBack();                   // 4
$deque->peekFront();                 // 2
$deque->get(1);                      // 3
```

| Operation | Cost |
|---|---|
| `pushFront()`, `pushBack()`, `popFront()`, `popBack()`, `peekFront()`, `peekBack()`, `get()`, `count()` | 1 |

## PriorityQueue

The value with the highest priority is the first one to go out. With the same priority, the first one that was added, which
`SplPriorityQueue` does not guarantee.

```php
use Idatha\PriorityQueue;

$tasks = new PriorityQueue();
$tasks->push('clean', priority: 1);
$tasks->push('call the doctor', priority: 10);
$tasks->push('pay', priority: 10);
$tasks->peekPriority();              // 10
$tasks->toArray();                   // ['call the doctor', 'pay', 'clean']
```

The priority can be calculated from the value, and compared in another way. For example, to get the shortest words first:

```php
$words = new PriorityQueue(['three', 'a', 'to'], priority: strlen(...), compare: fn(int $a, int $b): int => $b <=> $a);
$words->pop();                       // 'a'
```

If your comparison throws an exception, the queue cannot be used again until you call `clear()`. A queue with its own
functions cannot be serialized, as PHP does not support it.

| Operation | Cost |
|---|---|
| `peek()`, `peekPriority()`, `count()` | 1 |
| `push()`, `pop()` | log n |
| `foreach`, `toArray()` | n log n |

## UniquePriorityQueue

A `PriorityQueue` without duplicates, in which the priorities can be changed. If the value already exists, `push()` only
changes its priority:

```php
use Idatha\UniquePriorityQueue;

$patients = new UniquePriorityQueue();
$patients->push('Ana', priority: 1)->push('Luis', priority: 5)->push('Eva', priority: 3);
$patients->push('Ana', priority: 9)->remove('Luis');
$patients->toArray();                // ['Ana', 'Eva']
$patients->priorityOf('Eva');        // 3
```

With a new priority, a value goes after the others that have the same one. If the priority does not change, it keeps its
place. The constructor accepts the same functions as `PriorityQueue`, which is faster and uses less memory if you do not need
any of this.

| Operation | Cost |
|---|---|
| `peek()`, `peekPriority()`, `priorityOf()`, `contains()`, `count()` | 1 |
| `push()`, `pop()`, `remove()` | log n, on average |
| `foreach`, `toArray()` | n log n |

## Set

Values without duplicates, in the order in which they were added.

```php
use Idatha\Set;

$set = new Set(['b', 'a', 'b']);
$set->toArray();                     // ['b', 'a']
$set->contains('a');                 // true

$other = new Set(['a', 'c']);
$set->union($other)->toArray();      // ['b', 'a', 'c']
$set->intersection($other)->toArray(); // ['a']
$set->difference($other)->toArray(); // ['b']
$set->symmetricDifference($other)->toArray(); // ['b', 'c']
$set->isSubsetOf($other);            // false
$set->equals(new Set(['a', 'b']));   // true
```

| Operation | Cost |
|---|---|
| `add()`, `remove()`, `contains()`, `count()` | 1 |
| `union()`, `intersection()`, `difference()`, `isSubsetOf()`, `equals()` | n |

## Map

Values with a key of any type, in the order in which the keys were added.

```php
use Idatha\Map;

$map = new Map(['a' => 1]);
$map->set('b', null);
$map->get('b');                      // null
$map->has('b');                      // true
$map->getOr('c', 0);                 // 0
$map->get('c');                      // throws KeyNotFoundException
$map->merge(['a' => 5])->toArray();  // ['a' => 5, 'b' => null]
```

PHP converts the keys of an array such as `['1' => 'a']` to integers before the map receives them. To avoid it, or to use
keys that an array does not accept, create the map from pairs:

```php
$map = Map::fromPairs([['1', 'string'], [1, 'integer'], [1.5, 'float']]);
$map->get('1');                      // 'string'
$map->get(1);                        // 'integer'
$map->toArray();                     // throws KeyConversionException
$map->toPairs();                     // [['1', 'string'], [1, 'integer'], [1.5, 'float']]
```

| Operation | Cost |
|---|---|
| `set()`, `get()`, `getOr()`, `has()`, `remove()`, `count()` | 1 |
| `keys()`, `values()`, `map()`, `filter()`, `merge()` | n |

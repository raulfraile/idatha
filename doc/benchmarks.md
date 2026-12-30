# Benchmarks

[Back to the README](../README.md)

Time of each operation, with structures of three sizes. For simple operations, arrays and the structures of PHP are faster:
calling a method of a class written in PHP already takes longer.

What Idatha gives is an API without surprises, and operations that are still fast with many elements.

- Measured with PHP 8.5.14, without JIT, in a computer that is several years old. Yours is probably faster, but the differences
  should be similar.
- php-ds is version 2.0 in plain PHP. It also has an extension, which is not measured here and should be much faster.
- "-" means that it takes too long to create the structure.

Run them with `php -d memory_limit=2G benchmarks/run.php`, or only some of them with `benchmarks/run.php Set`.

### Search a value: `Set::contains()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array, with the values as keys | 24 ns | 24 ns | 33 ns |
| **`Idatha\Set`** | 63 ns | 61 ns | 64 ns |
| `Ds\Set` | 2.6 µs | 243 µs | - |
| `in_array()` | 121 ns | 8.1 µs | 440 µs |

### Read a key: `Map::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 71 ns | 96 ns | 309 ns |
| **`Idatha\Map`** | 177 ns | 196 ns | 272 ns |
| `Ds\Map` | 2.9 µs | 267 µs | - |

### Read a position: `Vector::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 23 ns | 24 ns | 33 ns |
| **`Idatha\Vector`** | 51 ns | 50 ns | 63 ns |
| `Ds\Seq` | 83 ns | 85 ns | 93 ns |

### Add and remove: `Stack::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 30 ns | 30 ns | 30 ns |
| `SplStack` | 55 ns | 55 ns | 55 ns |
| **`Idatha\Stack`** | 98 ns | 98 ns | 98 ns |

### Add and remove: `Queue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplQueue` | 55 ns | 55 ns | 57 ns |
| **`Idatha\Queue`** | 141 ns | 142 ns | 156 ns |
| Array, with `array_shift()` | 215 ns | 18 µs | 3.8 ms |

### Add and remove: `Deque::pushFront()` and `popBack()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplDoublyLinkedList` | 54 ns | 54 ns | 56 ns |
| **`Idatha\Deque`** | 151 ns | 152 ns | 314 ns |
| Array, with `array_unshift()` | 471 ns | 49 µs | 11 ms |

### Add and remove: `PriorityQueue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplPriorityQueue`, which does not keep the order of arrival | 77 ns | 135 ns | 377 ns |
| **`Idatha\PriorityQueue`** | 723 ns | 1.1 µs | 3.2 µs |
| `Ds\Heap`, which does not have priorities | 2.5 µs | 4.9 µs | 6.5 µs |

### Add and remove: `SortedSet::add()` and `remove()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Idatha\SortedSet`** | 2.8 µs | 3.4 µs | 4.6 µs |
| Array, with `sort()` after adding | 4.5 µs | 937 µs | 208 ms |

### Create from values without order: `new SortedSet()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array, with `array_unique()` and `sort()` | 8.2 µs | 1.8 ms | 413 ms |
| **`Idatha\SortedSet`** | 15 µs | 2.1 ms | 361 ms |
| `Idatha\SortedSet`, adding them one by one | 123 µs | 20 ms | 3280 ms |

### Change a priority and get the first value: `UniquePriorityQueue::push()` and `peek()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array, going over all of them | 623 ns | 50 µs | 17 ms |
| **`Idatha\UniquePriorityQueue`** | 1.5 µs | 1.7 µs | 2.1 µs |

### Add when it is full: `LruCache::set()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Idatha\LruCache`** | 753 ns | 792 ns | 774 ns |
| Array, with `array_key_first()` and `unset()` | 170 ns | 2 µs | 2.2 µs |

### Get 10 words that start with 3 letters: `Trie::startingWith()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Idatha\Trie`** | 3.1 µs | 7.1 µs | 17 µs |
| Array, with `str_starts_with()` | 6.1 µs | 575 µs | 89 ms |

### Get the intervals of a point: `IntervalTree::containing()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Idatha\IntervalTree`** | 4 µs | 6.4 µs | 9.6 µs |
| Array, going over all of them | 6 µs | 603 µs | 309 ms |

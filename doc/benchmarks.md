# Benchmarks

[Back to the README](../README.md)

Time of each operation, with structures of three sizes. For simple operations, arrays and the structures of PHP are faster:
calling a method of a class written in PHP already takes longer.

What Idatha gives is an API without surprises, and operations that are still fast with many elements.

- Measured with PHP 8.5.14, without JIT, in a computer that is several years old. Yours is probably faster, but the differences
  should be similar.

Run them with `php -d memory_limit=2G benchmarks/run.php`, or only some of them with `benchmarks/run.php Set`.

### Search a value: `Set::contains()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array, with the values as keys | 24 ns | 24 ns | 28 ns |
| **`Set`** | 60 ns | 60 ns | 75 ns |
| `in_array()` | 116 ns | 7.8 µs | 423 µs |

### Read a key: `Map::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 72 ns | 95 ns | 260 ns |
| **`Map`** | 174 ns | 197 ns | 275 ns |

### Read a position: `Vector::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 23 ns | 23 ns | 28 ns |
| **`Vector`** | 49 ns | 49 ns | 63 ns |

### Add and remove: `Stack::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 30 ns | 32 ns | 30 ns |
| `SplStack` | 55 ns | 55 ns | 55 ns |
| **`Stack`** | 99 ns | 98 ns | 98 ns |

### Add and remove: `Queue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplQueue` | 55 ns | 55 ns | 57 ns |
| **`Queue`** | 142 ns | 148 ns | 158 ns |
| Array, with `array_shift()` | 215 ns | 18 µs | 3.7 ms |

### Add and remove: `Deque::pushFront()` and `popBack()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplDoublyLinkedList` | 54 ns | 54 ns | 56 ns |
| **`Deque`** | 154 ns | 154 ns | 308 ns |
| Array, with `array_unshift()` | 489 ns | 46 µs | 11 ms |

### Add and remove: `PriorityQueue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplPriorityQueue`, which does not keep the order of arrival | 77 ns | 134 ns | 377 ns |
| **`PriorityQueue`** | 723 ns | 1.1 µs | 3 µs |

### Add and remove: `SortedSet::add()` and `remove()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`SortedSet`** | 2.8 µs | 3.4 µs | 4.6 µs |
| Array, with `sort()` after adding | 4.3 µs | 909 µs | 206 ms |

### Add when it is full: `LruCache::set()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`LruCache`** | 743 ns | 783 ns | 764 ns |
| Array, with `array_key_first()` and `unset()` | 169 ns | 1.9 µs | 2 µs |

### Get 10 words that start with 3 letters: `Trie::startingWith()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Trie`** | 3 µs | 7 µs | 18 µs |
| Array, with `str_starts_with()` | 6.1 µs | 571 µs | 86 ms |

### Get the intervals of a point: `IntervalTree::containing()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`IntervalTree`** | 3.8 µs | 6.3 µs | 9.7 µs |
| Array, going over all of them | 5.8 µs | 561 µs | 299 ms |

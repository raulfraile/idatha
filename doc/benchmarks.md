# Benchmarks

[Back to the README](../README.md)

Time of each operation, with structures of three sizes. For simple operations, arrays and the structures of PHP are faster:
calling a method of a class written in PHP already takes longer.

What Idatha gives is an API without surprises, and operations that are still fast with many elements.

- Measured with PHP 8.5.14, without JIT, in a computer that is several years old. Yours is probably faster, but the differences
  should be similar.
- php-ds is version 2.0 in plain PHP. It also has an extension, which is not measured here and should be much faster.
- "-" means that it takes too long to create the structure.

Run them with `php -d memory_limit=2G benchmarks/run.php`.

### Search a value: `Set::contains()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array, with the values as keys | 24 ns | 25 ns | 27 ns |
| **`Set`** | 93 ns | 92 ns | 94 ns |
| `Ds\Set` | 2.6 µs | 241 µs | - |
| `in_array()` | 116 ns | 7.8 µs | 461 µs |

### Read a key: `Map::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 71 ns | 97 ns | 177 ns |
| **`Map`** | 192 ns | 238 ns | 562 ns |
| `Ds\Map` | 2.8 µs | 288 µs | - |

### Read a position: `Vector::get()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 23 ns | 23 ns | 31 ns |
| **`Vector`** | 78 ns | 79 ns | 86 ns |
| `Ds\Seq` | 85 ns | 86 ns | 95 ns |

### Add and remove: `Stack::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| Array | 32 ns | 32 ns | 33 ns |
| `SplStack` | 57 ns | 56 ns | 55 ns |
| **`Stack`** | 99 ns | 99 ns | 99 ns |

### Add and remove: `Queue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplQueue` | 55 ns | 54 ns | 60 ns |
| **`Queue`** | 154 ns | 163 ns | 175 ns |
| Array, with `array_shift()` | 217 ns | 18 µs | 3.7 ms |

### Add and remove: `Deque::pushFront()` and `popBack()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplDoublyLinkedList` | 55 ns | 54 ns | 89 ns |
| **`Deque`** | 193 ns | 201 ns | 397 ns |
| Array, with `array_unshift()` | 469 ns | 50 µs | 11 ms |

### Add and remove: `PriorityQueue::push()` and `pop()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| `SplPriorityQueue`, which does not keep the order of arrival | 89 ns | 152 ns | 439 ns |
| **`PriorityQueue`** | 751 ns | 1.1 µs | 4.1 µs |
| `Ds\Heap`, which does not have priorities | 2.5 µs | 4.9 µs | 6.2 µs |

### Add and remove: `SortedSet::add()` and `remove()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`SortedSet`** | 3.7 µs | 6.8 µs | 11 µs |
| Array, with `sort()` after adding | 4.6 µs | 960 µs | 209 ms |

### Add when it is full: `LruCache::set()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`LruCache`** | 1.3 µs | 1 µs | 835 ns |
| Array, with `array_key_first()` and `unset()` | 169 ns | 2.5 µs | 2.4 µs |

### Get 10 words that start with 3 letters: `Trie::startingWith()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`Trie`** | 3.2 µs | 7.1 µs | 17 µs |
| Array, with `str_starts_with()` | 6.2 µs | 571 µs | 83 ms |

### Get the intervals of a point: `IntervalTree::containing()`

| Elements | 100 | 10,000 | 1,000,000 |
|---|---:|---:|---:|
| **`IntervalTree`** | 4.1 µs | 6.9 µs | 10 µs |
| Array, going over all of them | 5.8 µs | 554 µs | 377 ms |

# Changelog

## 0.1.2 - Unreleased

- Fixed: `Counter` had an error of types if a number was bigger than `PHP_INT_MAX`. Now it throws `OverflowException`
- Fixed: `LruCache` used more and more memory with `Hashable` keys that share a hash
- Faster `Vector::indexOf()` and `Vector::contains()`, and `keys()` of all the maps

## 0.1.1 - 2026-12-30

- Security: a manipulated serialized `SortedSet` could call any function of PHP. It only affects applications that use
  `unserialize()` with data from other people, which is never safe

## 0.1.0 - 2026-12-30

- New library, written from scratch for PHP 8.4
- `Vector`, `Stack`, `Queue`, `Deque`, `PriorityQueue`, `Set` and `Map`
- `SortedSet`, `SortedMap`, `BiMap`, `LruCache`, `Trie`, `IntervalTree` and `DisjointSet`
- `Tree`, `MultiMap`, `Counter` and `Graph`
- `UniquePriorityQueue`, a queue whose priorities can be changed
- `equals()` in all the structures
- `Hashable`, to compare objects by value
- Documentation of each structure, with the cost of its operations, and benchmarks
- Generic types for PHPStan and Psalm

# Tree, MultiMap, Counter and Graph

[Back to the README](../README.md)

Structures for common problems of web applications.

## Tree

Values with a parent, such as categories, menus or comments. It can be created from the rows of a database, in any order:

```php
use Idatha\Tree;

$rows = [
    ['id' => 1, 'parent_id' => null, 'name' => 'Computers'],
    ['id' => 2, 'parent_id' => 1, 'name' => 'Laptops'],
    ['id' => 3, 'parent_id' => 1, 'name' => 'Screens'],
    ['id' => 4, 'parent_id' => 2, 'name' => 'Small'],
];
$categories = Tree::fromRows($rows, key: fn(array $row): int => $row['id'], parent: fn(array $row): ?int => $row['parent_id']);

// breadcrumb
$categories->pathTo(4)->map(fn(array $row): string => $row['name'])->values()->toArray(); // ['Computers', 'Laptops', 'Small']

// a category and all the ones inside, for example to search their products
$categories->descendantsOf(1)->keys()->toArray(); // [2, 4, 3]

$categories->childrenOf(1)->keys()->toArray(); // [2, 3]
$categories->parentOf(4);            // 2
$categories->depthOf(4);             // 2
$categories->move(4, 1)->depthOf(4); // 1
$categories->move(1, 4);             // throws CycleException
```

`foreach` goes over each element followed by its children, so it is enough to print a menu, with `depthOf()` for the margins.
To get nested lists, use `toNested()`. The function receives the value, its children already converted, and the key:

```php
$menu = new Tree(['home' => 'Home', 'shop' => 'Shop']);
$menu->add('offers', 'Offers', parent: 'shop');

/** @param list<string> $children */
$toHtml = fn(string $name, array $children): string => '<li>'.$name.([] === $children ? '' : '<ul>'.implode('', $children).'</ul>').'</li>';
implode('', $menu->toNested($toHtml)); // '<li>Home</li><li>Shop<ul><li>Offers</li></ul></li>'
```

This example does not escape the names. If they come from users, use `htmlspecialchars()`.

`d` is the depth of the element, and `k` the number of elements of the result.

| Operation | Cost |
|---|---|
| `add()`, `set()`, `get()`, `getOr()`, `has()`, `parentOf()`, `count()` | 1 |
| `pathTo()`, `depthOf()`, `move()` | d |
| `childrenOf()`, `descendantsOf()`, `roots()`, `remove()` | k |
| `fromRows()`, `foreach`, `toNested()` | n |

## MultiMap

Several values for each key.

```php
use Idatha\MultiMap;

$errors = new MultiMap();
$errors->add('email', 'It is too short')->add('email', 'It is not valid')->add('name', 'It is missing');
$errors->get('email')->first();      // 'It is too short'
$errors->get('age')->isEmpty();      // true
$errors->count();                    // 2
$errors->countValues();              // 3

$byLetter = MultiMap::groupBy(['Ana', 'Luis', 'Alba'], fn(string $name): string => $name[0]);
$byLetter->toArray();                // ['A' => ['Ana', 'Alba'], 'L' => ['Luis']]
```

`get()` returns a `Vector`, which is empty if the key does not exist. It is a copy: to change the values, use the methods of
the map. `foreach` goes over the keys, with the `Vector` of each one.

| Operation | Cost |
|---|---|
| `add()`, `has()`, `remove()`, `count()` | 1 |
| `get()`, `contains()`, `removeValue()` | Number of values of the key |
| `groupBy()`, `values()`, `keys()` | n |
| `countValues()` | Number of keys |

## Counter

Counts how many times each value appears.

```php
use Idatha\Counter;

$tags = new Counter(['php', 'css', 'php', 'html', 'php', 'css']);
$tags->get('php');                   // 3
$tags->get('java');                  // 0
$tags->mostCommon(2)->toArray();     // ['php' => 3, 'css' => 2]
$tags->total();                      // 6
$tags->count();                      // 3

$basket = Counter::fromCounts(['apple' => 2]);
$basket->add('apple', 3)->add('pear')->remove('apple')->toArray(); // ['apple' => 4, 'pear' => 1]
```

A value that goes down to 0 disappears. `count()` counts the different values, and `total()` all of them.

| Operation | Cost |
|---|---|
| `add()`, `remove()`, `set()`, `get()`, `contains()`, `count()` | 1 |
| `total()`, `values()`, `merge()` | n |
| `mostCommon()` | n log n |

## Graph

Values connected by arrows, for example to know in which order to do some tasks:

```php
use Idatha\Graph;

$tasks = new Graph();
$tasks->connect('install', 'test')->connect('install', 'build')->connect('test', 'deploy')->connect('build', 'deploy');
$tasks->sorted()->toArray();         // ['install', 'test', 'build', 'deploy']
$tasks->previousOf('deploy')->toArray(); // ['test', 'build']
$tasks->canReach('install', 'deploy'); // true
$tasks->shortestPath('install', 'deploy')->toArray(); // ['install', 'test', 'deploy']

$tasks->connect('deploy', 'install');
$tasks->findCycle()->count();        // 3
$tasks->sorted();                    // throws CycleException
```

The connections only go in one direction. For both, call `connect()` twice. If you only need to know whether two values are
connected, without directions, [`DisjointSet`](search.md#disjointset) is faster.

`n` is the number of values, and `c` the number of connections.

| Operation | Cost |
|---|---|
| `add()`, `connect()`, `disconnect()`, `isConnected()`, `contains()`, `count()` | 1 |
| `nextOf()`, `previousOf()`, `remove()` | Connections of the value |
| `sorted()`, `findCycle()`, `shortestPath()`, `canReach()`, `connections()` | n + c |

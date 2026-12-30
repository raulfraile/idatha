# BiMap and LruCache

[Back to the README](../README.md)

## BiMap

Map that can also be searched by value, as each value has only one key.

```php
use Idatha\BiMap;

$countries = new BiMap(['es' => 'Spain', 'fr' => 'France']);
$countries->get('es');               // 'Spain'
$countries->getKey('France');        // 'fr'
$countries->getKeyOr('Italy', null); // null
$countries->hasValue('Spain');       // true
$countries->set('sp', 'Spain');      // throws DuplicateValueException
$countries->inverse()->toArray();    // ['Spain' => 'es', 'France' => 'fr']
```

To give a value to another key, remove it first with `removeValue()`. `inverse()` returns a new map, which does not change
with the first one.

| Operation | Cost |
|---|---|
| `set()`, `get()`, `getKey()`, `has()`, `hasValue()`, `remove()`, `removeValue()`, `count()` | 1 |
| `inverse()`, `keys()`, `values()` | n |

## LruCache

Map with a maximum size. When it is full, it forgets the key that has not been used for the longest time. It is useful to
keep results in memory in processes that run for a long time, such as workers, without using more and more memory.

```php
use Idatha\LruCache;

$cache = new LruCache(2);
$cache->set('a', 1)->set('b', 2);
$cache->get('a');                    // 1
$cache->set('c', 3);
$cache->has('b');                    // false
$cache->toArray();                   // ['a' => 1, 'c' => 3]
```

Only `set()`, `get()` and `getOr()` count as a use. `has()`, `foreach` and `toArray()` do not, and the elements go from the
least to the most recently used.

`getOr()` returns NULL both for a missing key and for a NULL value if that is the default. To distinguish them, use `has()`.

| Operation | Cost |
|---|---|
| `set()`, `get()`, `getOr()`, `has()`, `remove()`, `count()` | 1 |

<?php

declare(strict_types=1);

/**
 * Compares the structures with arrays, the structures of PHP and php-ds, and prints the tables of doc/benchmarks.md.
 *
 * Usage: php -d memory_limit=2G benchmarks/run.php [text in the title]
 */

namespace Idatha\Benchmarks;

use Idatha\Deque;
use Idatha\Interval;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Queue;
use Idatha\Set;
use Idatha\SortedSet;
use Idatha\Stack;
use Idatha\Trie;
use Idatha\UniquePriorityQueue;
use Idatha\Vector;

require __DIR__.'/../vendor/autoload.php';

const SIZES = [100, 10_000, 1_000_000];

/**
 * Gets the nanoseconds of each operation: the best of several attempts, to avoid the noise of the computer.
 *
 * @param \Closure(int): void $run Repeats the operation, without changing the size of the structure
 */
function measure(\Closure $run): float
{
    // some structures prepare their data the first time
    $run(1);
    for ($times = 1; ; $times *= 4) {
        $start = hrtime(true);
        $run($times);
        $elapsed = hrtime(true) - $start;
        if ($elapsed > 5_000_000) {
            break;
        }
    }

    $best = $elapsed / $times;
    for ($i = 0; $i < 4 && $elapsed < 200_000_000; $i++) {
        $start = hrtime(true);
        $run($times);
        $best = min($best, (hrtime(true) - $start) / $times);
    }

    return $best;
}

function format(float $nanoseconds): string
{
    return match (true) {
        $nanoseconds < 1000 => sprintf('%d ns', round($nanoseconds)),
        $nanoseconds < 1_000_000 => sprintf('%s µs', round($nanoseconds / 1000, $nanoseconds < 10_000 ? 1 : 0)),
        default => sprintf('%s ms', round($nanoseconds / 1_000_000, $nanoseconds < 10_000_000 ? 1 : 0)),
    };
}

/**
 * Each case receives the number of elements, and returns the function to measure.
 *
 * @var array<string, array<string, \Closure(int): (\Closure(int): void)>> $benchmarks
 */
$benchmarks = [
    'Search a value: `Set::contains()`' => [
        'Array, with the values as keys' => static function (int $n): \Closure {
            $array = array_fill_keys(range(0, $n - 1), true);

            return static function (int $times) use ($array, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    isset($array[$i * 7919 % $n]);
                }
            };
        },
        '**`Idatha\Set`**' => static function (int $n): \Closure {
            $set = new Set(range(0, $n - 1));

            return static function (int $times) use ($set, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $set->contains($i * 7919 % $n);
                }
            };
        },
        '`Ds\Set`' => static function (int $n): \Closure {
            $set = new \Ds\Set(range(0, $n - 1));

            return static function (int $times) use ($set, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $set->contains($i * 7919 % $n);
                }
            };
        },
        '`in_array()`' => static function (int $n): \Closure {
            $array = range(0, $n - 1);

            return static function (int $times) use ($array, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    in_array($i * 7919 % $n, $array, true);
                }
            };
        },
    ],
    'Read a key: `Map::get()`' => [
        'Array' => static function (int $n): \Closure {
            $array = array_combine(array_map(static fn(int $i): string => 'k'.$i, range(0, $n - 1)), range(0, $n - 1));

            return static function (int $times) use ($array, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $array['k'.$i * 7919 % $n];
                }
            };
        },
        '**`Idatha\Map`**' => static function (int $n): \Closure {
            $map = new Map(array_combine(array_map(static fn(int $i): string => 'k'.$i, range(0, $n - 1)), range(0, $n - 1)));

            return static function (int $times) use ($map, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $map->get('k'.$i * 7919 % $n);
                }
            };
        },
        '`Ds\Map`' => static function (int $n): \Closure {
            $map = new \Ds\Map(array_combine(array_map(static fn(int $i): string => 'k'.$i, range(0, $n - 1)), range(0, $n - 1)));

            return static function (int $times) use ($map, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $map->get('k'.$i * 7919 % $n);
                }
            };
        },
    ],
    'Read a position: `Vector::get()`' => [
        'Array' => static function (int $n): \Closure {
            $array = range(0, $n - 1);

            return static function (int $times) use ($array, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $array[$i * 7919 % $n];
                }
            };
        },
        '**`Idatha\Vector`**' => static function (int $n): \Closure {
            $vector = new Vector(range(0, $n - 1));

            return static function (int $times) use ($vector, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $vector->get($i * 7919 % $n);
                }
            };
        },
        '`Ds\Seq`' => static function (int $n): \Closure {
            $seq = new \Ds\Seq(range(0, $n - 1));

            return static function (int $times) use ($seq, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $seq->get($i * 7919 % $n);
                }
            };
        },
    ],
    'Add and remove: `Stack::push()` and `pop()`' => [
        'Array' => static function (int $n): \Closure {
            $array = range(1, $n);

            return static function (int $times) use (&$array): void {
                for ($i = 0; $i < $times; $i++) {
                    $array[] = $i;
                    array_pop($array);
                }
            };
        },
        '`SplStack`' => static function (int $n): \Closure {
            $stack = new \SplStack();
            foreach (range(1, $n) as $i) {
                $stack->push($i);
            }

            return static function (int $times) use ($stack): void {
                for ($i = 0; $i < $times; $i++) {
                    $stack->push($i);
                    $stack->pop();
                }
            };
        },
        '**`Idatha\Stack`**' => static function (int $n): \Closure {
            $stack = new Stack(range(1, $n));

            return static function (int $times) use ($stack): void {
                for ($i = 0; $i < $times; $i++) {
                    $stack->push($i);
                    $stack->pop();
                }
            };
        },
    ],
    'Add and remove: `Queue::push()` and `pop()`' => [
        '`SplQueue`' => static function (int $n): \Closure {
            $queue = new \SplQueue();
            foreach (range(1, $n) as $i) {
                $queue->enqueue($i);
            }

            return static function (int $times) use ($queue): void {
                for ($i = 0; $i < $times; $i++) {
                    $queue->enqueue($i);
                    $queue->dequeue();
                }
            };
        },
        '**`Idatha\Queue`**' => static function (int $n): \Closure {
            $queue = new Queue(range(1, $n));

            return static function (int $times) use ($queue): void {
                for ($i = 0; $i < $times; $i++) {
                    $queue->push($i);
                    $queue->pop();
                }
            };
        },
        'Array, with `array_shift()`' => static function (int $n): \Closure {
            $array = range(1, $n);

            return static function (int $times) use (&$array): void {
                for ($i = 0; $i < $times; $i++) {
                    $array[] = $i;
                    array_shift($array);
                }
            };
        },
    ],
    'Add and remove: `Deque::pushFront()` and `popBack()`' => [
        '`SplDoublyLinkedList`' => static function (int $n): \Closure {
            $list = new \SplDoublyLinkedList();
            foreach (range(1, $n) as $i) {
                $list->push($i);
            }

            return static function (int $times) use ($list): void {
                for ($i = 0; $i < $times; $i++) {
                    $list->unshift($i);
                    $list->pop();
                }
            };
        },
        '**`Idatha\Deque`**' => static function (int $n): \Closure {
            $deque = new Deque(range(1, $n));

            return static function (int $times) use ($deque): void {
                for ($i = 0; $i < $times; $i++) {
                    $deque->pushFront($i);
                    $deque->popBack();
                }
            };
        },
        'Array, with `array_unshift()`' => static function (int $n): \Closure {
            $array = range(1, $n);

            return static function (int $times) use (&$array): void {
                for ($i = 0; $i < $times; $i++) {
                    array_unshift($array, $i);
                    array_pop($array);
                }
            };
        },
    ],
    'Add and remove: `PriorityQueue::push()` and `pop()`' => [
        '`SplPriorityQueue`, which does not keep the order of arrival' => static function (int $n): \Closure {
            $queue = new \SplPriorityQueue();
            for ($i = 0; $i < $n; $i++) {
                $queue->insert($i, $i * 7919 % $n);
            }

            return static function (int $times) use ($queue, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $queue->insert($i, $i * 7919 % $n);
                    $queue->extract();
                }
            };
        },
        '**`Idatha\PriorityQueue`**' => static function (int $n): \Closure {
            /** @var PriorityQueue<int, int> $queue */
            $queue = new PriorityQueue();
            for ($i = 0; $i < $n; $i++) {
                $queue->push($i, $i * 7919 % $n);
            }

            return static function (int $times) use ($queue, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $queue->push($i, $i * 7919 % $n);
                    $queue->pop();
                }
            };
        },
        '`Ds\Heap`, which does not have priorities' => static function (int $n): \Closure {
            $heap = new \Ds\Heap(array_map(static fn(int $i): int => $i * 7919 % $n, range(0, $n - 1)));

            return static function (int $times) use ($heap, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $heap->push($i * 7919 % $n);
                    $heap->pop();
                }
            };
        },
    ],
    'Add and remove: `SortedSet::add()` and `remove()`' => [
        '**`Idatha\SortedSet`**' => static function (int $n): \Closure {
            $set = new SortedSet(range(0, 2 * $n - 2, 2));

            return static function (int $times) use ($set, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $value = 2 * ($i * 7919 % $n) + 1;
                    $set->add($value);
                    $set->remove($value);
                }
            };
        },
        'Array, with `sort()` after adding' => static function (int $n): \Closure {
            $array = range(0, 2 * $n - 2, 2);

            return static function (int $times) use (&$array, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $value = 2 * ($i * 7919 % $n) + 1;
                    $array[] = $value;
                    sort($array);
                    array_splice($array, (int) array_search($value, $array, true), 1);
                }
            };
        },
    ],
    'Create from values without order: `new SortedSet()`' => [
        'Array, with `array_unique()` and `sort()`' => static function (int $n): \Closure {
            $values = array_map(static fn(int $i): int => $i * 7919 % $n, range(0, $n - 1));

            return static function (int $times) use ($values): void {
                for ($i = 0; $i < $times; $i++) {
                    $array = array_unique($values);
                    sort($array);
                }
            };
        },
        '**`Idatha\SortedSet`**' => static function (int $n): \Closure {
            $values = array_map(static fn(int $i): int => $i * 7919 % $n, range(0, $n - 1));

            return static function (int $times) use ($values): void {
                for ($i = 0; $i < $times; $i++) {
                    new SortedSet($values);
                }
            };
        },
        '`Idatha\SortedSet`, adding them one by one' => static function (int $n): \Closure {
            $values = array_map(static fn(int $i): int => $i * 7919 % $n, range(0, $n - 1));

            return static function (int $times) use ($values): void {
                for ($i = 0; $i < $times; $i++) {
                    /** @var SortedSet<int> $set */
                    $set = new SortedSet();
                    foreach ($values as $value) {
                        $set->add($value);
                    }
                }
            };
        },
    ],
    'Change a priority and get the first value: `UniquePriorityQueue::push()` and `peek()`' => [
        'Array, going over all of them' => static function (int $n): \Closure {
            $array = range(0, $n - 1);
            $next = $n;

            return static function (int $times) use ($array, $n, &$next): void {
                for ($i = 0; $i < $times; $i++) {
                    $array[$i * 7919 % $n] = $next++;
                    $first = array_search(max($array), $array, true);
                }
            };
        },
        '**`Idatha\UniquePriorityQueue`**' => static function (int $n): \Closure {
            $queue = new UniquePriorityQueue(range(0, $n - 1));
            // the priority must be always a new one
            $next = $n;

            return static function (int $times) use ($queue, $n, &$next): void {
                for ($i = 0; $i < $times; $i++) {
                    $queue->push($i * 7919 % $n, $next++);
                    $queue->peek();
                }
            };
        },
    ],
    'Add when it is full: `LruCache::set()`' => [
        '**`Idatha\LruCache`**' => static function (int $n): \Closure {
            /** @var LruCache<int, int> $cache */
            $cache = new LruCache(max(1, $n), range(1, $n));
            $next = $n;

            return static function (int $times) use ($cache, &$next): void {
                for ($i = 0; $i < $times; $i++) {
                    $cache->set($next++, $i);
                }
            };
        },
        'Array, with `array_key_first()` and `unset()`' => static function (int $n): \Closure {
            $array = range(1, $n);
            $next = $n;

            return static function (int $times) use (&$array, &$next): void {
                for ($i = 0; $i < $times; $i++) {
                    unset($array[array_key_first($array)]);
                    $array[$next++] = $i;
                }
            };
        },
    ],
    'Get 10 words that start with 3 letters: `Trie::startingWith()`' => [
        '**`Idatha\Trie`**' => static function (int $n): \Closure {
            $words = array_map(static fn(int $i): string => md5((string) $i), range(0, $n - 1));
            $trie = Trie::fromWords($words);

            return static function (int $times) use ($trie, $words, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $trie->startingWith(substr($words[$i * 7919 % $n], 0, 3), 10);
                }
            };
        },
        'Array, with `str_starts_with()`' => static function (int $n): \Closure {
            $words = array_map(static fn(int $i): string => md5((string) $i), range(0, $n - 1));

            return static function (int $times) use ($words, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $prefix = substr($words[$i * 7919 % $n], 0, 3);
                    $found = array_filter($words, static fn(string $word): bool => str_starts_with($word, $prefix));
                }
            };
        },
    ],
    'Get the intervals of a point: `IntervalTree::containing()`' => [
        '**`Idatha\IntervalTree`**' => static function (int $n): \Closure {
            $tree = new IntervalTree(array_map(static fn(int $i): Interval => new Interval($i * 10, $i * 10 + 25, $i), range(0, $n - 1)));

            return static function (int $times) use ($tree, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $tree->containing($i * 7919 % $n * 10);
                }
            };
        },
        'Array, going over all of them' => static function (int $n): \Closure {
            $intervals = array_map(static fn(int $i): array => [$i * 10, $i * 10 + 25], range(0, $n - 1));

            return static function (int $times) use ($intervals, $n): void {
                for ($i = 0; $i < $times; $i++) {
                    $point = $i * 7919 % $n * 10;
                    $found = array_filter($intervals, static fn(array $interval): bool => $interval[0] <= $point && $interval[1] > $point);
                }
            };
        },
    ],
];

printf("PHP %s\n", PHP_VERSION);
foreach ($benchmarks as $title => $cases) {
    if (!str_contains($title, $argv[1] ?? '')) {
        continue;
    }
    printf("\n### %s\n\n| Elements | %s |\n|---%s|\n", $title, implode(' | ', array_map(number_format(...), SIZES)), str_repeat('|---:', count(SIZES)));
    foreach ($cases as $name => $create) {
        printf('| %s |', $name);
        $previous = 0.0;
        foreach (SIZES as $size) {
            // php-ds checks all the elements before adding each one, so creating a big structure would take hours
            if (str_contains($name, 'Ds\\') && $previous * $size > 30_000_000_000) {
                echo ' - |';
                continue;
            }
            $previous = measure($create($size));
            printf(' %s |', format($previous));
        }
        echo "\n";
    }
}

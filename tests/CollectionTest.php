<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\BiMap;
use Idatha\Collection;
use Idatha\Deque;
use Idatha\Exception\IdathaException;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Queue;
use Idatha\Set;
use Idatha\SortedMap;
use Idatha\SortedSet;
use Idatha\Stack;
use Idatha\Trie;
use Idatha\UniquePriorityQueue;
use Idatha\Vector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Rules that all the structures must follow.
 */
final class CollectionTest extends TestCase
{
    /**
     * @return iterable<class-string, array{class-string}>
     */
    public static function getClasses(): iterable
    {
        foreach ([Vector::class, Stack::class, Queue::class, Deque::class, Set::class, Map::class, PriorityQueue::class, UniquePriorityQueue::class, SortedSet::class, SortedMap::class, BiMap::class, LruCache::class, Trie::class] as $class) {
            yield $class => [$class];
        }
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testEmpty(string $class): void
    {
        $collection = self::create($class, []);
        $this->assertTrue($collection->isEmpty());
        $this->assertCount(0, $collection);
        $this->assertSame([], $collection->toArray());
        $this->assertSame([], iterator_to_array($collection));
        $this->assertSame(in_array($class, [Map::class, SortedMap::class, BiMap::class, LruCache::class, Trie::class], true) ? '{}' : '[]', json_encode($collection));
        $this->assertSame([], $this->copy($collection)->toArray());
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testClear(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        $this->assertFalse($collection->isEmpty());
        $this->assertCount(3, $collection);

        $this->assertSame($collection, $collection->clear());
        $this->assertTrue($collection->isEmpty());
        $this->assertCount(0, $collection);
        $this->assertSame([], $collection->toArray());

        self::add($collection, 8);
        $this->assertSame([8], array_values($collection->toArray()));
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testAnyIterable(string $class): void
    {
        $generator = (static function (): \Generator {
            yield 5;
            yield 6;
            yield 7;
        })();

        $expected = self::create($class, [5, 6, 7])->toArray();
        $this->assertSame($expected, self::create($class, $generator)->toArray());
        $this->assertSame($expected, self::create($class, new \ArrayIterator([5, 6, 7]))->toArray());
        $this->assertSame($expected, self::create($class, new Vector([5, 6, 7]))->toArray());
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testClonesAreIndependent(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        $contents = $collection->toArray();

        $clone = clone $collection;
        self::add($clone, 8);
        self::remove($clone);
        self::remove($clone);
        $this->assertCount(2, $clone);
        $this->assertSame($contents, $collection->toArray());

        $clone = clone $collection;
        self::add($collection, 8);
        self::remove($collection);
        $this->assertSame($contents, $clone->toArray());
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testChangesDuringForeach(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        $contents = $collection->toArray();

        $iterator = $collection->getIterator();
        $visited = [];
        foreach ($collection as $key => $value) {
            $this->assertTrue(is_int($key) || is_string($key));
            $visited[$key] = $value;
            self::add($collection, 10 + count($visited));
            self::remove($collection);
            self::remove($collection);
        }
        $this->assertSame($contents, $visited);
        $this->assertCount(0, $collection);

        // the contents are those of the moment in which it was created
        $this->assertSame($contents, iterator_to_array($iterator));
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testForeachDoesNotRemove(string $class): void
    {
        $collection = self::create($class, [5, 6]);
        self::add($collection, 7);
        $this->assertSame($collection->toArray(), iterator_to_array($collection));
        $this->assertSame($collection->toArray(), iterator_to_array($collection));
        $this->assertCount(3, $collection);
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testSerialize(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        self::remove($collection);
        self::add($collection, 8);

        $copy = $this->copy($collection);
        $this->assertSame($collection->toArray(), $copy->toArray());
        $this->assertCount(3, $copy);

        // it works as the original one
        foreach ([$collection, $copy] as $current) {
            self::add($current, 9);
            self::remove($current);
        }
        $this->assertSame($collection->toArray(), $copy->toArray());
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testReferences(string $class): void
    {
        $values = [5, 6, 7];
        $reference = &$values[1];
        $collection = self::create($class, $values);
        $contents = $collection->toArray();
        $reference = 100;

        $this->assertContains(6, $contents);
        $this->assertNotContains(100, $collection->toArray());
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testDebugAndJson(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        $this->assertSame($collection->toArray(), json_decode((string) json_encode($collection), true));

        ob_start();
        var_dump($collection);
        $output = (string) ob_get_clean();
        $this->assertStringContainsString('int(6)', $output);
        $this->assertStringNotContainsString('private', $output);
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     */
    #[DataProvider('getClasses')]
    public function testEquals(string $class): void
    {
        $collection = self::create($class, [5, 6, 7]);
        $this->assertTrue(self::create($class, [])->equals(self::create($class, [])));
        $this->assertFalse($collection->equals(self::create($class, [])));
        $this->assertFalse($collection->equals([5, 6, 7]));
        $this->assertFalse($collection->equals(null));
        $this->assertTrue($collection->equals($collection));
        $this->assertTrue($collection->equals(clone $collection));
        $this->assertTrue($collection->equals($this->copy($collection)));
        $this->assertFalse($collection->equals(self::create($class, [5, 6, 8])));
        $this->assertFalse($collection->equals(self::create($class, [5, 6])));
        $this->assertFalse(self::create($class, [5, 6])->equals($collection));

        // what happened before does not matter
        $other = clone $collection;
        self::add($other, 8);
        $this->assertFalse($collection->equals($other));
        self::remove($collection);
        $this->assertTrue($collection->equals(unserialize(serialize($collection))));
    }

    /**
     * An exception of the library can be caught as any of them, or as the one of PHP.
     */
    public function testExceptions(): void
    {
        foreach ([
            \UnderflowException::class => static fn(): mixed => new Stack()->pop(),
            \OutOfRangeException::class => static fn(): mixed => new Vector()->get(0),
            \OutOfBoundsException::class => static fn(): mixed => new Map()->get('a'),
            \LogicException::class => static fn(): mixed => new Map()->set(null, 1)->toArray(),
        ] as $class => $callback) {
            try {
                $callback();
                $this->fail($class);
            } catch (IdathaException $e) {
                $this->assertInstanceOf($class, $e);
            }
        }
    }

    /**
     * @param Collection<mixed, mixed> $collection
     *
     * @return Collection<mixed, mixed>
     */
    private function copy(Collection $collection): Collection
    {
        $copy = unserialize(serialize($collection));
        $this->assertInstanceOf($collection::class, $copy);

        return $copy;
    }

    /**
     * @param class-string<Collection<mixed, mixed>> $class
     * @param iterable<mixed, int>                   $values
     *
     * @return Collection<mixed, mixed>
     */
    private static function create(string $class, iterable $values): Collection
    {
        return LruCache::class === $class ? new LruCache(100, $values) : new $class($values);
    }

    /**
     * @param Collection<mixed, mixed> $collection
     *
     * @phpstan-impure
     */
    private static function add(Collection $collection, int $value): void
    {
        match (true) {
            $collection instanceof Vector, $collection instanceof Set, $collection instanceof SortedSet => $collection->add($value),
            $collection instanceof Stack, $collection instanceof Queue, $collection instanceof PriorityQueue, $collection instanceof UniquePriorityQueue => $collection->push($value),
            $collection instanceof Deque => $collection->pushFront($value),
            $collection instanceof Map, $collection instanceof SortedMap, $collection instanceof BiMap, $collection instanceof LruCache => $collection->set($value, $value),
            $collection instanceof Trie => $collection->set((string) $value, $value),
            default => throw new \LogicException($collection::class),
        };
    }

    /**
     * Removes any value.
     *
     * @param Collection<mixed, mixed> $collection
     *
     * @phpstan-impure
     */
    private static function remove(Collection $collection): void
    {
        match (true) {
            $collection instanceof Vector => $collection->removeAt(0),
            $collection instanceof Stack, $collection instanceof Queue, $collection instanceof PriorityQueue, $collection instanceof UniquePriorityQueue => $collection->pop(),
            $collection instanceof Deque => $collection->popBack(),
            $collection instanceof Set => $collection->remove($collection->toArray()[0]),
            $collection instanceof SortedSet => $collection->remove($collection->first()),
            $collection instanceof SortedMap => $collection->remove($collection->firstKey()),
            $collection instanceof Trie => $collection->remove($collection->keys()->first()),
            $collection instanceof Map, $collection instanceof BiMap, $collection instanceof LruCache => $collection->remove($collection->toPairs()[0][0]),
            default => throw new \LogicException($collection::class),
        };
    }
}

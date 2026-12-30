<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\KeyNotFoundException;
use Idatha\Internal\Table;
use Idatha\LruCache;
use PHPUnit\Framework\TestCase;

final class LruCacheTest extends TestCase
{
    public function testForgetsTheOldest(): void
    {
        $cache = new LruCache(3, ['a' => 1, 'b' => 2, 'c' => 3]);
        $this->assertSame(1, $cache->get('a'));
        $this->assertNull($cache->getOr('z', null));
        $cache->set('d', 4);
        $this->assertSame(['c' => 3, 'a' => 1, 'd' => 4], $cache->toArray());

        // has() is not a use, and set() with an existing key does not forget any other one
        $this->assertTrue($cache->has('c'));
        $cache->set('a', 10)->set('e', 5);
        $this->assertSame(['d' => 4, 'a' => 10, 'e' => 5], $cache->toArray());

        $cache->remove('a')->remove('z')->set('f', 6);
        $this->assertSame(['d' => 4, 'e' => 5, 'f' => 6], $cache->toArray());
        $this->assertSame(3, $cache->capacity);

        $this->expectException(KeyNotFoundException::class);
        $cache->get('a');
    }

    public function testForgetsTheCollisions(): void
    {
        /** @var LruCache<UserId, string> $cache */
        $cache = new LruCache(3);
        for ($i = 0; $i < 1000; $i++) {
            $cache->set(new UserId(1, $i), 'a')->set(new UserId(2, $i), 'b')->set(new UserId(3, $i), 'c');
            $this->assertSame(['a', 'b', 'c'], [$cache->get(new UserId(1, $i)), $cache->get(new UserId(2, $i)), $cache->get(new UserId(3, $i))]);
        }

        $table = new \ReflectionProperty($cache, 'table')->getValue($cache);
        $this->assertInstanceOf(Table::class, $table);
        $this->assertCount(1, (array) new \ReflectionProperty($table, 'collisions')->getValue($table));
        $cache->remove(new UserId(2, 999))->remove(new UserId(1, 999));
        $this->assertSame('c', $cache->get(new UserId(3, 999)));
        $cache->remove(new UserId(3, 999));
        $this->assertSame([], new \ReflectionProperty($table, 'collisions')->getValue($table));
    }

    public function testOneElement(): void
    {
        $cache = new LruCache(1, [1, 2, 3]);
        $this->assertSame([2 => 3], $cache->toArray());
        $this->assertSame([5 => 5], $cache->remove(2)->set(4, 4)->set(5, 5)->toArray());
    }

    public function testCopiesKeepTheCapacity(): void
    {
        $cache = new LruCache(2, ['a' => 1, 'b' => 2]);
        $cache->get('a');
        $copy = unserialize(serialize($cache));
        $this->assertInstanceOf(LruCache::class, $copy);
        foreach ([clone $cache, $copy] as $current) {
            $this->assertSame(['a' => 1, 'c' => 3], $current->set('c', 3)->toArray());
        }
        $this->assertSame(['b' => 2, 'a' => 1], $cache->toArray());
    }

    public function testCapacity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        // @phpstan-ignore argument.type
        new LruCache(0);
    }
}

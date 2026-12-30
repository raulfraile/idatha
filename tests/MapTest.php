<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\KeyConversionException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Map;
use PHPUnit\Framework\TestCase;

final class MapTest extends TestCase
{
    public function testKeysOfAnyType(): void
    {
        $date = new \DateTimeImmutable();
        $map = Map::fromPairs([[1, 'integer'], ['1', 'string'], [null, 'null'], [$date, 'object'], [[1, 2], 'array'], [1.5, 'float']]);
        $this->assertCount(6, $map);
        $this->assertSame('integer', $map->get(1));
        $this->assertSame('string', $map->get('1'));
        $this->assertSame('null', $map->get(null));
        $this->assertSame('object', $map->get($date));
        $this->assertSame('array', $map->get([1, 2]));
        $this->assertSame('float', $map->get(1.5));
        $this->assertFalse($map->has(clone $date));

        $keys = [];
        foreach ($map as $key => $value) {
            $keys[] = $key;
        }
        $this->assertSame([1, '1', null, $date, [1, 2], 1.5], $keys);
        $this->assertSame($keys, $map->keys()->toArray());
    }

    public function testChanges(): void
    {
        $map = new Map(['a' => 1, 'b' => 2]);
        $map->set('c', 3)->set('a', 10)->remove('b')->remove('missing');
        $this->assertSame(['a' => 10, 'c' => 3], $map->toArray());
        $this->assertSame([10, 3], $map->values()->toArray());
        $this->assertSame(['a' => 10, 'c' => 4, 'd' => 5], $map->merge(['c' => 4, 'd' => 5])->toArray());
        $this->assertSame(['a' => 'a10', 'c' => 'c3'], $map->map(static fn(int $value, string $key): string => $key.$value)->toArray());
        $this->assertSame(['c' => 3], $map->filter(static fn(int $value, string $key): bool => $value < 5 && 'c' === $key)->toArray());
        $this->assertSame(['a' => 10, 'c' => 3], $map->toArray());
    }

    public function testMissingKeysAndNullValues(): void
    {
        /** @var Map<string, int|null> $map */
        $map = new Map(['a' => null]);
        $this->assertTrue($map->has('a'));
        $this->assertNull($map->get('a'));
        $this->assertNull($map->getOr('a', 1));
        $this->assertSame(1, $map->getOr('b', 1));
        $this->assertNull($map->getOr('b', null));

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('The key does not exist: \'b\'');
        $map->get('b');
    }

    public function testObjects(): void
    {
        $map = Map::fromPairs([[new UserId(1, 'same'), 'a'], [new UserId(2, 'same'), 'b']]);
        $map->set(new UserId(1, 'same'), 'A');
        $this->assertCount(2, $map);
        $this->assertSame('A', $map->get(new UserId(1, 'same')));
        $this->assertSame('b', $map->remove(new UserId(1, 'same'))->get(new UserId(2, 'same')));
    }

    public function testArrayAccess(): void
    {
        /** @var Map<string, int|null> $map */
        $map = new Map(['a' => null]);
        $map['b'] = 2;
        $this->assertSame(2, $map['b']);
        $this->assertFalse(isset($map['a']));
        $this->assertSame('default', $map['c'] ?? 'default');
        unset($map['b'], $map['c']);
        $this->assertSame(['a' => null], $map->toArray());

        $this->expectException(\InvalidArgumentException::class);
        $map[] = 1;
    }

    public function testConversions(): void
    {
        $this->assertSame('{"0":"a","1":"b"}', json_encode(new Map(['a', 'b'])));

        $map = Map::fromPairs([[1, 'a'], ['1', 'b']]);
        $this->assertSame('[[1,"a"],["1","b"]]', json_encode($map));
        $this->assertSame([[1, 'a'], ['1', 'b']], $map->toPairs());
        $this->assertSame([[1, 'a'], ['1', 'b']], $map->__debugInfo());
        foreach ([$map, new Map()->set(1.5, 'a')] as $current) {
            try {
                $current->toArray();
                $this->fail('It cannot be converted');
            } catch (KeyConversionException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testKeysAreIndependent(): void
    {
        $map = Map::fromPairs([[1, 'a'], ['1', 'b'], [null, 'c'], [new UserId(1, 0), 'd'], [new UserId(2, 0), 'e']]);
        $keys = $map->keys();
        $this->assertTrue($keys->contains(new UserId(2, 0)));
        $keys->remove(1)->add(new UserId(3, 0));
        $map->remove(null);
        $this->assertSame([4, 5], [$map->count(), $keys->count()]);
        $this->assertTrue($map->has(1) && $keys->contains(null) && !$map->has(new UserId(3, 0)));
    }
}

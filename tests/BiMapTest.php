<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\BiMap;
use Idatha\Exception\DuplicateValueException;
use Idatha\Exception\KeyNotFoundException;
use PHPUnit\Framework\TestCase;

final class BiMapTest extends TestCase
{
    public function testBothWays(): void
    {
        $map = new BiMap(['es' => 'Spain', 'fr' => 'France']);
        $this->assertSame('Spain', $map->get('es'));
        $this->assertSame('es', $map->getKey('Spain'));
        $this->assertSame([null, 'x'], [$map->getOr('it', null), $map->getKeyOr('Italy', 'x')]);
        $this->assertTrue($map->has('fr'));
        $this->assertTrue($map->hasValue('France'));

        // the old value is free again
        $map->set('es', 'España');
        $this->assertFalse($map->hasValue('Spain'));
        $map->set('sp', 'Spain');
        $this->assertSame(['es' => 'España', 'fr' => 'France', 'sp' => 'Spain'], $map->toArray());
        $this->assertSame(['es', 'fr', 'sp'], $map->keys()->toArray());
        $this->assertSame(['España', 'France', 'Spain'], $map->values()->toArray());

        $inverse = $map->inverse();
        $this->assertSame(['España' => 'es', 'France' => 'fr', 'Spain' => 'sp'], $inverse->toArray());
        $inverse->remove('Spain');
        $this->assertTrue($map->has('sp'));

        $map->remove('es')->removeValue('France')->remove('it')->removeValue('Italy');
        $this->assertSame(['sp' => 'Spain'], $map->toArray());
        $this->assertFalse($map->hasValue('France'));
    }

    public function testDuplicateValues(): void
    {
        $map = new BiMap(['a' => 1, 'b' => 2]);
        $map->set('a', 1);
        foreach (['b', 'c'] as $key) {
            try {
                $map->set($key, 1);
                $this->fail('The value has another key');
            } catch (DuplicateValueException $e) {
                $this->assertSame('The value already has another key: 1', $e->getMessage());
                $this->assertSame(['a' => 1, 'b' => 2], $map->toArray());
                $this->assertSame('a', $map->getKey(1));
            }
        }
    }

    public function testObjects(): void
    {
        $map = BiMap::fromPairs([[new UserId(1, 'same'), 'a'], [new UserId(2, 'same'), 'b']]);
        $map->set(new UserId(1, 'same'), 'c');
        $this->assertSame('c', $map->get(new UserId(1, 'same')));
        $this->assertFalse($map->hasValue('a'));
        $this->assertSame('b', $map->inverse()->getKey(new UserId(2, 'same')));
    }

    public function testMissingValue(): void
    {
        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('The value does not exist: 5');
        new BiMap(['a' => 1])->getKey(5);
    }
}

<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Set;
use PHPUnit\Framework\TestCase;

final class SetTest extends TestCase
{
    public function testValuesOfAnyType(): void
    {
        $object = new \stdClass();
        $resource = fopen('php://memory', 'r');
        $values = [
            1, '1', 1.0, true, 0, '', 0.5, false, null, 'n', 's1', 'bt', NAN, INF, PHP_INT_MIN, '01', "\0", ':', ':a', '9', 9, '-5', -5, "\0n", "\0s1", "\0i5", "\0hi1", 'é', "\xFF", [5], ["\0i5"],
            $object, new \stdClass(), $resource, static fn(): int => 1,
            [], [1], ['1'], [[1]], [1, 2], [2 => 1], ['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1], [$object], [new \stdClass()], ['1:' => '2'], ['1' => ':2'],
        ];
        /** @var Set<mixed> $set */
        $set = new Set([...$values, ...$values]);

        $this->assertCount(count($values), $set);
        foreach ($values as $i => $value) {
            $this->assertTrue($set->contains($value), (string) $i);
            $this->assertFalse($set->remove($value)->contains($value), (string) $i);
            $this->assertCount(count($values) - $i - 1, $set);
        }
        $this->assertFalse($set->add(0.0)->contains(0));
        $this->assertTrue($set->contains(-0.0));
    }

    public function testOrder(): void
    {
        $set = new Set(['b', 'a', 'c']);
        $set->add('a')->remove('b')->remove('missing')->add('b');
        $this->assertSame(['a', 'c', 'b'], $set->toArray());
    }

    public function testObjects(): void
    {
        $first = new UserId(1);
        $set = new Set([$first, new UserId(2), new UserId(1)]);
        $this->assertCount(2, $set);
        $this->assertSame($first, $set->toArray()[0]);
        $this->assertTrue($set->contains(new UserId(2)));
        $this->assertFalse($set->contains(1));
    }

    public function testCollisions(): void
    {
        foreach ([7, 'same'] as $hash) {
            $create = static fn(int $id): UserId => new UserId($id, $hash);
            $set = new Set(array_map($create, [1, 2, 3, 2, 1]));
            $this->assertCount(3, $set);

            // removing one must not hide the following ones
            $set->remove($create(1));
            $this->assertFalse($set->contains($create(1)));
            $this->assertTrue($set->contains($create(2)));
            $this->assertTrue($set->contains($create(3)));
            $set->add($create(3))->add($create(4))->add($create(5));
            $this->assertCount(4, $set);

            $copy = unserialize(serialize($set));
            $this->assertInstanceOf(Set::class, $copy);
            $this->assertTrue($copy->contains($create(5)));
            $this->assertFalse($copy->contains($create(1)));
        }
        // the hash of an object is not a value
        $this->assertFalse($set->contains(7));
        $this->assertFalse($set->contains('same'));
    }

    public function testOperations(): void
    {
        $a = new Set([1, 2, 3]);
        $b = new Set([4, 3, 2]);
        $this->assertSame([1, 2, 3, 4], $a->union($b)->toArray());
        $this->assertSame([2, 3], $a->intersection($b)->toArray());
        $this->assertSame([1], $a->difference($b)->toArray());
        $this->assertSame([1, 4], $a->symmetricDifference($b)->toArray());
        $this->assertSame([1, 0], $a->map(static fn(int $value): int => $value % 2)->toArray());
        $this->assertSame([1, 2, 3], $a->toArray());

        $this->assertTrue(new Set([3, 2])->isSubsetOf($a));
        $this->assertFalse($b->isSubsetOf($a));
        $this->assertTrue(new Set()->isSubsetOf($a));
        $this->assertTrue($a->equals(new Set([3, 2, 1])));
        $this->assertFalse($a->equals(new Set([3, 2])));
        $this->assertFalse($a->equals(new Set([3, 2, '1'])));
    }
}

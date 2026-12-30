<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\EmptyCollectionException;
use Idatha\Exception\IndexNotFoundException;
use Idatha\Vector;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class VectorTest extends TestCase
{
    public function testChanges(): void
    {
        $vector = new Vector(['a', 'b']);
        $vector->add('c')->insert(0, 'x')->insert(4, 'y')->insert(2, 'z');
        $this->assertSame(['x', 'a', 'z', 'b', 'c', 'y'], $vector->toArray());

        $this->assertSame('z', $vector->removeAt(2));
        $vector->remove('x')->remove('missing')->set(0, 'A')->addAll(['B', 'B'])->remove('B');
        $this->assertSame(['A', 'b', 'c', 'y', 'B'], $vector->toArray());
    }

    public function testArrayValuesAreNotMixed(): void
    {
        /** @var Vector<mixed> $vector */
        $vector = new Vector([1, 2]);
        $vector->insert(1, [3, 4]);
        $this->assertSame([1, [3, 4], 2], $vector->toArray());
    }

    public function testSearch(): void
    {
        $vector = new Vector([1, '1', 1.0, null, new UserId(1), NAN]);
        $this->assertSame(0, $vector->indexOf(1));
        $this->assertSame(1, $vector->indexOf('1'));
        $this->assertSame(2, $vector->indexOf(1.0));
        $this->assertSame(3, $vector->indexOf(null));
        $this->assertSame(4, $vector->indexOf(new UserId(1)));
        $this->assertSame(5, $vector->indexOf(NAN));
        $this->assertNull($vector->indexOf(new UserId(2)));
        $this->assertTrue($vector->contains('1'));
        $this->assertFalse($vector->contains(false));
    }

    public function testEdges(): void
    {
        $vector = new Vector([null, 1, 2]);
        $this->assertNull($vector->first());
        $this->assertSame(2, $vector->last());

        /** @var Vector<int> $empty */
        $empty = new Vector();
        foreach ([$empty->first(...), $empty->last(...)] as $callback) {
            try {
                $callback();
                $this->fail('It is empty');
            } catch (EmptyCollectionException $e) {
                $this->assertSame('The vector is empty', $e->getMessage());
            }
        }
    }

    public function testNewVectors(): void
    {
        $vector = new Vector([3, 1, 2]);
        $this->assertSame([6, 3, 6], $vector->map(static fn(int $value, int $index): int => $value * 2 + $index)->set(0, 6)->set(2, 6)->toArray());
        $this->assertSame([3, 2], $vector->filter(static fn(int $value): bool => $value > 1)->toArray());
        $this->assertSame(6, $vector->reduce(static fn(int $total, int $value): int => $total + $value, 0));
        $this->assertSame([1, 2, 3], $vector->sorted()->toArray());
        $this->assertSame([3, 2, 1], $vector->sorted(static fn(int $a, int $b): int => $b <=> $a)->toArray());
        $this->assertSame([2, 1, 3], $vector->reversed()->toArray());
        $this->assertSame([1, 2], $vector->slice(1)->toArray());
        $this->assertSame([1], $vector->slice(-2, 1)->toArray());
        $this->assertSame([3, 1, 2, 9], $vector->concat([9])->toArray());
        $this->assertSame([3, 1, 2], $vector->toArray());
    }

    public function testArrayAccess(): void
    {
        $vector = new Vector(['a', null]);
        $vector[] = 'c';
        $vector[0] = 'A';
        $this->assertSame('A', $vector[0]);
        $this->assertTrue(isset($vector[0]));
        $this->assertFalse(isset($vector[1]));
        $this->assertFalse(isset($vector[3]));
        $this->assertSame('default', $vector[3] ?? 'default');
        unset($vector[0], $vector[10]);
        $this->assertSame([null, 'c'], $vector->toArray());
    }

    #[TestWith([-1])]
    #[TestWith([2])]
    public function testMissingPositions(int $index): void
    {
        $vector = new Vector([1, 2]);
        foreach ([
            static fn(): mixed => $vector->get($index),
            static fn(): mixed => $vector->set($index, 1),
            static fn(): mixed => $vector->removeAt($index),
            static fn(): mixed => $vector->insert($index < 0 ? $index : 3, 1),
        ] as $callback) {
            try {
                $callback();
                $this->fail('The position does not exist');
            } catch (IndexNotFoundException) {
                $this->assertSame([1, 2], $vector->toArray());
            }
        }
    }

    public function testIndexOfEqualValues(): void
    {
        $vector = new Vector([1, '1', 1.0, null, NAN, new UserId(5)]);
        $this->assertSame([0, 1, 2, 3, 4, 5], array_map($vector->indexOf(...), [1, '1', 1.0, null, NAN, new UserId(5)]));
        $this->assertNull($vector->indexOf(new UserId(6)));
    }
}

<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Interval;
use Idatha\IntervalTree;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class IntervalTreeTest extends TestCase
{
    public function testBookings(): void
    {
        $date = static fn(string $time): \DateTimeImmutable => new \DateTimeImmutable('2026-01-01 '.$time);
        $bookings = new IntervalTree([new Interval($date('11:00'), $date('12:00'), 'Ana')]);
        $bookings->add($date('10:00'), $date('11:00'), 'Luis')->add($date('09:00'), $date('18:00'), 'Room closed');

        /** @param iterable<Interval<\DateTimeImmutable, string>> $found */
        $names = static fn(iterable $found): array => array_column([...$found], 'value');
        $this->assertSame(['Room closed', 'Luis', 'Ana'], $names($bookings));
        $this->assertSame(['Room closed', 'Ana'], $names($bookings->containing($date('11:00'))));
        $this->assertSame([], $names($bookings->containing($date('18:00'))));
        $this->assertSame(['Room closed', 'Luis'], $names($bookings->overlapping($date('09:30'), $date('11:00'))));

        $bookings->remove($date('09:00'), $date('18:00'), 'Other')->remove($date('09:00'), $date('18:00'), 'Room closed');
        $this->assertSame(['Luis', 'Ana'], $names($bookings));
    }

    public function testCopies(): void
    {
        $tree = new IntervalTree([new Interval(5, 8, 'b'), new Interval(1, 3, 'a')]);
        $copy = unserialize(serialize($tree));
        $this->assertInstanceOf(IntervalTree::class, $copy);
        $this->assertEquals($tree->toArray(), $copy->toArray());
        $this->assertEquals([new Interval(5, 8, 'b')], $copy->containing(6)->toArray());

        $clone = (clone $tree)->add(2, 4, 'c');
        $this->assertCount(3, $clone);
        $this->assertCount(2, $tree);
        $this->assertSame('[{"from":1,"to":3,"value":"a"},{"from":5,"to":8,"value":"b"}]', json_encode($tree));
        $this->assertTrue($tree->clear()->isEmpty());
        $this->assertSame([], $tree->containing(6)->toArray());
    }

    public function testComparison(): void
    {
        $tree = new IntervalTree(compare: static fn(int $a, int $b): int => $b <=> $a);
        $this->assertCount(1, $tree->add(10, 5, 'down')->containing(6));
        $this->assertCount(0, $tree->containing(5));
    }

    #[TestWith([5, 5])]
    #[TestWith([5, 4])]
    public function testWrongOrder(int $from, int $to): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new IntervalTree([new Interval($from, $to, 'a')]);
    }
}

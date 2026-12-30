<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\DisjointSet;
use Idatha\Set;
use PHPUnit\Framework\TestCase;

final class DisjointSetTest extends TestCase
{
    public function testGroups(): void
    {
        $friends = new DisjointSet(['Ana', 'Luis', 'Eva', 'Ana']);
        $friends->join('Ana', 'Luis')->join('Pau', 'Mar')->join('Mar', 'Luis');
        $this->assertTrue($friends->areJoined('Ana', 'Pau'));
        $this->assertTrue($friends->areJoined('Eva', 'Eva'));
        $this->assertFalse($friends->areJoined('Ana', 'Eva'));
        $this->assertFalse($friends->areJoined('Leo', 'Leo'));
        $this->assertFalse($friends->contains('Leo'));
        $this->assertSame(['Ana', 'Luis', 'Eva', 'Pau', 'Mar'], $friends->toArray());
        $this->assertCount(5, $friends);
        $this->assertSame(2, $friends->countGroups());
        $this->assertSame(['Ana', 'Luis', 'Pau', 'Mar'], $friends->groupOf('Mar')->toArray());
        $this->assertSame([], $friends->groupOf('Leo')->toArray());
        $this->assertSame([['Ana', 'Luis', 'Pau', 'Mar'], ['Eva']], $friends->groups()->map(static fn(Set $group): array => $group->toArray())->toArray());
        $this->assertSame('[["Ana","Luis","Pau","Mar"],["Eva"]]', json_encode($friends));
    }

    public function testCopies(): void
    {
        $set = new DisjointSet([1, 2, 3, 4]);
        $set->join(1, 2)->join(3, 4);
        $copy = unserialize(serialize($set));
        $this->assertInstanceOf(DisjointSet::class, $copy);
        foreach ([clone $set, $copy] as $current) {
            $this->assertSame([[1, 2], [3, 4]], $current->jsonSerialize());
            $this->assertTrue($current->join(1, 4)->areJoined(2, 3));
            $this->assertSame(2, $set->countGroups());
        }
        $this->assertTrue($set->clear()->isEmpty());
        $this->assertSame(0, $set->countGroups());
        $this->assertSame([[1]], $set->add(1)->jsonSerialize());
    }
}

<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Collection;
use Idatha\Counter;
use Idatha\Exception\CycleException;
use Idatha\Exception\DuplicateKeyException;
use Idatha\Exception\KeyNotFoundException;
use Idatha\Graph;
use Idatha\MultiMap;
use Idatha\Tree;
use PHPUnit\Framework\TestCase;

/**
 * MultiMap, Counter, Tree and Graph.
 */
final class WebStructuresTest extends TestCase
{
    public function testMultiMap(): void
    {
        $map = new MultiMap(['email' => ['too short', 'invalid'], 'name' => []]);
        $map->add('age', 'missing')->add('email', 'invalid')->addAll('age', ['a', 'b']);
        $this->assertSame(['email' => ['too short', 'invalid', 'invalid'], 'age' => ['missing', 'a', 'b']], $map->toArray());
        $this->assertSame([2, 6], [$map->count(), $map->countValues()]);
        $this->assertSame([], $map->get('name')->toArray());
        $this->assertFalse($map->has('name'));
        $this->assertTrue($map->contains('age', 'a'));
        $this->assertFalse($map->contains('name', 'a'));

        // the vectors are copies
        $map->get('age')->clear();
        $this->assertSame(['missing', 'a', 'b'], $map->get('age')->toArray());

        $map->removeValue('email', 'invalid')->removeValue('name', 'a')->removeValue('age', 'z');
        $this->assertSame(['too short', 'missing', 'a', 'b'], $map->values()->toArray());
        $this->assertSame(['age'], $map->removeValue('email', 'too short')->keys()->toArray());
        $this->assertTrue($map->remove('age')->remove('z')->isEmpty());
        $this->assertSame([], $map->values()->toArray());
        $this->assertSame(0, $map->countValues());

        $groups = MultiMap::groupBy([1, 2, 3, 4], static fn(int $value): string => 0 === $value % 2 ? 'even' : 'odd');
        $this->assertSame('{"odd":[1,3],"even":[2,4]}', json_encode($groups));
        foreach ($groups as $key => $values) {
            $groups->add($key, 5);
            $this->assertSame(2, $values->count());
        }
        $this->checkCopies($groups, static fn(MultiMap $map): MultiMap => $map->add('odd', 7));
    }

    public function testCounter(): void
    {
        $counter = new Counter(['b', 'a', 'c', 'a']);
        $this->assertSame(['b' => 1, 'a' => 2, 'c' => 1], $counter->toArray());
        $this->assertSame([3, 4], [$counter->count(), $counter->total()]);
        $counter->add('c', 5)->remove('a')->remove('b', 3)->remove('z')->add('z', 0);
        $this->assertSame(['a' => 1, 'c' => 6], $counter->toArray());
        $this->assertSame([0, 6], [$counter->get('b'), $counter->get('c')]);
        $this->assertFalse($counter->contains('b'));
        $this->assertSame(['c' => 6, 'a' => 1], $counter->mostCommon()->toArray());
        $this->assertSame(['c' => 6], $counter->mostCommon(1)->toArray());
        $this->assertSame(['a' => 3, 'c' => 6, 'd' => 1], $counter->merge(Counter::fromCounts(['a' => 2, 'd' => 1]))->toArray());
        $this->assertSame(['x' => 1, 'y' => 1], new Counter(['x', 'y'])->mostCommon()->toArray());
        $this->checkCopies($counter, static fn(Counter $counter): Counter => $counter->add('a'));

        foreach ([static fn(): mixed => $counter->add('a', -1), static fn(): mixed => $counter->remove('a', -1), static fn(): mixed => $counter->set('a', -1)] as $callback) {
            try {
                $callback();
                $this->fail('It is negative');
            } catch (\InvalidArgumentException) {
                $this->assertSame(1, $counter->get('a'));
            }
        }
    }

    public function testCounterOverflow(): void
    {
        $counter = Counter::fromCounts(['a' => PHP_INT_MAX, 'b' => 1]);
        foreach ([static fn(): mixed => $counter->add('a'), static fn(): mixed => $counter->total(), static fn(): mixed => $counter->merge($counter)] as $callback) {
            try {
                $callback();
                $this->fail('It is too big');
            } catch (\OverflowException) {
                $this->assertSame(['a' => PHP_INT_MAX, 'b' => 1], $counter->toArray());
            }
        }
        $this->assertSame(PHP_INT_MAX, $counter->remove('b')->total());
    }

    public function testTree(): void
    {
        // the children may go before their parents
        $rows = [
            ['id' => 3, 'parent' => 2, 'name' => 'Laptops'],
            ['id' => 1, 'parent' => null, 'name' => 'Home'],
            ['id' => 2, 'parent' => null, 'name' => 'Computers'],
            ['id' => 4, 'parent' => 2, 'name' => 'Screens'],
            ['id' => 5, 'parent' => 3, 'name' => 'Small'],
        ];
        $tree = Tree::fromRows($rows, static fn(array $row): int => $row['id'], static fn(array $row): ?int => $row['parent']);
        $names = static fn(Collection $rows): array => array_column([...$rows], 'name');
        $this->assertSame([1, 2, 3, 5, 4], array_keys($tree->toArray()));
        $this->assertSame(['Home', 'Computers'], $names($tree->roots()->values()));
        $this->assertSame(['Computers', 'Laptops', 'Small'], $names($tree->pathTo(5)->values()));
        $this->assertSame(['Laptops', 'Screens'], $names($tree->childrenOf(2)->values()));
        $this->assertSame(['Laptops', 'Small', 'Screens'], $names($tree->descendantsOf(2)->values()));
        $this->assertSame([], $tree->childrenOf(5)->toArray());
        $this->assertSame([null, 3], [$tree->parentOf(1), $tree->parentOf(5)]);
        $this->assertSame([0, 2], [$tree->depthOf(1), $tree->depthOf(5)]);
        $this->assertSame(
            ['Home()', 'Computers(Laptops(Small()),Screens())'],
            $tree->toNested(static fn(array $row, array $children): string => $row['name'].'('.implode(',', $children).')'),
        );

        $tree->move(3, 1)->remove(2)->remove(99);
        $this->assertSame([1, 3, 5], array_keys($tree->toArray()));
        $this->assertFalse($tree->has(4));
        $this->assertSame([5, 1, 3], array_keys((clone $tree)->move(1, null)->move(5, null)->move(1, 5)->toArray()));
    }

    public function testTreeCopies(): void
    {
        $tree = new Tree(['a' => 1]);
        $tree->add('b', 2, 'a')->add('c', 3, 'b')->set('b', 20);
        $this->assertSame('[{"key":"a","value":1,"children":[{"key":"b","value":20,"children":[{"key":"c","value":3,"children":[]}]}]}]', json_encode($tree));
        $this->checkCopies($tree, static fn(Tree $tree): Tree => $tree->remove('b'));
        $this->assertSame([], $tree->clear()->roots()->toArray());
        $this->assertSame(['b' => 1], $tree->add('b', 1)->toArray());
    }

    public function testTreeErrors(): void
    {
        $tree = new Tree(['a' => 1]);
        $tree->add('b', 2, 'a');
        $build = static fn(array $parents): Tree => Tree::fromRows(array_keys($parents), static fn(int|string $key): int|string => $key, static fn(int|string $key): mixed => $parents[$key]);
        foreach ([
            [DuplicateKeyException::class, static fn(): mixed => $tree->add('b', 3)],
            [KeyNotFoundException::class, static fn(): mixed => $tree->add('c', 3, 'z')],
            [KeyNotFoundException::class, static fn(): mixed => $tree->set('z', 1)],
            [KeyNotFoundException::class, static fn(): mixed => $tree->move('b', 'z')],
            [KeyNotFoundException::class, static fn(): mixed => $tree->pathTo('z')],
            [CycleException::class, static fn(): mixed => $tree->move('a', 'b')],
            [CycleException::class, static fn(): mixed => $tree->move('a', 'a')],
            [CycleException::class, static fn(): mixed => $build(['a' => null, 'b' => 'c', 'c' => 'b'])],
            [KeyNotFoundException::class, static fn(): mixed => $build(['a' => 'z'])],
        ] as [$class, $callback]) {
            try {
                $callback();
                $this->fail($class);
            } catch (DuplicateKeyException|KeyNotFoundException|CycleException $e) {
                $this->assertSame($class, $e::class);
                $this->assertSame(['a' => 1, 'b' => 2], $tree->toArray());
                $this->assertSame('a', $tree->parentOf('b'));
            }
        }
    }

    /**
     * It must not depend on the limits of recursion.
     */
    public function testDeepTree(): void
    {
        $tree = new Tree([0 => 0]);
        for ($i = 1; $i < 20000; $i++) {
            $tree->add($i, $i, $i - 1);
        }
        $this->assertSame(19999, $tree->depthOf(19999));
        $this->assertCount(20000, $tree->toArray());
        $this->assertTrue($tree->remove(0)->isEmpty());
    }

    public function testGraph(): void
    {
        $graph = new Graph(['deploy']);
        $graph->connect('install', 'test')->connect('install', 'build')->connect('build', 'deploy')->connect('test', 'deploy');
        $this->assertSame(['install', 'test', 'build', 'deploy'], $graph->sorted()->toArray());
        $this->assertSame(['test', 'build'], $graph->nextOf('install')->toArray());
        $this->assertSame(['build', 'test'], $graph->previousOf('deploy')->toArray());
        $this->assertSame([], $graph->nextOf('missing')->toArray());
        $this->assertTrue($graph->isConnected('install', 'test'));
        $this->assertFalse($graph->isConnected('test', 'install'));
        $this->assertSame(['install', 'test', 'deploy'], $graph->shortestPath('install', 'deploy')->toArray());
        $this->assertTrue($graph->canReach('install', 'deploy'));
        $this->assertFalse($graph->canReach('deploy', 'install'));
        $this->assertTrue($graph->findCycle()->isEmpty());
        $this->checkCopies($graph, static fn(Graph $graph): Graph => $graph->connect('deploy', 'install'));

        $graph->connect('deploy', 'test');
        $this->assertSame(['test', 'deploy'], $graph->findCycle()->sorted(static fn(string $a, string $b): int => $b <=> $a)->toArray());
        try {
            $graph->sorted();
            $this->fail('There is a cycle');
        } catch (CycleException) {
            $graph->disconnect('deploy', 'test')->disconnect('deploy', 'missing');
        }
        $this->assertSame(['deploy', 'install', 'build'], $graph->remove('test')->toArray());
        $this->assertSame([['install', 'build'], ['build', 'deploy']], $graph->connections());
        $this->assertSame([], $graph->clear()->connections());
    }

    /**
     * @template T of Collection<mixed, mixed>
     *
     * @param T                  $collection
     * @param \Closure(T): mixed $change
     */
    private function checkCopies(Collection $collection, \Closure $change): void
    {
        $json = json_encode($collection);
        $copy = unserialize(serialize($collection));
        $this->assertInstanceOf($collection::class, $copy);
        foreach ([clone $collection, $copy] as $current) {
            $this->assertSame($json, json_encode($current));
            $change($current);
            $this->assertNotSame($json, json_encode($current));
        }
        $this->assertSame($json, json_encode($collection));
        ob_start();
        var_dump($collection);
        $this->assertStringNotContainsString('private', (string) ob_get_clean());
    }
}

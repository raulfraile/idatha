<?php

declare(strict_types=1);

/**
 * Checks the types that PHPStan infers for the users of the library. It is only analysed, never run.
 */

namespace Idatha\Tests;

use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Queue;
use Idatha\Set;
use Idatha\Stack;
use Idatha\Vector;

use function PHPStan\Testing\assertType;

/**
 * @param Set<int>                   $set
 * @param Set<string>                $names
 * @param Map<string, \DateTime>     $map
 * @param Vector<int>                $vector
 * @param Queue<string>              $queue
 * @param PriorityQueue<string, int> $priorityQueue
 */
function checkTypes(Set $set, Set $names, Map $map, Vector $vector, Queue $queue, PriorityQueue $priorityQueue): void
{
    assertType('list<int>', $set->toArray());
    assertType('Idatha\Set<int|string>', $set->union($names));
    assertType('Idatha\Set<int>', $set->intersection($names));
    assertType('Idatha\Set<DateTime>', $set->map(static fn(int $value): \DateTime => new \DateTime()));

    assertType('DateTime', $map->get('a'));
    assertType('DateTime|null', $map->getOr('a', null));
    assertType('Idatha\Set<string>', $map->keys());
    assertType('Idatha\Vector<DateTime>', $map->values());
    assertType('Idatha\Map<string, int>', $map->map(static fn(\DateTime $date): int => $date->getTimestamp()));
    foreach ($map as $key => $value) {
        assertType('string', $key);
        assertType('DateTime', $value);
    }

    assertType('Idatha\Vector<int>', $vector->filter(static fn(int $value): bool => $value > 1)->reversed());
    assertType('int', $vector[0]);
    assertType('DateTime', $vector->reduce(static fn(\DateTime $date, int $value): \DateTime => $date, new \DateTime()));

    assertType('string', $queue->pop());
    assertType('int', $priorityQueue->peekPriority());
    assertType('Idatha\Stack<int>', new Stack([1, 2]));

    // the methods that change the structure do not always return the same
    if (!$queue->isEmpty()) {
        $queue->pop();
        assertType('bool', $queue->isEmpty());
    }
}

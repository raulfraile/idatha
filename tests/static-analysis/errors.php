<?php

declare(strict_types=1);

/**
 * Mistakes that PHPStan and Psalm must find. If any of them does not, it complains that the comment is not needed.
 *
 * It is only analysed, never run.
 */

namespace Idatha\Tests\StaticAnalysis;

use Idatha\Deque;
use Idatha\IntervalTree;
use Idatha\LruCache;
use Idatha\Map;
use Idatha\PriorityQueue;
use Idatha\Set;
use Idatha\SortedMap;
use Idatha\SortedSet;
use Idatha\Trie;
use Idatha\Vector;

/**
 * @param Vector<int> $vector
 * @param Set<int>    $set
 * @param Deque<int>  $deque
 */
function addWrongValues(Vector $vector, Set $set, Deque $deque): void
{
    /** @psalm-suppress InvalidArgument */
    $vector->add('a'); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $set->add('a'); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $deque->pushBack('a'); // @phpstan-ignore argument.type
}

/**
 * @param Map<string, int>       $map
 * @param SortedMap<string, int> $sorted
 * @param SortedSet<int>         $set
 * @param Trie<int>              $trie
 */
function useWrongKeys(Map $map, SortedMap $sorted, SortedSet $set, Trie $trie): void
{
    /** @psalm-suppress InvalidArgument */
    $map->set(5, 5); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $sorted->between(1, 'b'); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $set->from('a'); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $trie->set('a', 'b'); // @phpstan-ignore argument.type
}

/**
 * @param PriorityQueue<string, int>               $queue
 * @param IntervalTree<\DateTimeImmutable, string> $tree
 */
function useWrongPriorities(PriorityQueue $queue, IntervalTree $tree): void
{
    /** @psalm-suppress InvalidArgument */
    $queue->push('a', 'high'); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $tree->containing(5); // @phpstan-ignore argument.type
    /** @psalm-suppress InvalidArgument */
    $cache = new LruCache(0); // @phpstan-ignore argument.type
}

/**
 * @param Set<int> $set
 *
 * @return Set<string>
 *
 * @psalm-suppress InvalidReturnType
 */
function returnWrongSet(Set $set): Set
{
    /** @psalm-suppress InvalidReturnStatement */
    return $set; // @phpstan-ignore return.type
}

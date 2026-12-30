<?php

declare(strict_types=1);

namespace Idatha\Internal;

/**
 * Heap of PHP, but with another comparison. Priorities have also the order of arrival, as PHP does not keep it.
 *
 * @internal
 *
 * @template T
 * @template TPriority
 *
 * @extends \SplPriorityQueue<array{TPriority, int}, T>
 */
final class Heap extends \SplPriorityQueue
{
    /**
     * @param \Closure(TPriority, TPriority): int $compare
     */
    public function __construct(private readonly \Closure $compare) {}

    /**
     * @param array{TPriority, int} $priority1
     * @param array{TPriority, int} $priority2
     */
    #[\Override]
    public function compare(mixed $priority1, mixed $priority2): int
    {
        $result = ($this->compare)($priority1[0], $priority2[0]);

        return 0 === $result ? $priority1[1] <=> $priority2[1] : $result;
    }
}

<?php

declare(strict_types=1);

namespace Idatha;

/**
 * Element of an IntervalTree. The end is not included, so an interval can start where another one ends.
 *
 * @template-covariant TPoint
 * @template-covariant TValue
 */
final readonly class Interval
{
    /**
     * @param TPoint $from
     * @param TPoint $to
     * @param TValue $value
     */
    public function __construct(public mixed $from, public mixed $to, public mixed $value) {}
}

<?php

declare(strict_types=1);

namespace Idatha;

/**
 * What all the structures have in common.
 *
 * Going over a structure with foreach never changes it, and uses the contents that it had when the loop started.
 *
 * @template-covariant TKey
 * @template-covariant TValue
 *
 * @extends \IteratorAggregate<TKey, TValue>
 */
interface Collection extends \Countable, \IteratorAggregate, \JsonSerializable
{
    public function isEmpty(): bool;

    /**
     * Checks whether the other value is the same type of structure, with equal elements.
     *
     * The order matters if the structure has its own one, such as a vector or a queue, but not in sets and maps.
     */
    public function equals(mixed $other): bool;

    /**
     * Removes all the elements.
     *
     * @phpstan-impure
     */
    public function clear(): static;

    /**
     * Gets the elements in the same order as foreach.
     *
     * @return array<array-key, mixed>
     */
    public function toArray(): array;
}

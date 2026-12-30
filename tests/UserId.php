<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Hashable;

/**
 * Object that is compared by value. All the hashes can be the same one, to test the collisions.
 */
final readonly class UserId implements Hashable
{
    public function __construct(public int $id, private int|string|null $hash = null) {}

    #[\Override]
    public function hash(): int|string
    {
        return $this->hash ?? $this->id;
    }

    #[\Override]
    public function equals(mixed $other): bool
    {
        return $other instanceof self && $other->id === $this->id;
    }
}

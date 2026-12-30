<?php

declare(strict_types=1);

namespace Idatha;

/**
 * Objects that are equal if they have the same value, such as an identifier or an amount of money.
 *
 * Without this interface, two objects are equal only if they are the same one.
 */
interface Hashable
{
    /**
     * Equal objects must have the same hash. Different objects may have it too, but searches are slower.
     *
     * It must not change while the object is in a structure.
     */
    public function hash(): int|string;

    public function equals(mixed $other): bool;
}

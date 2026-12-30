<?php

declare(strict_types=1);

namespace Idatha\Internal;

use Idatha\Exception\KeyConversionException;

/**
 * Conversions of the structures that have keys of any type.
 *
 * @internal
 *
 * @template TKey
 * @template TValue
 */
trait Pairs
{
    /**
     * Gets a list of [key, value], for any type of key.
     *
     * @return list<array{TKey, TValue}>
     */
    abstract public function toPairs(): array;

    /**
     * Converts it to an array. The keys must be integers or strings: see toPairs() for the other types.
     *
     * @throws KeyConversionException If a key is not valid, or two keys would be the same one, such as 1 and '1'
     *
     * @return array<array-key, TValue>
     */
    #[\Override]
    public function toArray(): array
    {
        $array = [];
        foreach ($this->toPairs() as [$key, $value]) {
            if (!is_int($key) && !is_string($key)) {
                throw new KeyConversionException(sprintf('An array cannot have keys of type %s', get_debug_type($key)));
            }
            if (array_key_exists($key, $array)) {
                throw new KeyConversionException(sprintf('An array cannot have the keys %1$d and \'%1$d\' at the same time', $key));
            }
            $array[$key] = $value;
        }

        return $array;
    }

    /**
     * @return \Iterator<TKey, TValue>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        // with an argument, as a generator does not run until the loop starts
        return self::iteratePairs($this->toPairs());
    }

    /**
     * Converts it to an object, or to a list of pairs if the keys cannot be converted.
     *
     * @return object|list<array{TKey, TValue}>
     */
    #[\Override]
    public function jsonSerialize(): object|array
    {
        try {
            return (object) $this->toArray();
        } catch (KeyConversionException) {
            return $this->toPairs();
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    public function __debugInfo(): array
    {
        try {
            return $this->toArray();
        } catch (KeyConversionException) {
            return $this->toPairs();
        }
    }

    /**
     * Goes over keys and values that have the same indexes.
     *
     * @param array<array-key, TKey>   $keys
     * @param array<array-key, TValue> $values
     *
     * @return \Generator<TKey, TValue>
     */
    private static function iterate(array $keys, array $values): \Generator
    {
        foreach ($keys as $i => $key) {
            yield $key => $values[$i];
        }
    }

    /**
     * @param list<array{TKey, TValue}> $pairs
     *
     * @return \Generator<TKey, TValue>
     */
    private static function iteratePairs(array $pairs): \Generator
    {
        foreach ($pairs as [$key, $value]) {
            yield $key => $value;
        }
    }
}

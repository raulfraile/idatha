<?php

declare(strict_types=1);

namespace Idatha\Tests;

use Idatha\Exception\KeyNotFoundException;
use Idatha\Trie;
use PHPUnit\Framework\TestCase;

final class TrieTest extends TestCase
{
    public function testPrefixes(): void
    {
        $trie = Trie::fromWords(['car', 'cat', 'dog', 'care', 'ca', 'árbol', 'árbitro']);
        $this->assertSame(['ca', 'car', 'care', 'cat'], $trie->startingWith('ca')->keys()->toArray());
        $this->assertSame(['ca', 'car'], $trie->startingWith('ca', 2)->values()->toArray());
        $this->assertSame([], $trie->startingWith('ca', 0)->toArray());
        $this->assertSame(['árbitro', 'árbol'], $trie->startingWith('á')->values()->toArray());
        $this->assertCount(7, $trie->startingWith(''));
        $this->assertTrue($trie->hasPrefix('do'));
        $this->assertFalse($trie->hasPrefix('dogs'));
        $this->assertFalse($trie->hasPrefix('z'));

        $this->assertSame('care', $trie->longestPrefixOf('careful'));
        $this->assertSame('ca', $trie->longestPrefixOf('cab'));
        $this->assertSame('cat', $trie->longestPrefixOf('cat'));
        $this->assertNull($trie->longestPrefixOf('c'));
        $this->assertNull($trie->longestPrefixOf(''));
        $this->assertSame('', $trie->set('', '')->longestPrefixOf('zoo'));
    }

    public function testNumericKeys(): void
    {
        $trie = new Trie(['10' => 'a', '1' => 'b', '1e1' => 'c']);
        $keys = [];
        foreach ($trie as $key => $value) {
            $keys[] = $key;
        }
        $this->assertSame(['1', '10', '1e1'], $keys);
        $this->assertSame('a', $trie->get('10'));
        $copy = unserialize(serialize($trie));
        $this->assertInstanceOf(Trie::class, $copy);
        $this->assertSame($keys, $copy->keys()->toArray());
    }

    public function testMissingKeys(): void
    {
        /** @var Trie<int|null> $trie */
        $trie = new Trie(['a' => null]);
        $this->assertNull($trie->get('a'));
        $this->assertNull($trie->getOr('a', 1));
        $this->assertSame(1, $trie->getOr('b', 1));
        $this->assertFalse($trie->remove('a')->has('a'));

        $this->expectException(KeyNotFoundException::class);
        $trie->get('a');
    }
}

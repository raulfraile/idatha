<?php

declare(strict_types=1);

namespace Idatha\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the examples of the documentation, and checks the results that they have in their comments.
 */
final class DocumentationTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function getFiles(): iterable
    {
        foreach (['README.md', ...glob(__DIR__.'/../doc/*.md') ?: []] as $file) {
            if ('benchmarks.md' !== basename($file)) {
                yield basename($file) => ['README.md' === $file ? __DIR__.'/../README.md' : $file];
            }
        }
    }

    #[DataProvider('getFiles')]
    public function testExamples(string $file): void
    {
        preg_match_all('/```php\n(.*?)```/s', (string) file_get_contents($file), $blocks);
        $uses = [];
        $code = '';
        foreach (explode("\n", implode("\n", $blocks[1])) as $line) {
            if (1 === preg_match('/^use .*;$/', $line)) {
                $uses[$line] = $line;
            } elseif (1 === preg_match('/^(\S.*);\s*\/\/ throws (\w+)$/', $line, $match)) {
                $code .= sprintf("\$check(static fn() => %s, new \\ReflectionClass(\\Idatha\\Exception\\%s::class));\n", $match[1], $match[2]);
            } elseif (1 === preg_match('/^(\S.*);\s*\/\/ (true|false|null|-?[\d.]+|\'.*\'|\[.*\])$/', $line, $match)) {
                $code .= sprintf("\$check(%s, %s);\n", $match[1], $match[2]);
            } else {
                $code .= $line."\n";
            }
        }

        $checks = 0;
        $check = function (mixed $actual, mixed $expected) use (&$checks): void {
            $checks++;
            if (!$expected instanceof \ReflectionClass) {
                $this->assertSame($expected, $actual, 'Example '.$checks);

                return;
            }
            $this->assertInstanceOf(\Closure::class, $actual);
            try {
                $actual();
            } catch (\Exception $e) {
                $this->assertSame($expected->getName(), $e::class);

                return;
            }
            $this->fail('It should throw '.$expected->getName());
        };
        // each file has its own namespace, as some of them declare classes
        $namespace = 'Example'.md5($file);
        eval('namespace '.$namespace.";\nuse DateTimeImmutable;\nuse Idatha;\n".implode("\n", $uses)."\n".$code);
        $this->assertGreaterThan(0, $checks);
    }
}

<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Docs;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Runs the PHP examples of the documentation. The examples of a page share their variables and
 * their imports, the ones for 1.x are left
 * out, and what an example writes is the code block after it.
 *
 * @internal
 */
#[Small]
final class DocsExamplesTest extends TestCase
{
    #[DataProvider('provideExamplesCases')]
    public function testExamples(array $examples): void
    {
        // the variables of the examples do not meet the ones of the test
        $run = static function (): \Generator {
            while (true) {
                eval(yield);
            }
        };
        $scope = $run();
        $scope->rewind();

        $imports = [];

        foreach ($examples as [$code, $output]) {
            // a page does not repeat its imports
            preg_match_all('/^use [\w\\\]+;$/m', $code, $matches);
            $imports = array_unique([...$imports, ...$matches[0]]);
            $code = implode("\n", $imports)."\n".str_replace($matches[0], '', $code);
            ob_start();

            try {
                $scope->send($code);
            } finally {
                $written = (string) ob_get_clean();
            }

            $this->assertSame($output, $written, $code);
        }
    }

    /**
     * @return iterable<string, array{list<array{string, string}>}>
     */
    public static function provideExamplesCases(): iterable
    {
        $root = \dirname(__DIR__, 2);

        foreach (['README.md', 'docs/index.md', 'docs/getting-started.md', 'docs/building.md', 'docs/importing.md', 'docs/loading.md', 'docs/transforming.md', 'docs/templates.md', 'docs/comparing.md', 'docs/splitting.md', 'docs/exporting.md', 'docs/upgrade/v2.md', 'skills/adf-tools/SKILL.md'] as $file) {
            preg_match_all('/^```php\n(.+?)^```$(?:\n\n^```(?!php)\w+\n(.+?)\n^```$)?/ms', (string) file_get_contents($root.'/'.$file), $matches, PREG_SET_ORDER);
            $examples = [];

            foreach ($matches as $match) {
                if (!str_starts_with($match[1], '// 1.x')) {
                    $examples[] = [$match[1], str_contains($match[1], 'echo ') ? $match[2] ?? '' : ''];
                }
            }

            yield $file => [$examples];
        }
    }
}

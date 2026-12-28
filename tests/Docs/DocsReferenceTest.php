<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Docs;

use DH\Adf\Node\Schema;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class DocsReferenceTest extends TestCase
{
    public function testGeneratedBlocksAreUpToDate(): void
    {
        $this->assertSame([], Reference::create()->outdated(\dirname(__DIR__, 2).'/docs', false), 'Run "composer docs:reference" and commit the changes.');
    }

    public function testEveryElementIsDocumented(): void
    {
        preg_match_all('/^### `(\w+)`$/m', (string) file_get_contents(\dirname(__DIR__, 2).'/docs/reference.md'), $matches);

        $this->assertEqualsCanonicalizing([...array_keys(Schema::NODES), ...array_keys(Schema::MARKS)], $matches[1]);
    }

    public function testLinksLeadSomewhere(): void
    {
        $root = \dirname(__DIR__, 2);
        $files = ['README.md', 'CONTRIBUTING.md', 'docs/index.md', 'docs/getting-started.md', 'docs/building.md', 'docs/importing.md', 'docs/loading.md', 'docs/transforming.md', 'docs/templates.md', 'docs/comparing.md', 'docs/splitting.md', 'docs/exporting.md', 'docs/reference.md', 'docs/upgrade/v2.md'];

        foreach ($files as $file) {
            preg_match_all('/\]\((?!https?:)([^)#\s]*)(?:#([^)]+))?\)/', (string) file_get_contents($root.'/'.$file), $links, PREG_SET_ORDER);

            foreach ($links as $link) {
                $target = '' === $link[1] ? $root.'/'.$file : \dirname($root.'/'.$file).'/'.$link[1];
                $this->assertFileExists($target, $file);

                if (isset($link[2])) {
                    $this->assertContains($link[2], $this->getAnchors($target), $file);
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    private function getAnchors(string $file): array
    {
        preg_match_all('/^#+ (.+)$/m', (string) file_get_contents($file), $headings);

        return array_map(static fn (string $heading): string => str_replace(' ', '-', (string) preg_replace('/[^\w\- ]/u', '', mb_strtolower($heading))), $headings[1]);
    }
}

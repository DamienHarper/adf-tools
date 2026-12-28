<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Splitter;

use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\Table;
use DH\Adf\Splitter\Section;
use DH\Adf\Splitter\SectionSplitter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class SectionSplitterTest extends TestCase
{
    public function testSplitAtTheHeadings(): void
    {
        $document = $this->createPage();
        $json = $document->toJson();
        $sections = new SectionSplitter()->split($document);

        $this->assertSame([
            ['', 'intro'],
            ['Guide > Install', 'run it'],
            ['Guide > Install > On Linux', 'apt'],
            ['Guide > Use', "read\n\nit"],
            ['FAQ', 'why?'],
        ], $this->describe($sections));
        $this->assertNotInstanceOf(Heading::class, $sections[0]->heading);
        $this->assertSame($document->getContent()[2], $sections[1]->heading);
        $this->assertSame($json, $document->toJson());
        $this->assertSame($document, $document->getContent()[0]->getParent());
    }

    public function testMaxLevel(): void
    {
        $this->assertSame([
            ['', 'intro'],
            ['Guide', "## **Install**\n\nrun it\n\n#### On Linux\n\napt\n\n## Use\n\nread\n\nit"],
            ['FAQ', "why?\n\n## Nothing"],
        ], $this->describe(new SectionSplitter(maxLevel: 1)->split($this->createPage())));
    }

    public function testLayoutsAndEmptyHeadings(): void
    {
        $document = new Document();
        $layout = $document->layoutSection();
        $layout->column(50)->heading(1)->text('Left')->end()->paragraph()->text('a');
        $layout->column(50)->heading(2)->text(' ')->end()->paragraph()->text('b')->end()->heading(2)->text('Right')->end()->paragraph()->text('c');

        $this->assertSame([['Left', "a\n\nb"], ['Left > Right', 'c']], $this->describe(new SectionSplitter()->split($document)));
    }

    public function testHeadingsInsideABlockAreAPartOfIt(): void
    {
        $document = new Document()->panel()->heading(1)->text('x')->end()->paragraph()->text('a')->end()->end();

        $this->assertSame([['', "> [!NOTE]\n> # x\n>\n> a"]], $this->describe(new SectionSplitter()->split($document)));
    }

    public function testUnknownNodes(): void
    {
        $json = '{"version":1,"type":"doc","content":[{"type":"future","content":[{"type":"text","text":"x"}]}]}';

        $this->assertSame($json, new SectionSplitter()->split(Document::fromJson($json))[0]->document->toJson());
    }

    public function testEmptyDocument(): void
    {
        $this->assertSame([], new SectionSplitter(maxLength: 10)->split(new Document()));
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideMaxLengthCases')]
    public function testMaxLength(Document $document, int $maxLength, array $expected): void
    {
        $sections = new SectionSplitter(maxLength: $maxLength)->split($document);

        $this->assertSame($expected, array_column($this->describe($sections), 1));
        $this->assertSame(range(1, \count($expected)), array_map(static fn (Section $section): int => $section->part, $sections));
    }

    public static function provideMaxLengthCases(): iterable
    {
        $paragraphs = new Document()->paragraph()->text('aaaa')->end()->paragraph()->text('bbbb')->end()->paragraph()->text('cccc')->end();

        yield 'everything fits' => [$paragraphs, 16, ["aaaa\n\nbbbb\n\ncccc"]];

        yield 'between two paragraphs' => [$paragraphs, 15, ["aaaa\n\nbbbb", 'cccc']];

        yield 'a paragraph is never cut' => [$paragraphs, 2, ['aaaa', 'bbbb', 'cccc']];

        yield 'numbers of a list go on' => [
            new Document()->paragraph()->text('x')->end()->orderedList()
                ->item()->paragraph()->text('one')->end()->end()
                ->item()->paragraph()->text('two')->end()->end()
                ->item()->paragraph()->text('three')->end()->end()
                ->end(),
            14,
            ['x', "1. one\n2. two", '3. three'],
        ];

        $table = new Document();
        $rows = $table->table()->row()->header()->paragraph()->text('N')->end()->end()->end();

        foreach (['a', 'b', 'c'] as $text) {
            $rows->row()->cell()->paragraph()->text($text);
        }

        yield 'header of a table is repeated' => [$table, 25, ["| N |\n| --- |\n| a |\n| b |", "| N |\n| --- |\n| c |"]];

        yield 'nested blocks' => [
            new Document()->expand('T')->bulletList()
                ->item()->paragraph()->text('one')->end()->end()
                ->item()->paragraph()->text('two')->end()->end()
                ->end()->end(),
            13,
            ["**T**\n\n- one", "**T**\n\n- two"],
        ];
    }

    public function testMergedCellsAreNotCut(): void
    {
        $document = new Document();
        $table = $document->table();
        $table->row()->cell(rowspan: 2)->paragraph()->text('a')->end()->end()->cell()->paragraph()->text('b');
        $table->row()->cell()->paragraph()->text('c');

        $this->assertCount(1, new SectionSplitter(maxLength: 1)->split($document));
    }

    public function testPartsAreIndependent(): void
    {
        $document = new Document();
        $table = $document->table();
        $table->row()->header()->paragraph()->text('N');
        $table->row()->cell()->paragraph()->text('a');
        $table->row()->cell()->paragraph()->text('b');

        foreach (new SectionSplitter(maxLength: 1)->split($document) as $section) {
            $part = $section->document->getContent()[0];
            $this->assertInstanceOf(Table::class, $part);
            $this->assertSame($part, $part->getContent()[0]->getParent());
            $this->assertCount(2, $part->getContent());
        }
    }

    public function testLength(): void
    {
        $document = new Document()->paragraph()->text('one two')->end()->paragraph()->text('three four')->end();
        $splitter = new SectionSplitter(maxLength: 2, length: static fn (string $text): int => str_word_count($text));

        $this->assertSame(['one two', 'three four'], array_column($this->describe($splitter->split($document)), 1));
    }

    #[DataProvider('provideInvalidOptionsCases')]
    public function testInvalidOptions(array $options): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SectionSplitter(...$options);
    }

    public static function provideInvalidOptionsCases(): iterable
    {
        yield 'level' => [['maxLevel' => 7]];

        yield 'length' => [['maxLength' => 0]];
    }

    private function createPage(): Document
    {
        return new Document()
            ->paragraph()->text('intro')->end()
            ->heading(1)->text('Guide')->end()
            ->heading(2)->strong('Install')->end()
            ->paragraph()->text('run it')->end()
            ->heading(4)->text('On ')->text('Linux')->end()
            ->paragraph()->text('apt')->end()
            ->heading(2)->text('Use')->end()
            ->paragraph()->text('read')->end()
            ->paragraph()->text('it')->end()
            ->heading(1)->text('FAQ')->end()
            ->paragraph()->text('why?')->end()
            ->heading(2)->text('Nothing')->end()
        ;
    }

    /**
     * @param list<Section> $sections
     *
     * @return list<array{string, string}>
     */
    private function describe(array $sections): array
    {
        return array_map(static fn (Section $section): array => [implode(' > ', $section->titles), new MarkdownExporter()->export($section->document)], $sections);
    }
}

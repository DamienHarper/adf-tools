<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter;

use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\TextColor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class MarkdownExporterTest extends TestCase
{
    #[DataProvider('provideBlocksCases')]
    public function testBlocks(string $content, string $markdown): void
    {
        $this->assertSame($markdown, new MarkdownExporter()->export(self::load($content)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideBlocksCases(): iterable
    {
        yield 'nothing' => ['', ''];

        yield 'empty paragraph' => ['{"type":"paragraph"}', ''];

        yield 'heading' => ['{"type":"heading","attrs":{"level":3},"content":[{"type":"text","text":"C #"}]}', '### C \#'];

        yield 'quote' => [
            '{"type":"blockquote","content":['.self::paragraph('a').','.self::paragraph('b').']}',
            "> a\n>\n> b",
        ];

        yield 'code block' => [
            '{"type":"codeBlock","attrs":{"language":"php"},"content":[{"type":"text","text":"echo 1;\n\n```\n"}]}',
            "````php\necho 1;\n\n```\n````",
        ];

        yield 'rule' => [self::paragraph('a').',{"type":"rule"}', "a\n\n---"];

        yield 'nested lists' => [
            '{"type":"bulletList","content":['
                .'{"type":"listItem","content":['.self::paragraph('one').',{"type":"orderedList","attrs":{"order":9},"content":['.self::item('nine').','.self::item('ten').']}]},'
                .self::item('two').']}',
            "- one\n\n  9. nine\n  10. ten\n\n- two",
        ];

        yield 'two lists in a row' => [
            '{"type":"bulletList","content":['.self::item('one').']},{"type":"bulletList","content":['.self::item('two').']}',
            "- one\n\n<!-- -->\n\n- two",
        ];

        yield 'tasks' => [
            '{"type":"taskList","attrs":{"localId":"l"},"content":['
                .'{"type":"taskItem","attrs":{"localId":"a","state":"DONE"},"content":[{"type":"text","text":"done"}]},'
                .'{"type":"taskList","attrs":{"localId":"m"},"content":[{"type":"taskItem","attrs":{"localId":"b","state":"TODO"},"content":[{"type":"text","text":"nested"}]}]}]}',
            "- [x] done\n  - [ ] nested",
        ];

        yield 'panel' => ['{"type":"panel","attrs":{"panelType":"error"},"content":['.self::paragraph('a').']}', "> [!CAUTION]\n> a"];

        yield 'expand' => ['{"type":"expand","attrs":{"title":"More *"},"content":['.self::paragraph('a').']}', "**More \\***\n\na"];

        yield 'table with a header' => [
            self::table(self::cell('A|B', 'tableHeader').','.self::cell('C', 'tableHeader'), self::cell('x').','.self::cell('y')),
            "| A\\|B | C |\n| --- | --- |\n| x | y |",
        ];

        yield 'table without header' => [self::table(self::cell('x').','.self::cell('y')), "|  |  |\n| --- | --- |\n| x | y |"];

        yield 'table with merged cells' => [
            self::table(self::cell('A', 'tableHeader', '{"colspan":2}'), self::cell('x', attributes: '{"rowspan":2}').','.self::cell('y'), self::cell('z')),
            "| A |  |\n| --- | --- |\n| x | y |\n|  | z |",
        ];

        yield 'blocks in a cell' => [
            self::table('{"type":"tableHeader","content":['.self::paragraph('a').',{"type":"bulletList","content":['.self::item('b').','.self::item('c').']},{"type":"codeBlock","content":[{"type":"text","text":"d\ne"}]}]}'),
            "| a<br>- b<br>- c<br>`d`<br>`e` |\n| --- |",
        ];

        yield 'card' => ['{"type":"blockCard","attrs":{"url":"https://example.com/a"}}', '[https://example.com/a](https://example.com/a)'];

        yield 'unknown node' => ['{"type":"brandNew","attrs":{"a":1},"content":['.self::paragraph('kept').']}', 'kept'];
    }

    #[DataProvider('provideTextsCases')]
    public function testTexts(string $content, string $markdown): void
    {
        $this->assertSame($markdown, new MarkdownExporter()->export(self::load('{"type":"paragraph","content":['.$content.']}')));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideTextsCases(): iterable
    {
        yield 'syntax in a text' => [self::text('*a* _b_ snake_case [c](d) `e` <b> ~f~'), '\*a\* \_b\_ snake_case \[c\](d) \`e\` \<b> \~f\~'];

        yield 'entity' => [self::text('&amp; & b'), '&amp;amp; & b'];

        yield 'start of a list' => [self::text('1. a'), '1\. a'];

        yield 'start of a heading' => [self::text('# a'), '\# a'];

        yield 'marks' => [
            self::text('a', '{"type":"strong"}').','.self::text(' ').','.self::text('b', '{"type":"em"}').','.self::text(' ').','.self::text('c', '{"type":"strike"}').','.self::text(' ').','.self::text('d', '{"type":"code"}'),
            '**a** _b_ ~~c~~ `d`',
        ];

        yield 'mark over several texts' => [
            self::text('a ', '{"type":"strong"}').','.self::text('b', '{"type":"em"},{"type":"strong"}').','.self::text(' c', '{"type":"strong"}'),
            '**a _b_ c**',
        ];

        yield 'spaces inside a mark' => [self::text('a').','.self::text(' b ', '{"type":"strong"}').','.self::text('c'), 'a **b** c'];

        yield 'mark in a word' => [self::text('a').','.self::text('b', '{"type":"em"}').','.self::text('c'), 'a*b*c'];

        yield 'mark that Markdown cannot delimit' => [self::text('a').','.self::text('(b)', '{"type":"strong"}').','.self::text('c'), 'a<strong>(b)</strong>c'];

        yield 'marks without syntax' => [
            self::text('a', '{"type":"underline"}').','.self::text('2', '{"type":"subsup","attrs":{"type":"sup"}}').','.self::text('b', '{"type":"textColor","attrs":{"color":"#ff0000"}}'),
            '<u>a</u><sup>2</sup>b',
        ];

        yield 'code with backticks' => [self::text('a`b`', '{"type":"code"}'), '`` a`b` ``'];

        yield 'link' => [
            self::text('a', '{"type":"link","attrs":{"href":"https://example.com/(b) c","title":"\"d\""}}'),
            '[a](https://example.com/%28b%29%20c "\"d\"")',
        ];

        yield 'unsafe link' => [self::text('a', '{"type":"link","attrs":{"href":"javascript:alert(1)"}}'), 'a'];

        yield 'line break' => [self::text('a').',{"type":"hardBreak"},'.self::text('b').',{"type":"hardBreak"}', "a\\\nb"];

        yield 'inline nodes' => [
            '{"type":"mention","attrs":{"id":"1","text":"@Jane_"}},'.self::text(' ').',{"type":"emoji","attrs":{"shortName":":smile:","text":"😄"}},'
                .self::text(' ').',{"type":"date","attrs":{"timestamp":"1735689600000"}},'.self::text(' ').',{"type":"status","attrs":{"text":"Done","color":"green"}},'
                .self::text(' ').',{"type":"inlineCard","attrs":{"url":"https://example.com/a"}}',
            '@Jane\_ 😄 2025-01-01 Done [https://example.com/a](https://example.com/a)',
        ];
    }

    public function testMediaAreLeftOutWithoutUrl(): void
    {
        $this->assertSame('', new MarkdownExporter()->export(self::load(self::media())));
    }

    public function testMediaUrl(): void
    {
        $exporter = new MarkdownExporter(mediaUrl: static fn (Media $media): string => 'https://example.com/'.$media->getId());

        $this->assertSame('![A \[picture\]](https://example.com/m1)', $exporter->export(self::load(self::media())));
    }

    public function testRenderers(): void
    {
        $exporter = new MarkdownExporter(renderers: [
            Mention::class => static fn (Mention $mention): string => '[~'.$mention->getId().']',
            TextColor::class => static fn (TextColor $mark, string $content): string => '<span style="color:'.$mark->getColor().'">'.$content.'</span>',
        ]);
        $document = self::load('{"type":"paragraph","content":[{"type":"mention","attrs":{"id":"jane"}},'.self::text(' ').','.self::text('a', '{"type":"textColor","attrs":{"color":"#ff0000"}}').']}');

        $this->assertSame('[~jane] <span style="color:#ff0000">a</span>', $exporter->export($document));
    }

    public function testExportsANode(): void
    {
        $exporter = new MarkdownExporter();

        $this->assertSame('a\*', $exporter->export(new Text('a*')));
        $this->assertSame('a', $exporter->export(self::load(self::paragraph('a'))->getContent()[0]));
    }

    private static function load(string $content): Document
    {
        return Document::fromJson('{"version":1,"type":"doc","content":['.str_replace("\n", '\n', $content).']}');
    }

    private static function text(string $text, string $marks = ''): string
    {
        return json_encode(['type' => 'text', 'text' => $text, 'marks' => json_decode('['.$marks.']')], JSON_THROW_ON_ERROR);
    }

    private static function paragraph(string $text): string
    {
        return '{"type":"paragraph","content":['.self::text($text).']}';
    }

    private static function item(string $text): string
    {
        return '{"type":"listItem","content":['.self::paragraph($text).']}';
    }

    private static function cell(string $text, string $type = 'tableCell', string $attributes = '{}'): string
    {
        return \sprintf('{"type":"%s","attrs":%s,"content":[%s]}', $type, $attributes, self::paragraph($text));
    }

    private static function table(string ...$rows): string
    {
        return '{"type":"table","content":['.implode(',', array_map(static fn (string $cells): string => '{"type":"tableRow","content":['.$cells.']}', $rows)).']}';
    }

    private static function media(): string
    {
        return '{"type":"mediaSingle","attrs":{"layout":"center"},"content":[{"type":"media","attrs":{"id":"m1","type":"file","collection":"c","alt":"A [picture]"}}]}';
    }
}

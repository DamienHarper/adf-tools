<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter;

use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class PlainTextExporterTest extends TestCase
{
    #[DataProvider('provideExportCases')]
    public function testExport(Document $document, string $text): void
    {
        $this->assertSame($text, new PlainTextExporter()->export($document));
    }

    /**
     * @return iterable<string, array{Document, string}>
     */
    public static function provideExportCases(): iterable
    {
        yield 'nothing' => [new Document(), ''];

        yield 'texts are written as is' => [
            new Document()
                ->heading(1)
                ->text('A *title*')
                ->end()
                ->paragraph()
                ->text('<b> & ')
                ->strong('strong')
                ->break()
                ->text('next line')
                ->end(),
            "A *title*\n\n<b> & strong\nnext line",
        ];

        yield 'lists' => [
            new Document()
                ->bulletlist()
                ->item()
                ->paragraph()
                ->text('one')
                ->end()
                ->orderedlist()
                ->item()
                ->paragraph()
                ->text('nested')
                ->end()
                ->end()
                ->end()
                ->end()
                ->item()
                ->paragraph()
                ->text('two')
                ->end()
                ->end()
                ->end(),
            "- one\n  1. nested\n- two",
        ];

        yield 'inline nodes' => [
            Document::fromJson('{"version":1,"type":"doc","content":[{"type":"paragraph","content":[
                {"type":"mention","attrs":{"id":"1"}},{"type":"text","text":" "},{"type":"emoji","attrs":{"shortName":":custom:"}},{"type":"text","text":" "},
                {"type":"date","attrs":{"timestamp":"1735689600000"}},{"type":"text","text":" "},{"type":"status","attrs":{"text":"Done","color":"green"}}
            ]}]}'),
            '@1 :custom: 2025-01-01 Done',
        ];

        yield 'table' => [
            Document::fromJson('{"version":1,"type":"doc","content":[{"type":"table","content":[
                {"type":"tableRow","content":[
                    {"type":"tableCell","attrs":{"rowspan":2},"content":[{"type":"paragraph","content":[{"type":"text","text":"a"}]},{"type":"paragraph","content":[{"type":"text","text":"b"}]}]},
                    {"type":"tableCell","content":[{"type":"paragraph","content":[{"type":"text","text":"c"}]}]}
                ]},
                {"type":"tableRow","content":[{"type":"tableCell","content":[{"type":"paragraph","content":[{"type":"text","text":"d"}]}]}]}
            ]}]}'),
            "a b | c\n | d",
        ];

        yield 'unknown node' => [
            Document::fromJson('{"version":1,"type":"doc","content":[{"type":"brandNew","content":[{"type":"paragraph","content":[{"type":"text","text":"kept"}]}]}]}'),
            'kept',
        ];
    }

    public function testLinkUrls(): void
    {
        $document = Document::fromJson('{"version":1,"type":"doc","content":[{"type":"paragraph","content":[
            {"type":"text","text":"the ","marks":[{"type":"link","attrs":{"href":"https://example.com/a"}}]},
            {"type":"text","text":"docs","marks":[{"type":"link","attrs":{"href":"https://example.com/a"}},{"type":"strong"}]},
            {"type":"text","text":", "},
            {"type":"text","text":"https://example.com/b","marks":[{"type":"link","attrs":{"href":"https://example.com/b"}}]},
            {"type":"text","text":", "},
            {"type":"text","text":"unsafe","marks":[{"type":"link","attrs":{"href":"javascript:alert(1)"}}]}
        ]}]}');

        $this->assertSame('the docs, https://example.com/b, unsafe', new PlainTextExporter()->export($document));
        $this->assertSame('the docs (https://example.com/a), https://example.com/b, unsafe', new PlainTextExporter(includeLinkUrls: true)->export($document));
    }

    public function testRenderers(): void
    {
        $exporter = new PlainTextExporter(renderers: [Mention::class => static fn (Mention $mention): string => 'user '.$mention->getId()]);

        $this->assertSame('user 1', $exporter->export(new Mention('1', '@Jane')));
        $this->assertSame('a', $exporter->export(new Text('a')));
    }
}

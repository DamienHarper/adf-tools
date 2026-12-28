<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Importer;

use DH\Adf\Enum\PanelType;
use DH\Adf\Enum\StatusColor;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Enum\TaskState;
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;
use Dom\Element;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class HtmlImporterTest extends TestCase
{
    #[DataProvider('provideImportCases')]
    public function testImport(string $html, Document $expected): void
    {
        $this->assertJsonStringEqualsJsonString($expected->toJson(), new HtmlImporter()->import($html)->toJson());
    }

    public static function provideImportCases(): iterable
    {
        $document = static fn (): Document => new Document();

        // texts
        yield 'nothing' => ['', $document()];

        yield 'text alone' => ['Hello', $document()->paragraph()->text('Hello')->end()];

        yield 'whole page' => [
            '<!DOCTYPE html><html><head><title>T</title><style>p {}</style></head><body><!-- c --><p>é</p><script>x()</script></body></html>',
            $document()->paragraph()->text('é')->end(),
        ];

        yield 'spaces' => [
            "<div>\n  <p>\n  a\n <b> b </b> c<br>\n d </p>\n</div>",
            $document()->paragraph()->text('a ')->strong('b ')->text('c')->break()->text('d')->end(),
        ];

        yield 'empty paragraphs' => ['<p>&nbsp;</p><p></p><p><br></p><p>a<br></p>', $document()->paragraph()->text('a')->end()];

        yield 'texts between blocks' => [
            'a<p>b</p>c<div>d<div>e</div></div>',
            $document()->paragraph()->text('a')->end()->paragraph()->text('b')->end()->paragraph()->text('c')->end()->paragraph()->text('d')->end()->paragraph()->text('e')->end(),
        ];

        yield 'marks' => [
            '<strong>a</strong><i>b</i><ins>c</ins><del>d</del><kbd>e  f</kbd><sub>g</sub><sup>h</sup><mark>i</mark>',
            $document()->paragraph()->strong('a')->em('b')->underline('c')->strike('d')->code('e  f')->sub('g')->sup('h')->backgroundColor('i', '#ffff00')->end(),
        ];

        yield 'code allows a link only' => [
            '<b><a href="https://example.com"><code>a</code></a></b>',
            $document()->paragraph()->text('a', new Code(), new Link('https://example.com'))->end(),
        ];

        yield 'marks around blocks' => ['<b><p>a</p><p>b</p></b>', $document()->paragraph()->strong('a')->end()->paragraph()->strong('b')->end()];

        yield 'links' => [
            '<a href=" https://example.com/a&#10;b " title="T">a</a> <a href="/b">b</a> <a href="JavaScript:alert(1)">c</a> <a href="data:text/html,x">d</a> <a name="e">e</a>',
            $document()->paragraph()->link('a', 'https://example.com/ab', 'T')->text(' ')->link('b', '/b')->text(' c d e')->end(),
        ];

        yield 'styles' => [
            '<span style="font-weight: 700; font-style: italic">a</span><span style="text-decoration: underline line-through">b</span><span style="vertical-align: super">c</span>',
            $document()->paragraph()->text('a', new Em(), new Strong())->text('b', ...array_reverse([new Underline(), new Strike()]))->sup('c')->end(),
        ];

        yield 'colors' => [
            '<span style="color: RGB(255, 86, 48)">a</span><span style="color:hsl(0, 100%, 50%)">b</span><font color="green">c</font><span style="background-color:#fea8">d</span><span style="color: var(--x)">e</span>',
            $document()->paragraph()->color('a', '#ff5630')->color('b', '#ff0000')->color('c', '#008000')->backgroundColor('d', '#ffeeaa')->text('e')->end(),
        ];

        yield 'default colors' => [
            '<p style="color: #000; background: white"><span style="color: rgb(0, 0, 0); background-color: rgba(0, 0, 0, 0)">a</span></p>',
            $document()->paragraph()->text('a')->end(),
        ];

        yield 'Google Docs' => [
            '<b style="font-weight:normal;" id="docs-internal-guid-1"><p dir="ltr"><span style="font-weight:400;color:#000000">a </span><span style="font-weight:700">b</span><a href="https://example.com"><span style="text-decoration:underline">c</span></a></p></b>',
            $document()->paragraph()->text('a ')->strong('b')->link('c', 'https://example.com')->end(),
        ];

        yield 'left out' => ['<p hidden>a</p><p style="display:none">b</p><p>c<svg><text>d</text></svg><textarea>e</textarea></p>', $document()->paragraph()->text('c')->end()];

        // blocks
        yield 'headings and rules' => [
            '<h1>a</h1><hr><h6 align="center">b</h6>',
            $document()->heading(1)->text('a')->end()->rule()->end()->heading(6)->align('center')->text('b')->end(),
        ];

        yield 'alignment' => [
            '<div style="text-align: right">a<p>b</p><p style="text-align: left">c</p></div><ul style="text-align:center"><li>d</li></ul>',
            $document()->paragraph()->align('end')->text('a')->end()->paragraph()->align('end')->text('b')->end()->paragraph()->text('c')->end()->bulletList()->item()->paragraph()->text('d')->end()->end()->end(),
        ];

        yield 'code' => [
            "<pre><code class=\"hljs language-php\"><span>echo</span> 1;\n\n  2;\n</code></pre><div class=\"highlight highlight-source-js\"><pre>a<br>b</pre></div><pre></pre>",
            $document()->codeBlock('php')->text("echo 1;\n\n  2;")->end()->codeBlock('js')->text("a\nb")->end()->codeBlock()->end(),
        ];

        yield 'details' => [
            '<details><summary><b>T</b></summary>a<details>b</details></details>',
            $document()->expand('T')->paragraph()->text('a')->end()->nestedExpand()->paragraph()->text('b')->end()->end()->end(),
        ];

        yield 'definitions' => ['<dl><dt>a</dt><dd>b</dd></dl>', $document()->paragraph()->strong('a')->end()->paragraph()->text('b')->end()];

        // lists
        yield 'lists' => [
            '<ul><li>a<ol start="3"><li><p>b</p><p>c</p></li></ol></li><li></li></ul>',
            $document()->bulletList()->item()->paragraph()->text('a')->end()->orderedList(3)->item()->paragraph()->text('b')->end()->paragraph()->text('c')->end()->end()->end()->end()->item()->paragraph()->end()->end()->end(),
        ];

        yield 'list in a list' => [
            '<ul><li>a</li><ul><li>b</li></ul></ul><ul></ul>',
            $document()->bulletList()->item()->paragraph()->text('a')->end()->bulletList()->item()->paragraph()->text('b')->end()->end()->end()->end()->end(),
        ];

        yield 'tasks' => [
            '<ul><li><input type="checkbox" checked> a<ul><li><label><input type="checkbox"></label><p>b</p></li></ul></li></ul>',
            $document()->taskList()->item(TaskState::Done)->text('a')->end()->taskList()->item()->text('b')->end()->end()->end(),
        ];

        yield 'tasks of Tiptap' => [
            '<ul data-type="taskList"><li data-checked="true"><div><p>a</p></div></li><li data-checked="false"><div><p>b</p></div></li></ul>',
            $document()->taskList()->item(TaskState::Done)->text('a')->end()->item()->text('b')->end()->end(),
        ];

        yield 'tasks among other items' => [
            '<ul><li><input type="checkbox"> a<pre>b</pre></li><li>c</li></ul>',
            $document()->bulletList()
                ->item()->taskList()->item()->text('a')->end()->end()->codeBlock()->text('b')->end()->end()
                ->item()->paragraph()->text('c')->end()->end()
                ->end(),
        ];

        // tables
        yield 'table' => [
            '<table><caption>T</caption><thead><tr><th style="text-align:center">a</th><th></th></tr></thead><tbody><tr><td colspan="2" rowspan="1" bgcolor="#ff0000" style="vertical-align: top"><p>b</p><ul><li>c</li></ul></td></tr></tbody></table>',
            $document()->paragraph()->text('T')->end()->table()
                ->row()->header()->paragraph()->align('center')->text('a')->end()->end()->header()->paragraph()->end()->end()->end()
                ->row()->cell('#ff0000', 2, valign: 'top')->paragraph()->text('b')->end()->bulletList()->item()->paragraph()->text('c')->end()->end()->end()->end()->end()
                ->end(),
        ];

        // media
        yield 'images' => [
            '<p>a <img src="https://example.com/a.png" alt="A" width="10" height="20.5px"> b <a href="https://example.com"><img src="//example.com/b.png"></a></p>',
            $document()->paragraph()->text('a')->end()
                ->mediaSingle('center')->externalMedia('https://example.com/a.png', 'A', 10, 20)->end()->end()
                ->paragraph()->text('b')->end()
                ->append(new MediaSingle('center')->append(Media::external('https://example.com/b.png')->mark(new Link('https://example.com')))),
        ];

        yield 'images without address on the web' => [
            '<img src="a.png" alt="A"> <img src="data:image/png;base64,AA" alt="B"> <img class="emoji" src="https://example.com/1.png" alt="🎉"><img src="https://example.com/pixel" width="1" height="1">',
            $document()->paragraph()->text('A B 🎉')->end(),
        ];

        yield 'figure' => [
            '<figure><img src="https://example.com/a.png"><figcaption>a <b>b</b></figcaption></figure>',
            $document()->mediaSingle('center')->externalMedia('https://example.com/a.png')->end()->caption()->text('a ')->strong('b')->end()->end(),
        ];

        yield 'figure without image' => [
            '<figure><blockquote>a</blockquote><figcaption>b</figcaption></figure>',
            $document()->blockquote()->paragraph()->text('a')->end()->end()->paragraph()->text('b')->end(),
        ];

        yield 'alert of GitHub' => [
            '<div class="markdown-alert markdown-alert-caution"><p class="markdown-alert-title"><svg></svg>Caution</p><p>a</p></div>',
            $document()->panel(PanelType::Error)->paragraph()->text('a')->end()->end(),
        ];

        // what the schema does not allow
        yield 'heading in a list' => [
            '<ul><li><h2>a <code>b</code> <b>c</b></h2>d</li></ul>',
            $document()->bulletList()->item()->paragraph()->strong('a ')->code('b')->strong(' c')->end()->paragraph()->text('d')->end()->end()->end(),
        ];

        yield 'quote in a list and in a quote' => [
            '<ul><li><blockquote>a</blockquote></li></ul><blockquote>b<blockquote>c</blockquote></blockquote>',
            $document()->bulletList()->item()->paragraph()->text('a')->end()->end()->end()->blockquote()->paragraph()->text('b')->end()->paragraph()->text('c')->end()->end(),
        ];

        yield 'table in a numbered list' => [
            '<ol><li>a</li><li>b<table><tr><td>c</td></tr></table>d</li><li>e</li></ol>',
            $document()
                ->orderedList()->item()->paragraph()->text('a')->end()->end()->item()->paragraph()->text('b')->end()->end()->end()
                ->table()->row()->cell()->paragraph()->text('c')->end()->end()->end()->end()
                ->paragraph()->text('d')->end()
                ->orderedList(3)->item()->paragraph()->text('e')->end()->end()->end(),
        ];

        yield 'rule in a quote' => [
            '<blockquote>a<hr>b</blockquote>',
            $document()->blockquote()->paragraph()->text('a')->end()->end()->rule()->end()->blockquote()->paragraph()->text('b')->end()->end(),
        ];

        yield 'table in a table' => [
            '<table><tr><td><table><tr><td>a</td><td>b</td></tr><tr><td>c</td></tr></table></td><td><table><tr><td><h2>d</h2></td><td>e</td></tr></table></td></tr></table>',
            $document()->table()->row()
                ->cell()->paragraph()->text('a | b')->end()->paragraph()->text('c')->end()->end()
                ->cell()->heading(2)->text('d')->end()->paragraph()->text('e')->end()->end()
                ->end()->end(),
        ];

        yield 'details in a list' => [
            '<ul><li><details><summary>T</summary>a</details></li></ul>',
            $document()->bulletList()->item()->paragraph()->strong('T')->end()->paragraph()->text('a')->end()->end()->end(),
        ];

        yield 'image in a heading' => [
            '<h2>a <img src="https://example.com/a.png"> b</h2>',
            $document()->heading(2)->text('a')->end()->mediaSingle('center')->externalMedia('https://example.com/a.png')->end()->end()->heading(2)->text('b')->end(),
        ];
    }

    public function testWhatTheHtmlExporterWritesIsReadBack(): void
    {
        $document = new Document()
            ->panel(PanelType::Success)->paragraph()->text('panel')->end()->end()
            ->panel(PanelType::Custom, panelIconText: '🎉', panelColor: '#deebff')->paragraph()->text('custom')->end()->end()
            ->paragraph()
                ->status('Done', StatusColor::Green)->text(' ')->status('Custom', '#ff5630')->emoji('tada', text: '🎉')
                ->date(new \DateTimeImmutable('2026-12-28'))->inlineCard('https://example.com')
            ->end()
            ->blockCard('https://example.com/1')
            ->embedCard('https://example.com/2')
            ->decisionList()->item()->text('decision')->end()->end()
            ->layoutSection()
                ->column(33.5)->paragraph()->text('left')->end()->end()
                ->column(66.5, 'middle')->paragraph()->text('right')->end()->end()
            ->end()
            ->table(TableLayout::Wide, true, 600)
                ->row()->header()->paragraph()->text('a')->end()->end()->end()
                ->row()->cell()->paragraph()->text('b')->end()->end()->end()
            ->end()
            ->mediaSingle('wide')->externalMedia('https://example.com/a.png', 'A', 10, 20)->end()->caption()->text('caption')->end()->end()
        ;

        $this->assertJsonStringEqualsJsonString($document->toJson(), new HtmlImporter()->import(new HtmlExporter(includeMedia: true)->export($document))->toJson());
    }

    public function testImagesCanBeLeftOut(): void
    {
        $document = new HtmlImporter(includeMedia: false)->import('<p>a <img src="https://example.com/a.png" alt="A"><img src="https://example.com/b.png"></p>');

        $this->assertSame(new Document()->paragraph()->text('a A')->end()->toJson(), $document->toJson());
    }

    public function testCustomReaders(): void
    {
        $importer = new HtmlImporter(readers: [
            'span.mention' => static fn (Element $element): ?Mention => null === $element->getAttribute('data-id') ? null : new Mention($element->getAttribute('data-id'), $element->textContent),
            'x-line' => static fn (): array => [new Rule(), new Text('after'), new Hardbreak(), new Text('it')],
            'li.gone, footer' => static fn (): array => [],
        ]);

        $this->assertJsonStringEqualsJsonString(
            new Document()
                ->paragraph()->text('Hi ')->mention('42', '@Luke')->text(' @Leia')->end()
                ->rule()->end()
                ->paragraph()->text('after')->break()->text('it')->end()
                ->bulletList()->item()->paragraph()->text('a')->end()->end()->end()
                ->toJson(),
            $importer->import('<p>Hi <span class="mention" data-id="42">@Luke</span> <span class="mention">@Leia</span></p><x-line></x-line><ul><li>a</li><li class="gone">b</li></ul><footer>c</footer>')->toJson(),
        );
    }

    public function testACustomReaderReturnsNodes(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('The reader of "b" has to return a node, a list of nodes or null.');

        new HtmlImporter(readers: ['b' => static fn (): string => 'x'])->import('<b>a</b>');
    }

    public function testDeepContentsAreImported(): void
    {
        foreach (['<ul><li>', '<ol><li>a', '<blockquote>', '<div>', '<b>', '<details>', '<table><tr><td>'] as $tags) {
            $document = new HtmlImporter()->import(str_repeat($tags, 1_000).'end');

            $this->assertStringContainsString('end', $document->toJson(), $tags);
        }
    }

    public function testInvalidCharactersAreReplaced(): void
    {
        $this->assertSame("a\u{FFFD}b", json_decode(new HtmlImporter()->import("a\xFFb")->toJson(), true)['content'][0]['content'][0]['text']);
    }

    public function testColorsOfTheTextsStayInTheLinks(): void
    {
        $this->assertJsonStringEqualsJsonString(
            new Document()->paragraph()->text('a', new Link('https://example.com'), new TextColor('#ff0000'))->end()->toJson(),
            new HtmlImporter()->import('<span style="color:red"><a href="https://example.com">a</a></span>')->toJson(),
        );
    }
}

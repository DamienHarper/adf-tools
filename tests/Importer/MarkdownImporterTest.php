<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Importer;

use DH\Adf\Enum\PanelType;
use DH\Adf\Enum\TaskState;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Strong;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class MarkdownImporterTest extends TestCase
{
    #[DataProvider('provideImportCases')]
    public function testImport(string $markdown, Document $expected): void
    {
        $this->assertJsonStringEqualsJsonString($expected->toJson(), new MarkdownImporter()->import($markdown)->toJson());
    }

    public static function provideImportCases(): iterable
    {
        $document = static fn (): Document => new Document();

        yield 'nothing' => ['', $document()];

        yield 'texts' => [
            "## Title\n\nHello **world _!_** ~~x~~ `a  b`\nsame line  \nnext line\\\nlast",
            $document()->heading(2)->text('Title')->end()->paragraph()
                ->text('Hello ')->strong('world ')->text('!', new Em(), new Strong())->text(' ')->strike('x')->text(' ')->code('a  b')
                ->text(' same line')->break()->text('next line')->break()->text('last')->end(),
        ];

        yield 'HTML' => [
            'H<sub>2</sub>O <u>u</u> x<strong>y</strong>z <kbd>Ctrl</kbd> <script>alert(1)</script>',
            $document()->paragraph()->text('H')->sub('2')->text('O ')->underline('u')->text(' x')->strong('y')->text('z ')->code('Ctrl')->text(' <script>alert(1)</script>')->end(),
        ];

        yield 'links' => [
            '[a](https://example.com "T") https://example.com/b [c](javascript:alert(1)) <me@example.com>',
            $document()->paragraph()->link('a', 'https://example.com', 'T')->text(' ')->link('https://example.com/b', 'https://example.com/b')->text(' c ')->link('me@example.com', 'mailto:me@example.com')->end(),
        ];

        yield 'image' => ['![A](https://example.com/a.png)', $document()->mediaSingle('center')->externalMedia('https://example.com/a.png', 'A')->end()->end()];

        yield 'code' => ["```php startline=3\necho 1;\n```\n\n    a", $document()->codeBlock('php')->text('echo 1;')->end()->codeBlock()->text('a')->end()];

        yield 'tasks' => [
            "- [x] a\n  - [ ] b\n- [ ] c",
            $document()->taskList()->item(TaskState::Done)->text('a')->end()->taskList()->item()->text('b')->end()->end()->item()->text('c')->end()->end(),
        ];

        yield 'table' => [
            "| a | b |\n|---|--:|\n| 1<br>2 | 3 |",
            $document()->table()
                ->row()->header()->paragraph()->text('a')->end()->end()->header()->paragraph()->align('end')->text('b')->end()->end()->end()
                ->row()->cell()->paragraph()->text('1')->break()->text('2')->end()->end()->cell()->paragraph()->align('end')->text('3')->end()->end()->end()
                ->end(),
        ];

        yield 'table with an empty header' => [
            "| | |\n|---|---|\n| a | b |",
            $document()->table()->row()->cell()->paragraph()->text('a')->end()->end()->cell()->paragraph()->text('b')->end()->end()->end()->end(),
        ];

        yield 'alerts' => [
            "> [!WARNING]\n> a\n>\n> - b\n\n> [!note]\n\n> [!OTHER]\n> c\n\n> [!TIP] d",
            $document()
                ->panel(PanelType::Warning)->paragraph()->text('a')->end()->bulletList()->item()->paragraph()->text('b')->end()->end()->end()->end()
                ->panel(PanelType::Info)->paragraph()->end()->end()
                ->blockquote()->paragraph()->text('[!OTHER] c')->end()->end()
                ->blockquote()->paragraph()->text('[!TIP] d')->end()->end(),
        ];

        yield 'escaped alerts' => [
            "> \\[!NOTE\\]\n\n- > \\[!TIP]\n  > a\n\n>     \\[!TIP]",
            $document()
                ->blockquote()->paragraph()->text('[!NOTE]')->end()->end()
                ->bulletList()->item()->paragraph()->text('[!TIP] a')->end()->end()->end()
                ->blockquote()->codeBlock()->text('\[!TIP]')->end()->end(),
        ];

        yield 'details' => [
            "<details><summary>More</summary>\n\n- **a**\n\n</details>",
            $document()->expand('More')->bulletList()->item()->paragraph()->strong('a')->end()->end()->end()->end(),
        ];
    }

    public function testPanelsAreReadBack(): void
    {
        $document = new Document();

        foreach ([PanelType::Info, PanelType::Note, PanelType::Tip, PanelType::Warning, PanelType::Error] as $type) {
            $document->panel($type)->paragraph()->text('a')->end();
        }

        $this->assertSame($document->toJson(), new MarkdownImporter()->import(new MarkdownExporter()->export($document))->toJson());
    }

    public function testConverterCanBeReplaced(): void
    {
        $importer = new MarkdownImporter(new GithubFlavoredMarkdownConverter(['renderer' => ['soft_break' => "<br>\n"]]));

        $this->assertJsonStringEqualsJsonString(
            new Document()->panel(PanelType::Info)->paragraph()->text('a')->break()->text('b')->end()->end()->toJson(),
            $importer->import("> [!NOTE]\n> a\n> b")->toJson(),
        );
    }

    public function testOptions(): void
    {
        $importer = new MarkdownImporter(includeMedia: false, readers: ['code' => static fn (): Mention => new Mention('42')]);

        $this->assertJsonStringEqualsJsonString(
            new Document()->paragraph()->text('A ')->mention('42')->end()->toJson(),
            $importer->import('![A](https://example.com/a.png) `x`')->toJson(),
        );
    }

    public function testInvalidCharactersAreReplaced(): void
    {
        $this->assertStringContainsString('"text":"a?b"', new MarkdownImporter()->import("a\xFFb")->toJson());
    }

    public function testDeepContentsAreImported(): void
    {
        foreach (['> ', '- ', '**', '[', '<b>'] as $syntax) {
            $this->assertStringContainsString('end', new MarkdownImporter()->import(str_repeat($syntax, 2_000).'end')->toJson(), $syntax);
        }
    }
}

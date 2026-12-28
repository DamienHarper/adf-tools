<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Importer;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Importer\HtmlImporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Tests\Schema\AdfSchema;
use JsonSchema\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Imports random contents, where any element is in any other one: the documents are always valid, and importing their HTML
 * export gives them back.
 *
 * ADF_FUZZ sets the number of contents of each kind, and ADF_FUZZ_SEED the first of them.
 *
 * @internal
 */
#[Small]
final class ImporterFuzzTest extends TestCase
{
    private const array TEXTS = ['a', ' b ', "\n", ' ', 'c d', '&nbsp;', '&lt;', '*', '😀'];

    private const array ELEMENTS = [
        'p', 'div', 'h2', 'ul', 'ol', 'li', 'blockquote', 'table', 'tr', 'td', 'pre', 'details', 'summary', 'figure', 'figcaption', 'dl', 'dt', 'dd',
        'b', 'i', 'u', 's', 'code', 'sub', 'a href="https://example.com"', 'a href="javascript:x"', 'ol start="3"', 'td colspan="2" style="background: red"',
        'span style="color: red; font-weight: bold"', 'span style="background: #ff0; vertical-align: super"', 'div style="text-align: center"',
        'p align="right"', 'div class="adf-panel adf-panel-note"', 'span class="adf-status adf-status-blue"', 'ul class="adf-decision-list"',
        'div class="adf-layout"', 'div class="adf-layout-column"',
    ];

    /** Elements which are only read as such inside another one. */
    private const array NESTED = [['ul', 'li'], ['ol', 'li'], ['table', 'tr', 'td'], ['table', 'tr', 'th'], ['ul class="adf-decision-list"', 'li']];

    private const array VOID = [
        '<br>', '<hr>', '<img src="https://example.com/i.png" alt="i">', '<img src="i.png" alt="i">', '<input type="checkbox">',
        '<a class="adf-inline-card" href="https://example.com">c</a>', '<div class="adf-embed-card"><a href="https://example.com">c</a></div>',
        '<ul><li><input type="checkbox" checked>', '<ul><li><input type="checkbox">',
    ];

    private const array LINES = [
        '# h', '- a', '- [ ] a', '- [x] **a**', '1. a', '3. a', '> a', '> [!TIP]', '```php', '| a | b |', '|---|:-:|', '| 1 |', '---', 'a *b* `c`', '', '',
        '![i](https://example.com/i.png)', '<details><summary>s</summary>', '</details>', '<b>', 'a  ', 'a\\', '## ', '[l](https://example.com "t")', '<br>',
    ];

    #[DataProvider('provideDocumentsAreValidCases')]
    public function testDocumentsAreValid(string $kind): void
    {
        $first = (int) (getenv('ADF_FUZZ_SEED') ?: 0);
        $schema = json_decode(file_get_contents(AdfSchema::FILE));
        $validator = new Validator();

        for ($seed = $first; $seed < $first + (int) (getenv('ADF_FUZZ') ?: 60); ++$seed) {
            mt_srand($seed);
            $content = 'Html' === $kind ? $this->createHtml() : $this->createMarkdown();
            $document = 'Html' === $kind ? new HtmlImporter()->import($content) : new MarkdownImporter()->import($content);
            $message = \sprintf("%s, seed %d\n%s\n%s", $kind, $seed, $content, $document->toJson());

            $validator->reset();
            $value = json_decode($document->toJson());
            $validator->validate($value, $schema);
            $this->assertSame([], $validator->getErrors(), $message);

            $this->assertInstanceOf(Document::class, Document::fromJson($document->toJson(), strict: true));
            $this->assertSame($document->toJson(), new HtmlImporter()->import(new HtmlExporter(includeMedia: true)->export($document))->toJson(), $message);
        }
    }

    public static function provideDocumentsAreValidCases(): iterable
    {
        yield ['Html'];

        yield ['Markdown'];
    }

    private function createHtml(int $depth = 0): string
    {
        $html = '';

        for ($i = mt_rand(1, 3); $i > 0; --$i) {
            $kind = mt_rand(0, 9);

            if ($kind < 3 || $depth > 3) {
                $html .= self::TEXTS[array_rand(self::TEXTS)];
            } elseif (3 === $kind) {
                $html .= self::VOID[array_rand(self::VOID)];
            } else {
                $elements = $kind < 6 ? self::NESTED[array_rand(self::NESTED)] : [self::ELEMENTS[array_rand(self::ELEMENTS)]];
                $html .= '<'.implode('><', $elements).'>'.$this->createHtml($depth + 1);

                // an element left open is closed by the parser
                if (mt_rand(0, 5) > 0) {
                    $html .= implode('', array_map(static fn (string $element): string => '</'.explode(' ', $element)[0].'>', array_reverse($elements)));
                }
            }
        }

        return $html;
    }

    private function createMarkdown(): string
    {
        $markdown = '';

        for ($i = mt_rand(1, 12); $i > 0; --$i) {
            $markdown .= ['', '', '', '  ', '   ', '    ', '> ', '- '][mt_rand(0, 7)].self::LINES[array_rand(self::LINES)]."\n";
        }

        return $markdown;
    }
}

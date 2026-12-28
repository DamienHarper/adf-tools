<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Demo;

use DH\Adf\Demo\HtmlFormatter;
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Node\Block\Document;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class HtmlFormatterTest extends TestCase
{
    private const string BLOCKS = '/^(blockquote|body|details|div|fig\w+|h\d|hr|li|ol|p|pre|summary|table|tbody|td|th|tr|ul)$/';

    public function testFormat(): void
    {
        $html = <<<'HTML'
            <div class="adf-container"><p>Hello <strong>big</strong> <em>world</em></p><ul><li><p>one</p></li><li><p>two</p><ol><li><p>three</p></li></ol></li></ul><pre><code>a
              b</code></pre><hr><ul><li><input type="checkbox" disabled> task<p>more</p></li></ul></div>
            HTML;

        $this->assertSame(<<<'HTML'
            <div class="adf-container">
                <p>Hello <strong>big</strong> <em>world</em></p>
                <ul>
                    <li><p>one</p></li>
                    <li>
                        <p>two</p>
                        <ol>
                            <li><p>three</p></li>
                        </ol>
                    </li>
                </ul>
                <pre><code>a
              b</code></pre>
                <hr>
                <ul>
                    <li>
                        <input type="checkbox" disabled> task
                        <p>more</p>
                    </li>
                </ul>
            </div>
            HTML, new HtmlFormatter()->format($html));
    }

    /**
     * @param list<array<string, mixed>> $samples nodes of a type, valid for the ADF schema
     */
    #[DataProviderExternal(CodeGeneratorTest::class, 'provideEveryNodeAndMarkCases')]
    public function testEveryNodeAndMark(array $samples): void
    {
        foreach ($samples as $sample) {
            $this->assertSameContent(Document::fromJson(json_encode($sample, JSON_THROW_ON_ERROR)));
        }
    }

    public function testExamples(): void
    {
        foreach (['issue', 'page', 'unknown'] as $example) {
            $this->assertSameContent(Document::fromJson((string) file_get_contents(\dirname(__DIR__, 2).'/demo/examples/'.$example.'.json')));
        }
    }

    public function testTagInAnAttribute(): void
    {
        $document = new Document()->paragraph()->link('a > b', 'https://example.com', '<p> & "x"')->end();

        $this->assertSameContent($document);
    }

    public function testHighlight(): void
    {
        $this->assertSame(
            '<span class="line" style="--indent: 0"><span class="tag">&lt;p</span><span class="tag">&gt;</span>'."\n</span>"
            .'<span class="line" style="--indent: 4">    <span class="tag">&lt;a</span> href=<span class="value">&quot;x&gt;y&quot;</span><span class="tag">&gt;</span>1 &amp;lt; 2</span>',
            new HtmlFormatter()->highlight("<p>\n    <a href=\"x>y\">1 &lt; 2"),
        );
    }

    private function assertSameContent(Document $document): void
    {
        $html = new HtmlExporter(includeMedia: true)->export($document);
        $formatter = new HtmlFormatter();
        $formatted = $formatter->format($html);

        $this->assertSame(self::normalize($html), self::normalize($formatted), $formatted);
        // the highlighted code shows this HTML, and nothing else
        $this->assertSame($formatted, html_entity_decode(strip_tags($formatter->highlight($formatted)), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * Removes the white space a browser ignores: at the start and at the end of a block, and next to one.
     */
    private static function normalize(string $html): string
    {
        $body = HTMLDocument::createFromString('<!doctype html><body>'.$html, LIBXML_NOERROR)->body;
        self::assertNotNull($body);
        self::trim($body);

        return $body->innerHTML;
    }

    private static function trim(Element $element): void
    {
        foreach (iterator_to_array($element->childNodes) as $node) {
            if ($node instanceof Element && 'pre' !== $node->localName) {
                self::trim($node);
            } elseif ($node instanceof Text) {
                $isBlock = self::isBlock($element);
                $text = (!$node->previousSibling instanceof Node && $isBlock) || self::isBlock($node->previousSibling) ? mb_ltrim($node->data, " \n") : $node->data;
                $node->data = (!$node->nextSibling instanceof Node && $isBlock) || self::isBlock($node->nextSibling) ? mb_rtrim($text, " \n") : $text;

                if ('' === $node->data) {
                    $node->remove();
                }
            }
        }
    }

    private static function isBlock(?Node $node): bool
    {
        return $node instanceof Element && 1 === preg_match(self::BLOCKS, $node->localName);
    }
}

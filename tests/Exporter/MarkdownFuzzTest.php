<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Importer\MarkdownImporter;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use Dom\Element;
use Dom\HTMLDocument;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Exports random documents to Markdown, full of characters which have a meaning in Markdown, and compares what a parser
 * reads with the HTML export: same blocks, same texts, same marks. The importer has to read them back too.
 *
 * ADF_FUZZ sets the number of documents of each kind, and ADF_FUZZ_SEED the first of them.
 *
 * @internal
 */
#[Small]
final class MarkdownFuzzTest extends TestCase
{
    private const array TOKENS = [
        'a', 'b', 'word', 'é', '1', '1.', '2)', ' ', ' ', ' ', '  ', '*', '**', '_', '__', '~', '~~', '`', '``', '[', ']', '(', ')', '[x](y)', '![',
        '!', '<', '>', '<b>', '&', '&amp;', '&#35;', '#', '##', '-', '---', '+', '=', '===', '|', '\\', '"', "'", '.', ',', ':', '«', '…', "\u{a0}", '😀', '{', '$',
    ];

    #[DataProvider('provideMarkdownIsReadBackCases')]
    public function testMarkdownIsReadBack(string $kind): void
    {
        $first = (int) (getenv('ADF_FUZZ_SEED') ?: 0);
        $converter = new GithubFlavoredMarkdownConverter();
        $importer = new MarkdownImporter();

        for ($seed = $first; $seed < $first + (int) (getenv('ADF_FUZZ') ?: 200); ++$seed) {
            mt_srand($seed);
            $document = new Document()->append(...$this->{'create'.$kind}());
            $markdown = new MarkdownExporter()->export($document);

            $expected = self::read(new HtmlExporter(null)->export($document));
            $message = \sprintf("%s, seed %d\n%s\n%s", $kind, $seed, $document->toJson(), $markdown);

            $this->assertSame($expected, self::read($converter->convert($markdown)->getContent()), $message);
            $this->assertSame($expected, self::read(new HtmlExporter(null)->export($importer->import($markdown))), $message);
        }
    }

    public static function provideMarkdownIsReadBackCases(): iterable
    {
        yield ['Paragraphs'];

        yield ['Headings'];

        yield ['Lists'];

        yield ['Tables'];

        yield ['CodeBlocks'];
    }

    /**
     * @return list<Node>
     */
    private function createParagraphs(): array
    {
        return [new Paragraph()->append(...$this->createTexts()), new Paragraph()->append(...$this->createTexts())];
    }

    /**
     * @return list<Node>
     */
    private function createHeadings(): array
    {
        return [new Heading(mt_rand(1, 6))->append(...$this->createTexts())];
    }

    /**
     * @return list<Node>
     */
    private function createLists(int $depth = 0): array
    {
        $lists = [];

        for ($i = mt_rand(1, 2); $i > 0; --$i) {
            $list = mt_rand(0, 1) ? new BulletList() : new OrderedList(mt_rand(0, 1) ? 1 : mt_rand(0, 12));

            for ($j = mt_rand(1, 3); $j > 0; --$j) {
                $item = new ListItem()->append(new Paragraph()->append(...$this->createTexts()));

                if (0 === mt_rand(0, 3)) {
                    $item->append(mt_rand(0, 1) ? new Paragraph()->append(...$this->createTexts()) : $this->createCodeBlocks()[0]);
                }

                if ($depth < 2 && mt_rand(0, 1)) {
                    $item->append(...$this->createLists($depth + 1));
                }

                $list->append($item);
            }

            $lists[] = $list;
        }

        return $lists;
    }

    /**
     * @return list<Node>
     */
    private function createTables(): array
    {
        $table = new Table();
        $width = mt_rand(1, 3);

        for ($y = mt_rand(1, 3); $y > 0; --$y) {
            $row = new TableRow();

            for ($x = 0; $x < $width; ++$x) {
                $cell = [] === $table->getContent() ? new TableHeader() : new TableCell();
                $row->append($cell->append(new Paragraph()->append(...$this->createTexts())));
            }

            $table->append($row);
        }

        return [$table];
    }

    /**
     * @return list<Node>
     */
    private function createCodeBlocks(): array
    {
        return [new CodeBlock('php')->append(new Text('x'.$this->createText()."\n".str_repeat('`', mt_rand(0, 4))."\n\n    ".$this->createText().'x'))];
    }

    /**
     * @return list<Node>
     */
    private function createTexts(): array
    {
        $nodes = [new Text('w')];

        for ($i = mt_rand(1, 5); $i > 0; --$i) {
            $nodes[] = 0 === mt_rand(0, 9) ? new Hardbreak() : new Text($this->createText(), ...$this->createMarks());
        }

        // sometimes, the special characters come first
        return mt_rand(0, 1) ? $nodes : [new Text($this->createText().'w'), ...\array_slice($nodes, 1)];
    }

    private function createText(): string
    {
        $text = '';

        for ($i = mt_rand(1, 5); $i > 0; --$i) {
            $text .= self::TOKENS[mt_rand(0, \count(self::TOKENS) - 1)];
        }

        return $text;
    }

    /**
     * @return list<MarkNode>
     */
    private function createMarks(): array
    {
        if (0 === mt_rand(0, 6)) {
            return [new Code()];
        }

        $marks = [new Strong(), new Em(), new Strike(), new Link('https://example.com/a_(b)?c=1&amp;d=*', 'T "x" *'), new Underline(), new Subsup(), new TextColor('#ff5630')];

        return array_values(array_filter($marks, static fn (): bool => 0 === mt_rand(0, 3)));
    }

    /**
     * Returns the blocks and the characters of a page, with the marks around each character.
     *
     * @return list<string>
     */
    private static function read(string $html): array
    {
        $items = [];
        $visit = static function (\Dom\Node $node, array $marks) use (&$visit, &$items): void {
            foreach ($node->childNodes as $child) {
                if ($child instanceof \Dom\Text) {
                    foreach (mb_str_split($child->data) as $character) {
                        $items[] = str_contains(" \n\t\u{a0}", $character) ? ' ' : $character.' '.implode(' ', $marks);
                    }
                }

                if (!$child instanceof Element) {
                    continue;
                }

                $tag = mb_strtolower($child->tagName);

                if (\in_array($tag, ['p', 'span', 'thead', 'tbody'], true)) {
                    // paragraphs of a list, colors, parts of a table: not in both exports
                    $visit($child, $marks);

                    if ('p' === $tag) {
                        $items[] = '</p>';
                    }
                } elseif (\in_array($tag, ['strong', 'em', 'del', 's', 'u', 'sup', 'code', 'a'], true)) {
                    $mark = match ($tag) {
                        's' => 'del',
                        'a' => 'a:'.rawurlencode(rawurldecode($child->getAttribute('href')).$child->getAttribute('title')),
                        default => $tag,
                    };
                    $all = array_unique([...$marks, $mark]);
                    sort($all);
                    $visit($child, $all);
                } else {
                    $items[] = '<'.$tag.' '.$child->getAttribute('start').'>';
                    $visit($child, []);
                    $items[] = '</'.$tag.'>';
                }
            }
        };
        $visit(HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>')->body, []);

        // the spaces in a row or around a block and the line breaks at the end of a block are not visible
        $text = implode("\0", $items);
        $text = preg_replace('/(?:\x00 (?=\x00|$))+/', "\0 ", "\0".$text."\0");
        $text = preg_replace('/(?:\x00(?: |<br >\x00<\/br>))+(?=\x00<(?!br|\/br)|\x00$)/', '', $text);
        $text = preg_replace('/(?:(?<=>)|^)\x00 (?=\x00)|\x00 (?=\x00<)|\x00<\/p>/', '', $text);

        return explode("\0", $text);
    }
}

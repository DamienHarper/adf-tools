<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Diff;

use DH\Adf\Diff\Change;
use DH\Adf\Diff\ChangeMark;
use DH\Adf\Diff\ChangeType;
use DH\Adf\Diff\Deleted;
use DH\Adf\Diff\Differ;
use DH\Adf\Diff\Inserted;
use DH\Adf\Enum\TaskState;
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Inline\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * @internal
 */
#[Small]
final class DifferTest extends TestCase
{
    /**
     * @param list<string> $changes
     */
    #[DataProvider('provideCompareCases')]
    public function testCompare(Document $old, Document $new, string $html, array $changes): void
    {
        $json = [$old->toJson(), $new->toJson()];
        $diff = new Differ()->compare($old, $new);

        $this->assertSame($html, new HtmlExporter(containerClass: null, includeMedia: true)->export($diff->getDocument()));
        $this->assertSame($changes, array_map(static fn (Change $change): string => $change->type->value.' '.($change->new ?? $change->old)?->getType(), $diff->getChanges()));
        $this->assertSame([] === $changes, $diff->isEmpty());
        $this->assertSame($json, [$old->toJson(), $new->toJson()], 'The versions are not changed.');
    }

    public static function provideCompareCases(): iterable
    {
        $paragraphs = static function (string ...$texts): Document {
            $document = new Document();

            foreach ($texts as $text) {
                $document->paragraph()->text($text);
            }

            return $document;
        };
        $list = static function (string ...$items): Document {
            $document = new Document();
            $list = $document->bulletList();

            foreach ($items as $item) {
                $list->item()->paragraph()->text($item);
            }

            return $document;
        };
        $table = static function (array ...$rows): Document {
            $document = new Document();
            $table = $document->table();

            foreach ($rows as $cells) {
                $row = $table->row();

                foreach ($cells as $cell) {
                    $row->cell()->paragraph()->text($cell);
                }
            }

            return $document;
        };

        yield 'same document' => [$paragraphs('a', 'b'), $paragraphs('a', 'b'), '<p>a</p><p>b</p>', []];

        yield 'split text and other local ID' => [
            new Document()->paragraph()->text('a b')->end(),
            Document::load(['type' => 'doc', 'content' => [['type' => 'paragraph', 'attrs' => ['localId' => 'x'], 'content' => [['type' => 'text', 'text' => 'a '], ['type' => 'text', 'text' => 'b']]]]]),
            '<p>a b</p>',
            [],
        ];

        yield 'word' => [$paragraphs('Due on Monday, at noon'), $paragraphs('Due on Friday, at noon'), '<p>Due on <del class="adf-deleted">Monday</del><ins class="adf-inserted">Friday</ins>, at noon</p>', ['changed paragraph']];

        yield 'words in a row are a single change' => [$paragraphs('the red car stops'), $paragraphs('the blue bike stops'), '<p>the <del class="adf-deleted">red car</del><ins class="adf-inserted">blue bike</ins> stops</p>', ['changed paragraph']];

        yield 'accents' => [$paragraphs('un été chaud'), $paragraphs('un étang chaud'), '<p>un <del class="adf-deleted">été</del><ins class="adf-inserted">étang</ins> chaud</p>', ['changed paragraph']];

        yield 'added and removed paragraphs' => [
            $paragraphs('first one', 'second two', 'third three'),
            $paragraphs('zero', 'first one', 'third three'),
            '<p><ins class="adf-inserted">zero</ins></p><p>first one</p><p><del class="adf-deleted">second two</del></p><p>third three</p>',
            ['added paragraph', 'removed paragraph'],
        ];

        yield 'paragraph changed next to an added one' => [
            $paragraphs('x', 'The build is red today', 'y'),
            $paragraphs('x', 'Something else', 'The build is green today', 'y'),
            '<p>x</p><p><ins class="adf-inserted">Something else</ins></p><p>The build is <del class="adf-deleted">red</del><ins class="adf-inserted">green</ins> today</p><p>y</p>',
            ['added paragraph', 'changed paragraph'],
        ];

        yield 'format' => [
            new Document()->paragraph()->text('a bc')->end(),
            new Document()->paragraph()->text('a ')->strong('bc')->end(),
            '<p>a <del class="adf-deleted">bc</del><ins class="adf-inserted"><strong>bc</strong></ins></p>',
            ['changed paragraph'],
        ];

        yield 'inline nodes' => [
            new Document()->paragraph()->text('Ask ')->mention('1', '@Luke')->text(' now')->end(),
            new Document()->paragraph()->text('Ask ')->mention('2', '@Leia')->text(' now')->end(),
            '<p>Ask <del class="adf-deleted"><span class="adf-mention">@Luke</span></del><ins class="adf-inserted"><span class="adf-mention">@Leia</span></ins> now</p>',
            ['changed paragraph'],
        ];

        yield 'items of a list' => [
            $list('one', 'two', 'three'),
            $list('one', 'three', 'four'),
            '<ul><li><p>one</p></li><li><p><del class="adf-deleted">two</del></p></li><li><p>three</p></li><li><p><ins class="adf-inserted">four</ins></p></li></ul>',
            ['removed listItem', 'added listItem'],
        ];

        yield 'nothing in common in a list' => [$list('one'), $list('two'), '<ul><li><p><del class="adf-deleted">one</del><ins class="adf-inserted">two</ins></p></li></ul>', ['changed paragraph']];

        yield 'cells of a table' => [
            $table(['a', '1'], ['b', '2']),
            $table(['a', '3'], ['b', '2'], ['c', '4']),
            '<table class="adf-table"><tbody><tr><td><p>a</p></td><td><p><del class="adf-deleted">1</del><ins class="adf-inserted">3</ins></p></td></tr><tr><td><p>b</p></td><td><p>2</p></td></tr>'
                .'<tr><td><p><ins class="adf-inserted">c</ins></p></td><td><p><ins class="adf-inserted">4</ins></p></td></tr></tbody></table>',
            ['changed paragraph', 'added tableRow'],
        ];

        yield 'column of a table' => [
            $table(['a', '1'], ['b', '2']),
            $table(['a', 'x', '1'], ['b', 'y', '2']),
            '<table class="adf-table"><tbody><tr><td><p>a</p></td><td><p><ins class="adf-inserted">x</ins></p></td><td><p>1</p></td></tr>'
                .'<tr><td><p>b</p></td><td><p><ins class="adf-inserted">y</ins></p></td><td><p>2</p></td></tr></tbody></table>',
            ['added tableCell', 'added tableCell'],
        ];

        yield 'attributes' => [
            new Document()->heading(1)->text('a')->end()->taskList()->item(TaskState::Todo)->text('b')->end()->end(),
            new Document()->heading(2)->text('a')->end()->taskList()->item(TaskState::Done)->text('b')->end()->end(),
            '<h2>a</h2><ul class="adf-task-list" style="list-style-type: none"><li class="adf-task"><label><input class="adf-task-checkbox" type="checkbox" disabled checked>b</label></li></ul>',
            ['changed heading', 'changed taskItem'],
        ];

        yield 'title of an expand' => [
            new Document()->expand('a')->paragraph()->text('c')->end()->end(),
            new Document()->expand('b')->paragraph()->text('c')->end()->end(),
            '<details class="adf-expand"><summary class="adf-expand-title">b</summary><div class="adf-expand-body"><p>c</p></div></details>',
            ['changed expand'],
        ];

        yield 'blocks without text' => [
            new Document()->rule()->end()->paragraph()->text('a')->end()->mediaSingle()->externalMedia('https://example.com/1.png')->end()->end(),
            new Document()->paragraph()->text('a')->end()->mediaSingle()->externalMedia('https://example.com/2.png')->end()->end(),
            '<del class="adf-deleted"><hr></del><p>a</p><figure class="adf-mediasingle"><del class="adf-deleted"><img class="adf-media" src="https://example.com/1.png" alt=""></del><ins class="adf-inserted"><img class="adf-media" src="https://example.com/2.png" alt=""></ins></figure>',
            ['removed rule', 'removed media', 'added media'],
        ];

        yield 'lines of code' => [
            new Document()->codeBlock('php')->text("a\nb\nc")->end(),
            new Document()->codeBlock('php')->text("a\nd\nc\n")->end(),
            "<pre><code class=\"language-php\">a\n<del class=\"adf-deleted\">b\n</del><ins class=\"adf-inserted\">d\n</ins>c\n</code></pre>",
            ['changed codeBlock'],
        ];

        yield 'empty document' => [new Document(), $paragraphs('a'), '<p><ins class="adf-inserted">a</ins></p>', ['added paragraph']];
    }

    public function testChangesReferToTheVersions(): void
    {
        $old = new Document()->paragraph()->text('one two three')->end()->rule()->end();
        $new = new Document()->paragraph()->text('one two four')->end();
        [$changed, $removed] = new Differ()->compare($old, $new)->getChanges();

        $this->assertSame([ChangeType::Changed, $old->getContent()[0], $new->getContent()[0]], [$changed->type, $changed->old, $changed->new]);
        $this->assertSame([ChangeType::Removed, $old->getContent()[1], null], [$removed->type, $removed->old, $removed->new]);
    }

    public function testExportToMarkdown(): void
    {
        $diff = new Differ()->compare($this->createVersion(false), $this->createVersion(true));

        $this->assertSame(<<<'MARKDOWN'
            Due on ~~Monday~~<ins>**Friday**</ins>

            <ins>

            ---

            </ins>

            ```diff
             a
            -b
            +c
             d
            ```

            |  |  |
            | --- | --- |
            | same | `-x`<br>`+y` |

            <del>[https://example.com](https://example.com)</del>
            MARKDOWN, new MarkdownExporter()->export($diff->getDocument()));
    }

    public function testExportToPlainText(): void
    {
        $diff = new Differ()->compare($this->createVersion(false), $this->createVersion(true));

        $this->assertSame(<<<'TEXT'
            Due on [-Monday-]{+Friday+}

            {+---+}

            a
            [-b
            -]{+c
            +}d

            same | [-x -]{+y+}

            [-https://example.com-]
            TEXT, new PlainTextExporter()->export($diff->getDocument()));
    }

    public function testCustomRenderers(): void
    {
        $document = new Differ()->compare($this->createVersion(false), $this->createVersion(true))->getDocument();
        $document = new Document()->append($document->getContent()[0]);
        $renderers = [Inserted::class => static fn (Inserted $mark, string $content): string => '+'.$content, Deleted::class => static fn (): string => ''];

        $this->assertSame('<p>Due on +<strong>Friday</strong></p>', new HtmlExporter(containerClass: null, renderers: $renderers)->export($document));
        $this->assertSame('Due on +**Friday**', new MarkdownExporter(renderers: $renderers)->export($document));
        $this->assertSame('Due on +Friday', new PlainTextExporter(renderers: $renderers)->export($document));
    }

    /**
     * Without what was deleted, the document is the new version; without what was inserted, the old one.
     */
    public function testRandomDocuments(): void
    {
        $random = new Randomizer(new Mt19937(42));

        for ($i = 0; $i < 300; ++$i) {
            $old = $this->createRandom($random);
            $new = $this->createRandom($random);
            $document = new Differ()->compare($old, $new)->getDocument();

            $this->assertSame($this->getText($old), $this->getText($document, Inserted::class));
            $this->assertSame($this->getText($new), $this->getText($document, Deleted::class));
        }
    }

    public function testLongTexts(): void
    {
        $words = implode(' ', range(1, 5_000));
        $diff = new Differ()->compare(new Document()->paragraph()->text('a '.$words.' b')->end(), new Document()->paragraph()->text('a '.strrev($words).' b')->end());

        $this->assertCount(4, $diff->getDocument()->find(Text::class));
    }

    private function createVersion(bool $isNew): Document
    {
        $document = new Document();
        $paragraph = $document->paragraph()->text('Due on ');
        $isNew ? $paragraph->strong('Friday') : $paragraph->text('Monday');

        if ($isNew) {
            $document->rule();
        }

        $document->codeBlock('php')->text($isNew ? "a\nc\nd" : "a\nb\nd");
        $document->table()->row()
            ->cell()->paragraph()->text('same')->end()->end()
            ->cell()->codeBlock()->text($isNew ? 'y' : 'x')
        ;

        return $isNew ? $document : $document->blockCard('https://example.com');
    }

    private function createRandom(Randomizer $random): Document
    {
        $document = new Document();

        for ($i = $random->getInt(0, 5); $i > 0; --$i) {
            $parent = match ($random->getInt(0, 4)) {
                0 => $document->bulletList()->item()->paragraph(),
                1 => $document->heading(2),
                2 => $document->table()->row()->cell()->paragraph(),
                3 => $document->codeBlock(),
                default => $document->paragraph(),
            };

            for ($j = $random->getInt(1, 6); $j > 0; --$j) {
                $parent->text(['a ', 'b ', 'été ', "c\n", 'd, ', ' '][$random->getInt(0, 5)]);
            }
        }

        return $document;
    }

    /**
     * @param null|class-string<ChangeMark> $without
     */
    private function getText(Document $document, ?string $without = null): string
    {
        $texts = $document->find(Text::class, static fn (Text $text): bool => null === $without || null === $text->getMark($without));

        // each line of a code has its line break, up to the last one of both versions
        return str_replace("\n", '', implode('', array_map(static fn (Text $text): string => $text->getText(), $texts)));
    }
}

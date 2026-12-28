<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Demo;

use DH\Adf\Demo\CodeGenerator;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Schema;
use DH\Adf\Tests\Schema\AdfSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Runs the code the demo writes: it has to build the same document.
 *
 * @internal
 */
#[Small]
final class CodeGeneratorTest extends TestCase
{
    public function testCode(): void
    {
        $document = Document::fromJson((string) file_get_contents(\dirname(__DIR__, 2).'/demo/examples/issue.json'));

        $this->assertStringStartsWith(<<<'PHP'
            <?php

            use DH\Adf\Enum\PanelType;
            use DH\Adf\Enum\StatusColor;
            use DH\Adf\Enum\TaskState;
            use DH\Adf\Node\Block\Document;

            $document = new Document()
                ->heading(2)->text('Checkout fails for guests')->end()
                ->paragraph()
                    ->text('Since ')
                    ->strong('4.2.0')
                    ->text(', a guest who pays by card is sent back to the cart. ')
                    ->status('In progress', StatusColor::Blue)
                ->end()
                ->panel(PanelType::Warning)

            PHP, new CodeGenerator()->generate($document));
    }

    /**
     * @param list<array<string, mixed>> $samples nodes of a type, valid for the ADF schema
     */
    #[DataProvider('provideEveryNodeAndMarkCases')]
    public function testEveryNodeAndMark(array $samples): void
    {
        foreach ($samples as $sample) {
            $this->assertCodeBuilds(Document::fromJson(json_encode($sample, JSON_THROW_ON_ERROR)));
        }
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>}>
     */
    public static function provideEveryNodeAndMarkCases(): iterable
    {
        $schema = new AdfSchema();
        $nodes = array_map(static fn (array $objects): array => self::createSamples($schema, $objects), $schema->getNodes());
        $marks = array_map(static fn (array $objects): array => self::createSamples($schema, $objects), $schema->getMarks());
        $parents = self::findParents();

        foreach ($nodes as $type => $samples) {
            if (Document::TYPE === $type) {
                continue;
            }

            foreach (new \ReflectionClassConstant(Schema::NODES[$type], 'ALLOWED_MARKS')->getValue() as $mark) {
                array_push($samples, ...array_map(static fn (array $data): array => ['marks' => [$data]] + $samples[0], $marks[$mark::TYPE]));
            }

            yield $type => [array_map(static function (array $sample) use ($type, $parents, $nodes): array {
                while (Document::TYPE !== $type) {
                    $type = $parents[$type];
                    $sample = ['content' => [$sample]] + $nodes[$type][0];
                }

                return $sample;
            }, $samples)];
        }
    }

    #[DataProvider('provideStringsCases')]
    public function testStrings(string $string, string $code): void
    {
        $document = new Document()->paragraph()->text($string)->end();

        $this->assertStringContainsString('->text('.$code.')', new CodeGenerator()->generate($document));
        $this->assertCodeBuilds($document);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideStringsCases(): iterable
    {
        yield 'quote' => ["it's", "'it\\'s'"];

        yield 'dollar and double quote' => ['"$x" {$y}', '\'"$x" {$y}\''];

        yield 'namespace' => ['DH\Adf', "'DH\\Adf'"];

        yield 'backslashes at the end' => ['a\\\\', "'a\\\\\\\\'"];

        yield 'backslash before a quote' => ["\\'", "'\\\\\\''"];

        yield 'end of PHP' => ['?><b>', "'?><b>'"];

        yield 'line break' => ["a\n\t\"\$b\" \\n", '"a\n\t\"\$b\" \\\n"'];

        yield 'invisible characters' => ["a\u{a0}b\u{200d}", '"a\u{a0}b\u{200d}"'];
    }

    public function testLocalIds(): void
    {
        $document = Document::fromJson('{"type":"doc","content":[{"type":"paragraph","attrs":{"localId":"p"},"content":[{"type":"mention","attrs":{"id":"1","localId":"m"}}]},{"type":"taskList","attrs":{"localId":"l"},"content":[]}]}');

        $this->assertStringContainsString("\n    ->paragraph()->mention('1')->end()\n    ->taskList()->end()\n", new CodeGenerator(localIds: false)->generate($document));
        $this->assertStringContainsString("\n    ->paragraph()->setLocalId('p')->append(new Mention('1')->setLocalId('m'))->end()\n    ->taskList('l')->end()\n", new CodeGenerator()->generate($document));
        $this->assertCodeBuilds($document);
    }

    public function testWhatTheBuildersRefuseIsLeftOut(): void
    {
        $document = Document::fromJson(<<<'JSON'
            {"type": "doc", "content": [
                {"type": "poll\n?> die();"},
                {"type": "paragraph", "attrs": {"mood": "calm"}, "content": [
                    {"type": "text", "text": "a", "marks": [{"type": "sparkle"}, {"type": "border", "attrs": {"size": 1, "color": "#000000"}}]}
                ]},
                {"type": "bulletList", "content": [{"type": "listItem", "content": [{"type": "table", "content": []}]}]}
            ]}
            JSON);
        $generator = new CodeGenerator();
        $code = $generator->generate($document);

        $this->assertStringEndsWith(<<<'PHP'
            $document = new Document()
                // left out: node "poll ? > die();", unknown or not valid
                // left out: attribute "mood" of "paragraph", unknown
                ->paragraph()
                    // left out: mark "sparkle", unknown or not valid
                    // left out: mark "border", not allowed on "text"
                    ->text('a')
                ->end()
                ->bulletList()
                    ->item()
                        // left out: node "table", not allowed in "listItem"
                    ->end()
                ->end()
            ;

            PHP, $code);
        $this->assertCount(5, $generator->getOmissions());
        $this->assertSame(
            '{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"a"}]},{"type":"bulletList","content":[{"type":"listItem","content":[]}]}]}',
            self::build($code)->toJson(),
        );
    }

    private static function build(string $code): Document
    {
        return (static function () use ($code): Document {
            eval('?>'.$code);

            return $document;
        })();
    }

    private function assertCodeBuilds(Document $document): void
    {
        $generator = new CodeGenerator();
        $code = $generator->generate($document);

        $this->assertSame([], $generator->getOmissions(), $code);
        $this->assertSame($document->toJson(), self::build($code)->toJson(), $code);
    }

    /**
     * @param list<array<string, mixed>> $objects
     *
     * @return list<array<string, mixed>>
     */
    private static function createSamples(AdfSchema $schema, array $objects): array
    {
        return array_merge(...array_map(static fn (array $object): array => iterator_to_array($schema->createSamples($object), false), $objects));
    }

    /**
     * Returns a parent for each type of node, on a path that leads to the document.
     *
     * @return array<string, string>
     */
    private static function findParents(): array
    {
        $parents = [];
        $queue = [Document::class];

        while (null !== $parent = array_shift($queue)) {
            if (!is_subclass_of($parent, BlockNode::class)) {
                continue;
            }

            foreach (new \ReflectionClassConstant($parent, 'ALLOWED_CONTENT')->getValue() as $allowed) {
                foreach (Schema::NODES as $type => $class) {
                    if (is_a($class, $allowed, true) && !isset($parents[$type])) {
                        $parents[$type] = $parent::TYPE;
                        $queue[] = $class;
                    }
                }
            }
        }

        return $parents;
    }
}

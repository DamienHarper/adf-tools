<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node;

use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;
use DH\Adf\Node\UnknownMark;
use DH\Adf\Node\UnknownNode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Search, replacement and copy of the nodes of a document.
 *
 * @internal
 */
#[Small]
final class TransformTest extends TestCase
{
    public function testWalkFollowsTheOrderOfTheDocument(): void
    {
        $types = array_map(static fn (Node $node): string => $node instanceof Text ? $node->getText() : $node->getType(), iterator_to_array($this->createDocument()->walk()));

        $this->assertSame(['heading', 'Title', 'panel', 'paragraph', 'Ask ', 'mention', 'panel end', 'paragraph', 'mention', ' too'], $types);
    }

    public function testFind(): void
    {
        $document = $this->createDocument();

        $this->assertSame(['1', '2'], array_map(static fn (Mention $mention): string => $mention->getId(), $document->find(Mention::class)));
        $this->assertCount(1, $document->find(Mention::class, static fn (Mention $mention): bool => '2' === $mention->getId()));
        $this->assertCount(6, $document->find(InlineNode::class));
        $this->assertSame([], $document->find(Rule::class));
        $this->assertSame([], $document->find(Document::class), 'The node itself is not inside it.');
    }

    public function testFindFirst(): void
    {
        $document = $this->createDocument();

        $this->assertSame('1', $document->findFirst(Mention::class)?->getId());
        $this->assertSame('2', $document->findFirst(Mention::class, static fn (Mention $mention): bool => '1' !== $mention->getId())?->getId());
        $this->assertNotInstanceOf(Rule::class, $document->findFirst(Rule::class));
    }

    public function testFindRefusesAMark(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"DH\Adf\Node\Mark\Link" is not a class of nodes.');

        $this->createDocument()->find(Link::class);
    }

    public function testFindInUnknownNodes(): void
    {
        $document = $this->loadUnknown();

        $this->assertSame('x', $document->findFirst(Text::class)?->getText());
        $this->assertCount(1, $document->find(UnknownNode::class));
    }

    public function testReplace(): void
    {
        $document = $this->createDocument();
        $mention = $document->findFirst(Mention::class);
        $this->assertInstanceOf(Mention::class, $mention);
        $text = new Text('Luke');

        $this->assertSame($document, $document->replace($mention, $text, new Text('!')));
        $this->assertSame('panel', $text->getParent()?->getParent()?->getType());
        $this->assertSame(['Title', 'Ask ', 'Luke', '!', 'panel end', ' too'], $this->getTexts($document));
    }

    public function testReplaceByANodeAroundIt(): void
    {
        $document = $this->createDocument();
        $paragraph = $document->getContent()[2];
        $quote = new Blockquote()->append($paragraph);
        $document->replace($paragraph, $quote);

        $this->assertSame(['heading', 'panel', 'blockquote'], $this->getTypes($document));
        $this->assertSame($quote, $paragraph->getParent());
        $this->assertSame($document, $quote->getParent());
    }

    public function testReplaceInsertsNextToANode(): void
    {
        $document = $this->createDocument();
        $heading = $document->getContent()[0];
        $document->replace($heading, new Rule(), $heading, new Rule());

        $this->assertSame(['rule', 'heading', 'rule', 'panel', 'paragraph'], $this->getTypes($document));
    }

    public function testReplaceChecksTheSchema(): void
    {
        $document = $this->createDocument();

        try {
            $document->replace($document->find(Mention::class)[0], new Rule());
            $this->fail('A rule is not allowed in a paragraph.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame('Invalid content type "rule" for node "paragraph".', $exception->getMessage());
        }

        $this->assertSame($this->createDocument()->toJson(), $document->toJson());
    }

    public function testRemove(): void
    {
        $document = $this->createDocument();
        $document->remove($document->find(Mention::class)[1])->remove($document->getContent()[1]);

        $this->assertSame(['heading', 'paragraph'], $this->getTypes($document));
        $this->assertSame(['Title', ' too'], $this->getTexts($document));
    }

    public function testRemoveANodeOfAnotherDocument(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "rule" node is not inside this "doc" node.');

        $this->createDocument()->remove(new Rule());
    }

    /**
     * @param class-string<Node> $class
     * @param list<string>       $types
     * @param list<string>       $texts
     */
    #[DataProvider('provideTransformCases')]
    public function testTransform(string $class, \Closure $transformer, array $types, array $texts): void
    {
        $document = $this->createDocument();

        $this->assertSame($document, $document->transform($class, $transformer));
        $this->assertSame($types, $this->getTypes($document));
        $this->assertSame($texts, $this->getTexts($document));

        foreach ([$document, ...$document->find(BlockNode::class)] as $parent) {
            foreach ($parent->getContent() as $child) {
                $this->assertSame($parent, $child->getParent());
            }
        }
    }

    public static function provideTransformCases(): iterable
    {
        $types = ['heading', 'panel', 'paragraph'];

        yield 'another node' => [Mention::class, static fn (Mention $mention): Node => new Text('user '.$mention->getId()), $types, ['Title', 'Ask ', 'user 1', 'panel end', 'user 2', ' too']];

        yield 'the same node' => [Mention::class, static fn (Mention $mention): Node => $mention, $types, ['Title', 'Ask ', 'panel end', ' too']];

        yield 'removed' => [Heading::class, static fn (): array => [], ['panel', 'paragraph'], ['Ask ', 'panel end', ' too']];

        yield 'replaced by its content' => [Panel::class, static fn (Panel $panel): array => $panel->getContent(), ['heading', 'paragraph', 'paragraph'], ['Title', 'Ask ', 'panel end', ' too']];

        yield 'wrapped' => [Panel::class, static fn (Panel $panel): array => [new Rule(), $panel, new Rule()], ['heading', 'rule', 'panel', 'rule', 'paragraph'], ['Title', 'Ask ', 'panel end', ' too']];

        yield 'texts, not replaced twice' => [Text::class, static fn (Text $text): array => [$text, $text->withText('+')], $types, ['Title', '+', 'Ask ', '+', 'panel end', '+', ' too', '+']];
    }

    public function testTransformStartsWithTheDeepestNodes(): void
    {
        $document = new Document()->blockquote()->paragraph()->text('x')->end()->end();
        $order = [];

        $document->transform(BlockNode::class, static function (BlockNode $node) use (&$order): Node {
            $order[] = $node->getType();

            return $node;
        });

        $this->assertSame(['paragraph', 'blockquote'], $order);
    }

    public function testTransformChecksTheSchema(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid content type "text" for node "doc".');

        $this->createDocument()->transform(Heading::class, static fn (Heading $heading): array => $heading->getContent());
    }

    public function testUnknownNodesGoAnywhere(): void
    {
        $document = $this->loadUnknown();
        $unknown = $document->getContent()[0];
        $this->assertInstanceOf(UnknownNode::class, $unknown);

        $document->transform(Text::class, static fn (): Node => new Rule());
        $this->assertSame('{"version":1,"type":"doc","content":[{"type":"future","content":[{"type":"rule"}]}]}', $document->toJson());

        $this->assertSame('{"version":1,"type":"doc","content":[{"type":"panel","attrs":{"panelType":"info"},"content":[{"type":"future","content":[{"type":"rule"}]}]}]}', new Document()->append(new Panel()->append($unknown))->toJson());
    }

    public function testUnknownNodeGetsAContent(): void
    {
        $document = Document::fromJson('{"version":1,"type":"doc","content":[{"type":"future"}]}');
        $unknown = $document->getContent()[0];
        $this->assertInstanceOf(UnknownNode::class, $unknown);
        $unknown->append(new Rule());

        $this->assertSame('{"type":"future","content":[{"type":"rule"}]}', $unknown->toJson());
    }

    public function testClone(): void
    {
        $document = $this->createDocument();
        $json = $document->toJson();
        $copy = clone $document;

        $this->assertSame($json, $copy->toJson());

        foreach ($copy->getContent() as $i => $node) {
            $this->assertNotSame($document->getContent()[$i], $node);
            $this->assertSame($copy, $node->getParent());
            $this->assertSame($document, $document->getContent()[$i]->getParent());
        }

        $copy->transform(Text::class, static fn (Text $text): Node => $text->withText('x')->mark(new Strong()));
        $this->assertSame($json, $document->toJson());

        $this->assertNotInstanceOf(Node::class, (clone $document->getContent()[0])->getParent());
    }

    public function testMarks(): void
    {
        $text = new Text('x', new Strong(), $link = new Link('https://example.com'), new Em());

        $this->assertSame($link, $text->getMark(Link::class));
        $this->assertSame($text, $text->unmark(Link::class, Em::class));
        $this->assertNotInstanceOf(Link::class, $text->getMark(Link::class));
        $this->assertSame('{"type":"text","marks":[{"type":"strong"}],"text":"x"}', $text->toJson());
    }

    public function testTransformMarks(): void
    {
        $text = new Text('x', new Strong(), new Link('https://example.com/a', 'Title'), new Em());
        $text->transformMarks(Link::class, static fn (Link $link): MarkNode => $link->withAttributes(['href' => 'https://example.com/b']))
            ->transformMarks(Em::class, static fn (): array => [])
        ;

        $this->assertSame('{"type":"text","marks":[{"type":"strong"},{"type":"link","attrs":{"href":"https:\/\/example.com\/b","title":"Title"}}],"text":"x"}', $text->toJson());

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid mark "border" for node "text".');

        $text->transformMarks(Strong::class, static fn (): MarkNode => new Border(1, '#000000'));
    }

    public function testWithAttributes(): void
    {
        $heading = Heading::load(['type' => 'heading', 'attrs' => ['level' => 1, 'localId' => 'a', 'future' => 'x'], 'marks' => [['type' => 'alignment', 'attrs' => ['align' => 'end']]], 'content' => [['type' => 'text', 'text' => 'x']]]);
        $json = $heading->toJson();
        $copy = $heading->withAttributes(['level' => 2, 'future' => null]);

        $this->assertSame(2, $copy->getLevel());
        $this->assertSame(['level' => 2, 'localId' => 'a'], $copy->getAttributes());
        $this->assertSame($heading->getMarks(), $copy->getMarks());
        $this->assertSame($copy, $copy->getContent()[0]->getParent());
        $this->assertSame($heading, $heading->getContent()[0]->getParent());
        $this->assertSame($json, $heading->toJson());

        $this->assertSame(PanelType::Error, new Panel()->withAttributes(['panelType' => PanelType::Error])->getPanelType());
    }

    /**
     * @param array<string, mixed> $attributes
     */
    #[DataProvider('provideWithInvalidAttributesCases')]
    public function testWithInvalidAttributes(array $attributes, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new Heading(1)->withAttributes($attributes);
    }

    public static function provideWithInvalidAttributesCases(): iterable
    {
        yield 'invalid value' => [['level' => 7], 'Invalid level 7 for "heading"'];

        yield 'missing' => [['level' => null], 'Missing attribute "level" for "heading".'];

        yield 'unknown' => [['size' => 1], 'Unknown attribute "size" for "heading".'];
    }

    public function testUnknownNodeWithAttributes(): void
    {
        $node = $this->loadUnknown()->getContent()[0]->withAttributes(['size' => 1]);

        $this->assertInstanceOf(UnknownNode::class, $node);
        $this->assertSame('{"type":"future","attrs":{"size":1},"content":[{"type":"text","text":"x"}]}', $node->toJson());
    }

    public function testWithTextKeepsUnknownMarks(): void
    {
        $text = Text::load(['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'future']]]);
        $copy = $text->withText('y');

        $this->assertSame('x', $text->getText());
        $this->assertSame('y', $copy->getText());
        $this->assertInstanceOf(UnknownMark::class, $copy->getMarks()[0]);
    }

    /**
     * @param list<string> $expected texts with their number of marks, or types
     */
    #[DataProvider('provideReplaceMatchesCases')]
    public function testReplaceMatches(string $text, string $pattern, \Closure $replacement, array $expected): void
    {
        $nodes = new Text($text, new Strong())->replaceMatches($pattern, $replacement);

        $this->assertSame($expected, array_map(static fn (Node $node): string => $node instanceof Text ? $node->getText().':'.\count($node->getMarks()) : $node->getType(), $nodes));
    }

    public static function provideReplaceMatchesCases(): iterable
    {
        $card = static fn (array $match): Node => new InlineCard('https://example.com/browse/'.$match['key']);

        yield 'no match' => ['été', '/x/', $card, ['été:1']];

        yield 'nodes, after multibyte characters' => ['été PRJ-1 et PRJ-2 là', '/(?<key>PRJ-\d+)/', $card, ['été :1', 'inlineCard', ' et :1', 'inlineCard', ' là:1']];

        yield 'the whole text' => ['PRJ-1', '/(?<key>PRJ-\d+)/', $card, ['inlineCard']];

        yield 'strings, in a single text' => ['a é b', '/[ab]/', static fn (array $match): string => mb_strtoupper($match[0]), ['A é B:1']];

        yield 'nothing left' => ['a', '/a/', static fn (): string => '', []];

        yield 'several nodes' => ['a', '/a/', static fn (): array => [new Text('b'), new Text('c')], ['b:0', 'c:0']];

        yield 'optional group' => ['ab', '/a(x)?(b)/', static fn (array $match): string => $match[1].'|'.$match[2], ['|b:1']];
    }

    public function testReplaceMatchesWithAnInvalidPattern(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The pattern "/\d+$/u" cannot be applied: Malformed UTF-8 characters');

        new Text("\xFF")->replaceMatches('/\d+$/u', static fn (): string => '');
    }

    private function createDocument(): Document
    {
        return new Document()
            ->heading(1)->text('Title')->end()
            ->panel()
                ->paragraph()->text('Ask ')->mention('1')->text('panel end')->end()
            ->end()
            ->paragraph()->mention('2')->text(' too')->end()
        ;
    }

    private function loadUnknown(): Document
    {
        return Document::fromJson('{"version":1,"type":"doc","content":[{"type":"future","content":[{"type":"text","text":"x"}]}]}');
    }

    /**
     * @return list<string>
     */
    private function getTypes(BlockNode $node): array
    {
        return array_map(static fn (Node $child): string => $child->getType(), $node->getContent());
    }

    /**
     * @return list<string>
     */
    private function getTexts(BlockNode $node): array
    {
        return array_map(static fn (Text $text): string => $text->getText(), $node->find(Text::class));
    }
}

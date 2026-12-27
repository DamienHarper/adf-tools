<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node;

use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\UnknownMark;
use DH\Adf\Node\UnknownNode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Documents which are valid for the ADF JSON schema have to be loaded, and serialized without loss.
 *
 * @see https://unpkg.com/@atlaskit/adf-schema/dist/json-schema/v1/full.json
 *
 * @internal
 */
#[Small]
final class LoadTest extends TestCase
{
    #[DataProvider('provideRoundTripCases')]
    public function testRoundTrip(array $node): void
    {
        $data = ['type' => 'doc', 'content' => [$node], 'version' => 1];

        $this->assertJsonStringEqualsJsonString(json_encode($data), Document::load($data)->toJson());
    }

    public static function provideRoundTripCases(): iterable
    {
        $text = ['type' => 'text', 'text' => 'x'];
        $paragraph = ['type' => 'paragraph', 'content' => [$text]];
        $list = ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$paragraph]]]];
        $orderedList = ['type' => 'orderedList', 'attrs' => ['order' => 3], 'content' => $list['content']];
        $code = ['type' => 'codeBlock', 'content' => [$text]];
        $external = ['type' => 'mediaSingle', 'attrs' => ['layout' => 'center'], 'content' => [
            ['type' => 'media', 'attrs' => ['type' => 'external', 'url' => 'https://example.com/a.png', 'alt' => 'A']],
        ]];
        $extension = ['type' => 'extension', 'attrs' => ['extensionType' => 'com.example', 'extensionKey' => 'toc']];
        $tasks = ['type' => 'taskList', 'attrs' => ['localId' => 'l'], 'content' => [
            ['type' => 'taskItem', 'attrs' => ['localId' => 'i', 'state' => 'DONE'], 'content' => [$text]],
        ]];

        yield 'lists, code, media and extension in a blockquote' => [
            ['type' => 'blockquote', 'content' => [$paragraph, $list, $orderedList, $code, $external, $extension]],
        ];

        yield 'code, media, rule and extension in a panel' => [
            ['type' => 'panel', 'attrs' => ['panelType' => 'tip'], 'content' => [$paragraph, $code, $external, ['type' => 'rule'], $extension]],
        ];

        yield 'custom panel' => [
            ['type' => 'panel', 'attrs' => ['panelType' => 'custom', 'panelColor' => '#fedec8', 'panelIcon' => ':tada:'], 'content' => [$paragraph]],
        ];

        yield 'tasks in a list item' => [['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [$paragraph, $tasks]]]]];

        yield 'expand without title' => [['type' => 'expand', 'content' => [$paragraph]]];

        yield 'mention without text' => [['type' => 'paragraph', 'content' => [['type' => 'mention', 'attrs' => ['id' => '1']]]]];

        yield 'inline card with JSON-LD data' => [['type' => 'paragraph', 'content' => [
            ['type' => 'inlineCard', 'attrs' => ['data' => ['@type' => 'Document', 'name' => 'A']]],
        ]]];

        yield 'emoji whose name starts or ends with t, n, r, x, 0 or B' => [['type' => 'paragraph', 'content' => [
            ['type' => 'emoji', 'attrs' => ['shortName' => ':tada:']],
            ['type' => 'emoji', 'attrs' => ['shortName' => ':rocket:']],
        ]]];

        yield 'complete extension' => [
            ['type' => 'extension', 'attrs' => $extension['attrs'] + ['layout' => 'wide', 'parameters' => ['a' => 1], 'localId' => 'e']],
        ];

        yield 'table aligned at the end, with a decimal width' => [
            ['type' => 'table', 'attrs' => ['layout' => 'align-end', 'isNumberColumnEnabled' => true, 'width' => 760.5], 'content' => [
                ['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'attrs' => ['colspan' => 2], 'content' => [$paragraph]]]],
            ]],
        ];
    }

    public function testUnknownElementsAreKept(): void
    {
        $data = ['type' => 'doc', 'version' => 1, 'content' => [
            ['type' => 'futureBlock', 'attrs' => ['a' => ['b' => 1]], 'content' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'futureInline', 'attrs' => ['c' => true]],
                    ['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'futureMark', 'attrs' => ['d' => 2]], ['type' => 'strong']]],
                ]],
            ]],
        ]];
        $document = Document::load($data);

        $this->assertJsonStringEqualsJsonString(json_encode($data), $document->toJson());

        $block = $document->getContent()[0];
        $this->assertInstanceOf(UnknownNode::class, $block);
        $this->assertSame('futureBlock', $block->getType());
        $this->assertSame(['b' => 1], $block->getAttribute('a'));
        $this->assertSame($data['content'][0], $block->getData());

        $paragraph = $block->getContent()[0];
        $this->assertInstanceOf(Paragraph::class, $paragraph);
        $this->assertSame($block, $paragraph->getParent());

        $mark = $paragraph->getContent()[1]->getMarks()[0];
        $this->assertInstanceOf(UnknownMark::class, $mark);
        $this->assertSame('futureMark', $mark->getType());
        $this->assertSame(['type' => 'futureMark', 'attrs' => ['d' => 2]], $mark->getData());
    }

    public function testUnknownAttributesAreKept(): void
    {
        $data = ['type' => 'doc', 'version' => 1, 'content' => [
            ['type' => 'heading', 'attrs' => ['level' => 2, 'future' => 'x', 'localId' => 'a'], 'content' => [
                ['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'link', 'attrs' => ['href' => '#', 'future' => 1]]]],
            ]],
        ]];
        $document = Document::load($data);
        $heading = $document->getContent()[0];

        $this->assertInstanceOf(Heading::class, $heading);
        $this->assertSame('x', $heading->getAttribute('future'));
        $this->assertSame('a', $heading->getLocalId());
        $this->assertJsonStringEqualsJsonString(json_encode($data), $document->toJson());
    }

    /**
     * A node is not lost when its attributes are not the ones this library knows: the format evolves.
     */
    #[DataProvider('provideInvalidNodesCases')]
    public function testInvalidNodes(array $node, string $message): void
    {
        $data = ['type' => 'doc', 'version' => 1, 'content' => [$node]];

        $this->assertJsonStringEqualsJsonString(json_encode($data), Document::load($data)->toJson());

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        Document::load($data, strict: true);
    }

    public static function provideInvalidNodesCases(): iterable
    {
        $text = ['type' => 'text', 'text' => 'x'];
        $marked = static fn (array $mark): array => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'x', 'marks' => [$mark]]]];

        yield 'unknown node' => [['type' => 'future'], 'Unknown node type "future".'];

        yield 'unknown mark' => [$marked(['type' => 'future']), 'Unknown mark type "future".'];

        yield 'unknown attribute' => [['type' => 'rule', 'attrs' => ['future' => 1]], 'Unknown attribute "future" for "rule".'];

        yield 'unknown value' => [['type' => 'panel', 'attrs' => ['panelType' => 'future'], 'content' => []], 'Invalid value "future" for "panel". Expected one of: "info", "note",'];

        yield 'missing attribute' => [['type' => 'heading', 'content' => [$text]], 'Missing attribute "level" for "heading".'];

        yield 'string instead of an integer' => [['type' => 'heading', 'attrs' => ['level' => '1'], 'content' => []], 'Invalid attribute "level" for "heading": it has to be a number.'];

        yield 'decimal instead of an integer' => [['type' => 'heading', 'attrs' => ['level' => 1.5], 'content' => []], 'Invalid attribute "level" for "heading": it has to be an integer.'];

        yield 'level out of range' => [['type' => 'heading', 'attrs' => ['level' => 7], 'content' => []], 'Invalid level 7 for "heading": it goes from 1 to 6.'];

        yield 'negative order' => [['type' => 'orderedList', 'attrs' => ['order' => -1], 'content' => []], 'Invalid order -1 for "orderedList": it cannot be negative.'];

        yield 'integer instead of a string' => [$marked(['type' => 'link', 'attrs' => ['href' => 1]]), 'Invalid attribute "href" for "link": it has to be a string.'];

        yield 'string instead of a boolean' => [['type' => 'table', 'attrs' => ['isNumberColumnEnabled' => 'yes'], 'content' => []], 'Invalid attribute "isNumberColumnEnabled" for "table": it has to be a boolean.'];

        yield 'strings instead of numbers' => [['type' => 'tableCell', 'attrs' => ['colwidth' => ['1']], 'content' => []], 'Invalid attribute "colwidth" for "tableCell": it has to be a list of numbers.'];

        yield 'numbers instead of strings' => [['type' => 'extension', 'attrs' => ['extensionType' => 'a', 'extensionKey' => 'b'], 'marks' => [['type' => 'dataConsumer', 'attrs' => ['sources' => [1]]]]], 'Invalid attribute "sources" for "dataConsumer": it has to be a list of strings.'];

        yield 'text without text' => [['type' => 'paragraph', 'content' => [['type' => 'text']]], 'Missing "text" key in the data of a text.'];

        yield 'external media without URL' => [['type' => 'mediaGroup', 'content' => [['type' => 'media', 'attrs' => ['type' => 'external']]]], 'An external media needs a URL.'];

        yield 'media without collection' => [['type' => 'mediaGroup', 'content' => [['type' => 'media', 'attrs' => ['type' => 'file', 'id' => 'a']]]], 'A media needs an ID and a collection.'];

        yield 'inline card without URL' => [['type' => 'paragraph', 'content' => [['type' => 'inlineCard', 'attrs' => ['localId' => 'a']]]], 'An inline card needs a URL or data.'];

        yield 'block card without URL' => [['type' => 'blockCard', 'attrs' => ['width' => 1]], 'A block card needs a URL, data or a datasource.'];

        yield 'node not allowed here' => [['type' => 'paragraph', 'content' => [['type' => 'rule']]], 'Invalid content type "rule" for node "paragraph".'];

        yield 'mark not allowed here' => [['type' => 'rule', 'marks' => [['type' => 'strong']]], 'Invalid mark "strong" for node "rule".'];
    }

    #[DataProvider('provideMalformedDataAreRefusedCases')]
    public function testMalformedDataAreRefused(array $data): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Document::load($data);
    }

    public static function provideMalformedDataAreRefusedCases(): iterable
    {
        yield 'no type' => [[]];

        yield 'not a document' => [['type' => 'paragraph']];

        yield 'content is not a list' => [['type' => 'doc', 'content' => 'x']];

        yield 'child is not an object' => [['type' => 'doc', 'content' => ['x']]];

        yield 'child without type' => [['type' => 'doc', 'content' => [['content' => []]]]];
    }

    public function testNullAttributesAreMissingOnes(): void
    {
        $document = Document::load(['type' => 'doc', 'content' => [['type' => 'expand', 'attrs' => ['title' => null, 'future' => null], 'content' => []]]], strict: true);

        $this->assertSame('{"version":1,"type":"doc","content":[{"type":"expand","content":[]}]}', $document->toJson());
    }

    public function testFromJsonKeepsTheEmptyObjects(): void
    {
        $json = '{"version":1,"type":"doc","content":[{"type":"extension","attrs":{"extensionType":"a","extensionKey":"b","parameters":{"macroParams":{},"list":[],"map":{"0":"x"}}}},{"type":"paragraph","attrs":{},"content":[]}]}';

        $this->assertSame(str_replace(',"attrs":{},', ',', $json), Document::fromJson($json, strict: true)->toJson());
    }

    public function testFromJsonRefusesAnotherValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An ADF document is a JSON object.');

        Document::fromJson('"x"');
    }

    public function testFromJsonRefusesInvalidJson(): void
    {
        $this->expectException(\JsonException::class);

        Document::fromJson('{');
    }
}

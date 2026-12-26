<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node;

use DH\Adf\Node\Block\Document;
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

    public function testTableWithoutAttributes(): void
    {
        $document = Document::load(['type' => 'doc', 'content' => [
            ['type' => 'table', 'content' => []],
            ['type' => 'table', 'attrs' => ['layout' => 'wide'], 'content' => []],
        ]]);

        $this->assertJsonStringEqualsJsonString(json_encode([
            'type' => 'doc',
            'content' => [
                ['type' => 'table', 'attrs' => ['layout' => 'default', 'isNumberColumnEnabled' => false], 'content' => []],
                ['type' => 'table', 'attrs' => ['layout' => 'wide', 'isNumberColumnEnabled' => false], 'content' => []],
            ],
            'version' => 1,
        ]), $document->toJson());
    }

    public function testUnknownAttributesAreIgnored(): void
    {
        $document = Document::load(['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'attrs' => ['localId' => 'a', 'type' => 'heading', 'content' => 'x'], 'content' => [
                ['type' => 'hardBreak', 'attrs' => ['text' => "\n"]],
            ]],
        ]]);

        $this->assertJsonStringEqualsJsonString('{"type":"doc","content":[{"type":"paragraph","content":[{"type":"hardBreak"}]}],"version":1}', $document->toJson());
    }

    public function testUnsupportedNodeType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported node type "layoutSection".');

        Document::load(['type' => 'doc', 'content' => [['type' => 'layoutSection', 'content' => []]]]);
    }

    public function testUnsupportedMarkType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported node type "backgroundColor".');

        Document::load(['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'backgroundColor', 'attrs' => ['color' => '#ffffff']]]],
        ]]]]);
    }

    public function testExternalMediaNeedsAUrl(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Document::load(['type' => 'doc', 'content' => [['type' => 'mediaSingle', 'attrs' => ['layout' => 'center'], 'content' => [
            ['type' => 'media', 'attrs' => ['type' => 'external']],
        ]]]]);
    }
}

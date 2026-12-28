<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Template;

use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Template\Template;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class TemplateTest extends TestCase
{
    public function testGetVariables(): void
    {
        $document = new Document()
            ->heading(1)->text('{{ client }}: {{order.id}}')->end()
            ->paragraph()->text('{{ client }} {{ prénom }} {{ 1 }} {{}} {{ a b }}')->link('here', 'https://example.com/{{ path }}')->end()
            ->extension(null, 'com.example', 'key', ['macro' => ['value' => '{{ nested }}']])
        ;

        $this->assertSame(['client', 'order.id', 'prénom', 'path', 'nested'], new Template($document)->getVariables());
    }

    /**
     * @param array<string, mixed> $variables
     */
    #[DataProvider('provideRenderCases')]
    public function testRender(Document $document, array $variables, string $expected): void
    {
        $json = $document->toJson();
        $template = new Template($document);

        $this->assertSame($expected, $this->toContent($template->render($variables)));
        $this->assertSame($expected, $this->toContent($template->render($variables)), 'A template can be rendered again.');
        $this->assertSame($json, $document->toJson());
    }

    public static function provideRenderCases(): iterable
    {
        $paragraph = static fn (string $text): Document => new Document()->paragraph()->text($text)->end();
        $text = static fn (string $content): string => \sprintf('[{"type":"paragraph","content":[%s]}]', $content);
        $blocks = [new Paragraph()->append(new Text('{{ a }}')), new Rule()];

        yield 'texts and numbers' => [$paragraph('{{a}} and {{ b }}, {{ c }}'), ['a' => 'x', 'b' => 2, 'c' => 1.5], $text('{"type":"text","text":"x and 2, 1.5"}')];

        yield 'stringable' => [$paragraph('{{ a }}'), ['a' => new class implements \Stringable {
            public function __toString(): string
            {
                return 'x';
            }
        }], $text('{"type":"text","text":"x"}')];

        yield 'no text' => [$paragraph('x{{ a }}'), ['a' => null], $text('{"type":"text","text":"x"}')];

        yield 'nothing left in the paragraph' => [$paragraph('{{ a }}'), ['a' => ''], $text('')];

        yield 'non-breaking spaces of an editor' => [$paragraph("{{\u{A0}a\u{A0}}}"), ['a' => 'x'], $text('{"type":"text","text":"x"}')];

        yield 'a value is not a template' => [$paragraph('{{ a }} {{ b }}'), ['a' => '{{ b }}', 'b' => 'x'], $text('{"type":"text","text":"{{ b }} x"}')];

        yield 'marks' => [
            new Document()->paragraph()->text('Dear ')->strong('{{ a }}')->end(),
            ['a' => 'x'],
            $text('{"type":"text","text":"Dear "},{"type":"text","marks":[{"type":"strong"}],"text":"x"}'),
        ];

        yield 'variables across several texts' => [
            new Document()->paragraph()->text('é {')->strong('{ a')->em(' }')->text('} {{ b }} {{')->strong(' b }}!')->end(),
            ['a' => 'x', 'b' => 'y'],
            $text('{"type":"text","text":"é x"},{"type":"text","text":" y y"},{"type":"text","marks":[{"type":"strong"}],"text":"!"}'),
        ];

        yield 'line breaks' => [$paragraph('{{ a }}'), ['a' => "x\r\n\ny"], $text('{"type":"text","text":"x"},{"type":"hardBreak"},{"type":"hardBreak"},{"type":"text","text":"y"}')];

        yield 'line breaks in a block of code' => [new Document()->codeBlock()->text('{{ a }}')->end(), ['a' => "x\ny"], '[{"type":"codeBlock","content":[{"type":"text","text":"x\ny"}]}]'];

        yield 'inline node' => [$paragraph('Ask {{ a }}, {{ a }}'), ['a' => new Mention('1')], $text('{"type":"text","text":"Ask "},{"type":"mention","attrs":{"id":"1"}},{"type":"text","text":", "},{"type":"mention","attrs":{"id":"1"}}')];

        yield 'inline node alone' => [$paragraph('{{ a }}'), ['a' => [new Mention('1')]], $text('{"type":"mention","attrs":{"id":"1"}}')];

        yield 'blocks, whose variables are not replaced' => [$paragraph(' {{ a }} '), ['a' => $blocks], '[{"type":"paragraph","content":[{"type":"text","text":"{{ a }}"}]},{"type":"rule"}]'];

        yield 'document' => [$paragraph('{{ a }}'), ['a' => new Document()->rule()->end()], '[{"type":"rule"}]'];

        yield 'no block' => [$paragraph('{{ a }}'), ['a' => []], '[]'];

        yield 'attributes' => [
            new Document()->expand('About {{ a }}')->paragraph()->status('{{ a }}', 'blue')->end()->end(),
            ['a' => 'x'],
            '[{"type":"expand","attrs":{"title":"About x"},"content":[{"type":"paragraph","content":[{"type":"status","attrs":{"text":"x","color":"blue"}}]}]}]',
        ];

        yield 'parts of a URL' => [
            new Document()->paragraph()->link('{{ q }}', '{{ base }}/search?q={{ q }}')->end(),
            ['base' => 'https://example.com', 'q' => 'a&b c'],
            $text('{"type":"text","marks":[{"type":"link","attrs":{"href":"https://example.com/search?q=a%26b%20c"}}],"text":"a&b c"}'),
        ];
    }

    public function testRenderUnknownElements(): void
    {
        $json = '{"version":1,"type":"doc","content":[{"type":"future","attrs":{"a":{"b":"{{ x }}"}},"marks":[{"type":"futureMark","attrs":{"c":"{{ x }}"}}],"content":[{"type":"text","text":"{{ x }}"}]}]}';

        $this->assertJsonStringEqualsJsonString(str_replace('{{ x }}', 'y', $json), new Template(Document::fromJson($json))->render(['x' => 'y'])->toJson());
    }

    public function testRenderBlocksInALoop(): void
    {
        $list = new BulletList();

        foreach (['x', 'y'] as $item) {
            $list->append(new ListItem()->append(new Paragraph()->append(new Text($item, new Strong()))));
        }

        $template = new Template(new Document()->panel()->paragraph()->text('{{ items }}')->end()->end());

        $this->assertSame("> [!NOTE]\n> - **x**\n> - **y**", new MarkdownExporter()->export($template->render(['items' => $list])));
    }

    public function testMissingValues(): void
    {
        $template = new Template(new Document()->paragraph()->text('{{ a }} {{ b }} {{ c }}')->link('x', '#{{ c }}')->end());

        $this->assertSame(
            '[{"type":"paragraph","content":[{"type":"text","text":"{{ a }} x {{ c }}"},{"type":"text","marks":[{"type":"link","attrs":{"href":"#{{ c }}"}}],"text":"x"}]}]',
            $this->toContent($template->render(['b' => 'x'], ignoreMissing: true)),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing values for the variables: "a", "c".');

        $template->render(['b' => 'x']);
    }

    #[DataProvider('provideInvalidValuesCases')]
    public function testInvalidValues(Document $document, mixed $value, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new Template($document)->render(['a' => $value]);
    }

    public static function provideInvalidValuesCases(): iterable
    {
        yield 'boolean' => [new Document()->paragraph()->text('{{ a }}')->end(), true, 'Invalid value for the variable "a": it has to be a text, a number, a node or a list of nodes, not "bool".'];

        yield 'list of texts' => [new Document()->paragraph()->text('{{ a }}')->end(), ['x'], 'not "array".'];

        yield 'block in a text' => [new Document()->paragraph()->text('x {{ a }}')->end(), new Rule(), 'Invalid content type "rule" for node "paragraph".'];

        yield 'node in an attribute' => [new Document()->expand('{{ a }}')->end(), new Rule(), 'Invalid value for the variable "a": the attribute "title" cannot have nodes.'];
    }

    private function toContent(Document $document): string
    {
        return json_encode($document->getContent(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Schema;

use DH\Adf\Enum\Alignment;
use DH\Adf\Enum\BreakoutMode;
use DH\Adf\Enum\CardLayout;
use DH\Adf\Enum\MediaLayout;
use DH\Adf\Enum\MediaWidthType;
use DH\Adf\Enum\PanelType;
use DH\Adf\Enum\StatusColor;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Enum\TaskState;
use DH\Adf\Enum\VerticalAlignment;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Element;
use DH\Adf\Node\Mark\Annotation;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\FontSize;
use DH\Adf\Node\Mark\Fragment;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Node;
use DH\Adf\Node\Schema;
use JsonSchema\Validator;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * Builds a document with every node and every mark, and validates it against the ADF schema.
 *
 * @internal
 */
#[Small]
final class BuilderTest extends TestCase
{
    public function testBuiltDocumentIsValid(): void
    {
        $this->assertSame([], $this->validate($this->build()));
    }

    public function testSchemaIsApplied(): void
    {
        // a color which is not "#rrggbb"
        $this->assertNotSame([], $this->validate(new Document()->paragraph()->color('x', 'red')->end()));
    }

    public function testDocumentHasEveryNodeAndMark(): void
    {
        $types = [];
        $collect = static function (Node $node) use (&$collect, &$types): void {
            foreach ([$node, ...$node->getMarks()] as $element) {
                Assert::assertInstanceOf(Element::class, $element);
                $types[$element->getType()] = true;
            }

            if ($node instanceof BlockNode) {
                array_map($collect, $node->getContent());
            }
        };
        $collect($this->build());

        $this->assertEqualsCanonicalizing([...array_keys(Schema::NODES), ...array_keys(Schema::MARKS)], array_keys($types));
    }

    public function testBuiltDocumentIsLoaded(): void
    {
        $json = $this->build()->toJson();

        $this->assertSame($json, Document::fromJson($json, strict: true)->toJson());
    }

    /**
     * @return list<array<string, mixed>> errors
     */
    private function validate(Document $document): array
    {
        $validator = new Validator();
        $value = json_decode($document->toJson());
        $validator->validate($value, json_decode(file_get_contents(AdfSchema::FILE)));

        return $validator->getErrors();
    }

    private function build(): Document
    {
        return new Document()
            ->heading(1)->align(Alignment::Center)->text('Title')->end()
            ->paragraph()->indent(2)
                ->text('text ')->strong('strong ')->em('em ')->underline('underline ')->strike('strike ')->code('code ')->sub('sub')->sup('sup')
                ->color('color ', '#ff5630')->backgroundColor('background ', '#fedec8')->link('link', 'https://example.com', 'Title')
                ->text('comment', new Annotation('comment-1'))
                ->break()
                ->mention('123', '@Luke', 'CONTAINER', 'DEFAULT')->emoji('tada', '1f389', '🎉')->date(new \DateTimeImmutable('2024-12-26'))
                ->status('Done', StatusColor::Green)->status('Custom', '#ff5630')->inlineCard('https://example.com')->placeholder('Type here')
                ->inlineExtension('com.example', 'inline', ['a' => 1])->mediaInline('id', 'collection', 'image', 'Alt')
            ->end()
            ->paragraph()->mark(new FontSize())->text('small')->end()
            ->bulletList()
                ->item()->paragraph()->text('item')->end()
                    ->orderedList(3)->item()->paragraph()->end()->end()->end()
                    ->taskList('list')->item(true, 'item')->text('to do')->end()->end()
                    ->codeBlock('php')->end()
                    ->mediaSingle('center')->externalMedia('https://example.com/a.png')->end()->end()
                    ->extension(null, 'com.example', 'toc')
                ->end()
            ->end()
            ->taskList('tasks')
                ->item(TaskState::Done, 'done')->text('done')->end()
                ->item()->end()
                ->taskList()->item()->end()->end()
                ->blockItem('DONE')->paragraph()->text('done')->end()->end()
            ->end()
            ->decisionList()->item()->text('decision')->end()->end()
            ->codeBlock('php', wrap: true, hideLineNumbers: true)->mark(new Breakout(BreakoutMode::Wide, 960))->text('<?php')->end()
            ->blockquote()->paragraph()->text('quote')->end()->end()
            ->rule()->end()
            ->panel(PanelType::Tip)->paragraph()->text('tip')->end()->end()
            ->panel(PanelType::Custom, ':tada:', '1f389', '🎉', '#deebff')->paragraph()->end()->end()
            ->mediaSingle(MediaLayout::WrapLeft, 320, MediaWidthType::Pixel)
                ->media('id', 'file', 'collection', 640, 480, 'key')->mark(new Link('https://example.com'), new Border(1, '#091e4224'))->end()
                ->caption()->text('caption')->end()
            ->end()
            ->mediaGroup()->media('id', 'link', 'collection')->end()->end()
            ->table(TableLayout::Default, true, 760, 'table')->mark(new Fragment('fragment', 'Table'))
                ->row()->header()->paragraph()->text('header')->end()->end()->end()
                ->row()
                    ->cell('#deebff', 2, 1, [100, 200.5], VerticalAlignment::Middle)
                        ->nestedExpand()->paragraph()->end()->end()
                        ->nestedExpand('title')->paragraph()->end()->end()
                    ->end()
                ->end()
            ->end()
            ->expand('expand')->mark(new Breakout('full-width'))->paragraph()->end()->nestedExpand('nested')->paragraph()->end()->end()->end()
            ->expand()->table()->row()->cell()->paragraph()->end()->end()->end()->end()->end()
            ->blockCard('https://example.com')
            ->blockCard(datasource: ['id' => 'a', 'parameters' => ['jql' => 'x'], 'views' => [['type' => 'table']]], width: 760, layout: CardLayout::Wide)
            ->embedCard('https://example.com', width: 80, originalHeight: 600, originalWidth: 800)
            ->append(new Extension('wide', 'com.example', 'chart', ['a' => 1], 'chart', 'Chart')->mark(new DataConsumer(['fragment'])))
            ->bodiedExtension('default', 'com.example', 'excerpt')->paragraph()->text('body')->end()->end()
            ->layoutSection()
                ->column(50)->paragraph()->end()->end()
                ->column(50, 'top')->paragraph()->end()->end()
            ->end()
            ->syncBlock('resource')
            ->bodiedSyncBlock('resource')->paragraph()->end()->end()
        ;
    }
}

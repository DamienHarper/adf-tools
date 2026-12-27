<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BlockCardBuilder;
use DH\Adf\Builder\BlockquoteBuilder;
use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\DecisionListBuilder;
use DH\Adf\Builder\EmbedCardBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\HeadingBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\NestedExpandBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\PanelBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\TableBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Node;

/**
 * Content the reader unfolds.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/expand
 */
final class Expand extends BlockNode
{
    use BlockCardBuilder;
    use BlockquoteBuilder;
    use BulletListBuilder;
    use CodeBlockBuilder;
    use DecisionListBuilder;
    use EmbedCardBuilder;
    use ExtensionBuilder;
    use HeadingBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use NestedExpandBuilder;
    use OrderedListBuilder;
    use PanelBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use TableBuilder;
    use TaskListBuilder;

    public const string TYPE = 'expand';

    protected const array ALLOWED_CONTENT = [
        BlockCard::class,
        Blockquote::class,
        BulletList::class,
        CodeBlock::class,
        DecisionList::class,
        EmbedCard::class,
        Extension::class,
        Heading::class,
        MediaGroup::class,
        MediaSingle::class,
        NestedExpand::class,
        OrderedList::class,
        Panel::class,
        Paragraph::class,
        Rule::class,
        Table::class,
        TaskList::class,
    ];

    protected const array ALLOWED_MARKS = [
        Breakout::class,
    ];

    /**
     * @param null|string $title Title, always visible
     */
    public function __construct(
        private readonly ?string $title = null,
    ) {}

    public function getTitle(): ?string
    {
        return $this->title;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'title' => $this->title,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->string('title'));
    }
}

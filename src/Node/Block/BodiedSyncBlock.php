<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BlockCardBuilder;
use DH\Adf\Builder\BlockquoteBuilder;
use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\DecisionListBuilder;
use DH\Adf\Builder\EmbedCardBuilder;
use DH\Adf\Builder\ExpandBuilder;
use DH\Adf\Builder\HeadingBuilder;
use DH\Adf\Builder\LayoutSectionBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\PanelBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\TableBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Node;

/**
 * Source of a content synchronized in other documents.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class BodiedSyncBlock extends BlockNode
{
    use BlockCardBuilder;
    use BlockquoteBuilder;
    use BulletListBuilder;
    use CodeBlockBuilder;
    use DecisionListBuilder;
    use EmbedCardBuilder;
    use ExpandBuilder;
    use HeadingBuilder;
    use LayoutSectionBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use PanelBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use TableBuilder;
    use TaskListBuilder;

    public const string TYPE = 'bodiedSyncBlock';

    protected const array ALLOWED_CONTENT = [
        BlockCard::class,
        Blockquote::class,
        BulletList::class,
        CodeBlock::class,
        DecisionList::class,
        EmbedCard::class,
        Expand::class,
        Heading::class,
        LayoutSection::class,
        MediaGroup::class,
        MediaSingle::class,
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

    protected const bool REQUIRES_LOCAL_ID = true;

    /**
     * @param string      $resourceId Identifier of the synchronized content
     * @param null|string $localId    Identifier of the node in the document
     */
    public function __construct(
        private readonly string $resourceId,
        ?string $localId = null,
    ) {
        $this->setLocalId($localId);
    }

    public function getResourceId(): string
    {
        return $this->resourceId;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'resourceId' => $this->resourceId,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('resourceId'));
    }
}

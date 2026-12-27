<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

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
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Enum\VerticalAlignment;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\MediaGroup;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Header cell of a table.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table_header
 */
final class TableHeader extends BlockNode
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
    use TaskListBuilder;

    public const string TYPE = 'tableHeader';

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
        TaskList::class,
    ];

    private readonly ?VerticalAlignment $valign;

    /**
     * @param null|string                   $background Background color, such as `#deebff`
     * @param null|int                      $colspan    Number of columns the cell spans
     * @param null|int                      $rowspan    Number of rows the cell spans
     * @param null|list<float|int>          $colwidth   Width of each spanned column, in pixels
     * @param null|string|VerticalAlignment $valign     Vertical alignment of the content
     */
    public function __construct(
        private readonly ?string $background = null,
        private readonly ?int $colspan = null,
        private readonly ?int $rowspan = null,
        private readonly ?array $colwidth = null,
        string|VerticalAlignment|null $valign = null,
    ) {
        $this->valign = self::toEnum(VerticalAlignment::class, $valign);
    }

    public function getBackground(): ?string
    {
        return $this->background;
    }

    public function getColspan(): ?int
    {
        return $this->colspan;
    }

    public function getRowspan(): ?int
    {
        return $this->rowspan;
    }

    /**
     * @return null|list<float|int>
     */
    public function getColwidth(): ?array
    {
        return $this->colwidth;
    }

    public function getValign(): ?VerticalAlignment
    {
        return $this->valign;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'background' => $this->background,
            'colspan' => $this->colspan,
            'rowspan' => $this->rowspan,
            'colwidth' => $this->colwidth,
            'valign' => $this->valign,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('background'),
            $attributes->int('colspan'),
            $attributes->int('rowspan'),
            $attributes->numbers('colwidth'),
            $attributes->string('valign'),
        );
    }
}

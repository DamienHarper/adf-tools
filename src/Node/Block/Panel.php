<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BlockCardBuilder;
use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\DecisionListBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\HeadingBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Panel that highlights a content.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/panel
 */
final class Panel extends BlockNode
{
    use BlockCardBuilder;
    use BulletListBuilder;
    use CodeBlockBuilder;
    use DecisionListBuilder;
    use ExtensionBuilder;
    use HeadingBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use TaskListBuilder;

    public const string TYPE = 'panel';

    protected const array ALLOWED_CONTENT = [
        BlockCard::class,
        BulletList::class,
        CodeBlock::class,
        DecisionList::class,
        Extension::class,
        Heading::class,
        MediaGroup::class,
        MediaSingle::class,
        OrderedList::class,
        Paragraph::class,
        Rule::class,
        TaskList::class,
    ];

    private readonly PanelType $panelType;

    /**
     * @param PanelType|string $panelType     Type of the panel
     * @param null|string      $panelIcon     Short name of the emoji of a custom panel, such as `:tada:`
     * @param null|string      $panelIconId   Identifier of this emoji
     * @param null|string      $panelIconText Unicode text of this emoji
     * @param null|string      $panelColor    Background color of a custom panel, such as `#deebff`
     */
    public function __construct(
        PanelType|string $panelType = PanelType::Info,
        private readonly ?string $panelIcon = null,
        private readonly ?string $panelIconId = null,
        private readonly ?string $panelIconText = null,
        private readonly ?string $panelColor = null,
    ) {
        $this->panelType = self::toEnum(PanelType::class, $panelType);
    }

    public function getPanelType(): PanelType
    {
        return $this->panelType;
    }

    public function getPanelIcon(): ?string
    {
        return $this->panelIcon;
    }

    public function getPanelIconId(): ?string
    {
        return $this->panelIconId;
    }

    public function getPanelIconText(): ?string
    {
        return $this->panelIconText;
    }

    public function getPanelColor(): ?string
    {
        return $this->panelColor;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'panelType' => $this->panelType,
            'panelIcon' => $this->panelIcon,
            'panelIconId' => $this->panelIconId,
            'panelIconText' => $this->panelIconText,
            'panelColor' => $this->panelColor,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('panelType'),
            $attributes->string('panelIcon'),
            $attributes->string('panelIconId'),
            $attributes->string('panelIconText'),
            $attributes->string('panelColor'),
        );
    }
}

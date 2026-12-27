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
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\PanelBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\TableBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Enum\ExtensionLayout;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Fragment;
use DH\Adf\Node\Node;

/**
 * Extension (macro) with a content.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class BodiedExtension extends BlockNode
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
    use OrderedListBuilder;
    use PanelBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use TableBuilder;
    use TaskListBuilder;

    public const string TYPE = 'bodiedExtension';

    protected const array ALLOWED_CONTENT = [
        Blockquote::class,
        BlockCard::class,
        BulletList::class,
        CodeBlock::class,
        DecisionList::class,
        EmbedCard::class,
        Extension::class,
        Heading::class,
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
        DataConsumer::class,
        Fragment::class,
    ];

    private readonly ?ExtensionLayout $layout;

    private readonly mixed $parameters;

    /**
     * @param null|ExtensionLayout|string $layout        Layout of the extension
     * @param string                      $extensionType Type of the extension, such as `com.atlassian.confluence.macro.core`
     * @param string                      $extensionKey  Key of the extension, such as `toc`
     * @param mixed                       $parameters    Parameters of the extension
     * @param null|string                 $localId       Identifier of the node in the document
     * @param null|string                 $text          Text shown when the extension cannot be
     */
    public function __construct(
        ExtensionLayout|string|null $layout,
        private readonly string $extensionType,
        private readonly string $extensionKey,
        mixed $parameters = null,
        ?string $localId = null,
        private readonly ?string $text = null,
    ) {
        $this->layout = self::toEnum(ExtensionLayout::class, $layout);
        // an empty array would be serialized as a list
        $this->parameters = [] === $parameters ? null : $parameters;
        $this->setLocalId($localId);
    }

    public function getLayout(): ?ExtensionLayout
    {
        return $this->layout;
    }

    public function getExtensionType(): string
    {
        return $this->extensionType;
    }

    public function getExtensionKey(): string
    {
        return $this->extensionKey;
    }

    public function getParameters(): mixed
    {
        return $this->parameters;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'layout' => $this->layout,
            'extensionType' => $this->extensionType,
            'extensionKey' => $this->extensionKey,
            'parameters' => $this->parameters,
            'text' => $this->text,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('layout'),
            $attributes->requiredString('extensionType'),
            $attributes->requiredString('extensionKey'),
            $attributes->get('parameters'),
            text: $attributes->string('text'),
        );
    }
}

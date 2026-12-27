<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Enum\TaskState;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Task made of paragraphs.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class BlockTaskItem extends BlockNode
{
    use ExtensionBuilder;
    use ParagraphBuilder;

    public const string TYPE = 'blockTaskItem';

    protected const array ALLOWED_CONTENT = [
        Extension::class,
        Paragraph::class,
    ];

    protected const bool REQUIRES_LOCAL_ID = true;

    private readonly TaskState $state;

    /**
     * @param bool|string|TaskState $state   State of the task; `true` for a task to do
     * @param null|string           $localId Identifier of the node in the document
     */
    public function __construct(
        bool|string|TaskState $state = TaskState::Todo,
        ?string $localId = null,
    ) {
        $this->state = \is_bool($state) ? ($state ? TaskState::Todo : TaskState::Done) : self::toEnum(TaskState::class, $state);
        $this->setLocalId($localId);
    }

    public function getState(): TaskState
    {
        return $this->state;
    }

    public function isOpen(): bool
    {
        return TaskState::Todo === $this->state;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'state' => $this->state,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('state'));
    }
}

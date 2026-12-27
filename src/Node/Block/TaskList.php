<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BlockTaskItemBuilder;
use DH\Adf\Builder\TaskItemBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\BlockTaskItem;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Node;

/**
 * List of tasks.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 */
final class TaskList extends BlockNode
{
    use BlockTaskItemBuilder;
    use TaskItemBuilder;
    use TaskListBuilder;

    public const string TYPE = 'taskList';

    protected const array ALLOWED_CONTENT = [
        BlockTaskItem::class,
        TaskItem::class,
        self::class,
    ];

    protected const bool REQUIRES_LOCAL_ID = true;

    /**
     * @param null|string $localId Identifier of the node in the document
     */
    public function __construct(
        ?string $localId = null,
    ) {
        $this->setLocalId($localId);
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}

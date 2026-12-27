<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\TaskState;
use DH\Adf\Node\Child\BlockTaskItem;
use DH\Adf\Node\Node;

trait BlockTaskItemBuilder
{
    /**
     * Adds a task made of paragraphs.
     *
     * @param bool|string|TaskState $state   State of the task; `true` for a task to do
     * @param null|string           $localId Identifier of the node in the document
     *
     * @return BlockTaskItem<static>
     */
    public function blockItem(bool|string|TaskState $state = TaskState::Todo, ?string $localId = null): BlockTaskItem
    {
        /** @var BlockTaskItem<static> $node */
        $node = new BlockTaskItem($state, $localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

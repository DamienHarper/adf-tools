<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\TaskState;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Node;

trait TaskItemBuilder
{
    /**
     * Adds a task.
     *
     * @param bool|string|TaskState $state   State of the task; `true` for a task to do
     * @param null|string           $localId Identifier of the node in the document
     *
     * @return TaskItem<static>
     */
    public function item(bool|string|TaskState $state = TaskState::Todo, ?string $localId = null): TaskItem
    {
        /** @var TaskItem<static> $node */
        $node = new TaskItem($state, $localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

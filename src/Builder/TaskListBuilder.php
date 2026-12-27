<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\Node;

trait TaskListBuilder
{
    /**
     * Adds a list of tasks.
     *
     * @param null|string $localId Identifier of the node in the document
     *
     * @return TaskList<static>
     */
    public function taskList(?string $localId = null): TaskList
    {
        /** @var TaskList<static> $node */
        $node = new TaskList($localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\TaskList;

trait TaskListBuilder
{
    use BuilderInterface;

    public function tasklist(?string $localId = null): TaskList
    {
        $block = new TaskList($this, $localId);
        $this->append($block);

        return $block;
    }
}

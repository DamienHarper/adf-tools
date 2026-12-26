<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\TaskItem;

trait TaskItemBuilder
{
    use BuilderInterface;

    public function item(bool $todo, ?string $localId = null): TaskItem
    {
        $block = new TaskItem($todo, $this, $localId);
        $this->append($block);

        return $block;
    }
}

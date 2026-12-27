<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Node;

trait ListItemBuilder
{
    /**
     * Adds an item.
     *
     * @return ListItem<static>
     */
    public function item(): ListItem
    {
        /** @var ListItem<static> $node */
        $node = new ListItem();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

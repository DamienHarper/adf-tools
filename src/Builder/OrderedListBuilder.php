<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Node;

trait OrderedListBuilder
{
    /**
     * Adds a numbered list.
     *
     * @param null|int $order Number of the first item
     *
     * @return OrderedList<static>
     */
    public function orderedList(?int $order = null): OrderedList
    {
        /** @var OrderedList<static> $node */
        $node = new OrderedList($order);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

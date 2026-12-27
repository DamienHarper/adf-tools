<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Node;

trait NestedExpandBuilder
{
    /**
     * Adds a content the reader unfolds.
     *
     * @param null|string $title Title, always visible
     *
     * @return NestedExpand<static>
     */
    public function nestedExpand(?string $title = null): NestedExpand
    {
        /** @var NestedExpand<static> $node */
        $node = new NestedExpand($title);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

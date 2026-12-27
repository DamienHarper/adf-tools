<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Node;

trait ExpandBuilder
{
    /**
     * Adds a content the reader unfolds.
     *
     * @param null|string $title Title, always visible
     *
     * @return Expand<static>
     */
    public function expand(?string $title = null): Expand
    {
        /** @var Expand<static> $node */
        $node = new Expand($title);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

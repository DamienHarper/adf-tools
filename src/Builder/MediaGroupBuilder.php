<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\MediaGroup;
use DH\Adf\Node\Node;

trait MediaGroupBuilder
{
    /**
     * Adds a group of media.
     *
     * @return MediaGroup<static>
     */
    public function mediaGroup(): MediaGroup
    {
        /** @var MediaGroup<static> $node */
        $node = new MediaGroup();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

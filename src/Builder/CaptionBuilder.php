<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Node;

trait CaptionBuilder
{
    /**
     * Adds the caption of the media.
     *
     * @return Caption<static>
     */
    public function caption(): Caption
    {
        /** @var Caption<static> $node */
        $node = new Caption();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\SyncBlock;
use DH\Adf\Node\Node;

trait SyncBlockBuilder
{
    /**
     * Adds a content synchronized from another document.
     *
     * @param string      $resourceId Identifier of the synchronized content
     * @param null|string $localId    Identifier of the node in the document
     */
    public function syncBlock(string $resourceId, ?string $localId = null): static
    {
        return $this->append(new SyncBlock($resourceId, $localId));
    }

    abstract public function append(Node ...$nodes): static;
}

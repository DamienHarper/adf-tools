<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\BodiedSyncBlock;
use DH\Adf\Node\Node;

trait BodiedSyncBlockBuilder
{
    /**
     * Adds the source of a content synchronized in other documents.
     *
     * @param string      $resourceId Identifier of the synchronized content
     * @param null|string $localId    Identifier of the node in the document
     *
     * @return BodiedSyncBlock<static>
     */
    public function bodiedSyncBlock(string $resourceId, ?string $localId = null): BodiedSyncBlock
    {
        /** @var BodiedSyncBlock<static> $node */
        $node = new BodiedSyncBlock($resourceId, $localId);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

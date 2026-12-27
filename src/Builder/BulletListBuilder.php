<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Node;

trait BulletListBuilder
{
    /**
     * Adds a bullet list.
     *
     * @return BulletList<static>
     */
    public function bulletList(): BulletList
    {
        /** @var BulletList<static> $node */
        $node = new BulletList();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

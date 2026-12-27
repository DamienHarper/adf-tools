<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Node;

trait LayoutSectionBuilder
{
    /**
     * Adds a section divided into columns.
     *
     * @return LayoutSection<static>
     */
    public function layoutSection(): LayoutSection
    {
        /** @var LayoutSection<static> $node */
        $node = new LayoutSection();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\VerticalAlignment;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Node;

trait LayoutColumnBuilder
{
    /**
     * Adds a column.
     *
     * @param float|int                     $width  Width of the column, as a percentage
     * @param null|string|VerticalAlignment $valign Vertical alignment of the content
     *
     * @return LayoutColumn<static>
     */
    public function column(float|int $width, string|VerticalAlignment|null $valign = null): LayoutColumn
    {
        /** @var LayoutColumn<static> $node */
        $node = new LayoutColumn($width, $valign);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

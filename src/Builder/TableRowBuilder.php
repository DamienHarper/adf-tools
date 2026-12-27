<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Node;

trait TableRowBuilder
{
    /**
     * Adds a row.
     *
     * @return TableRow<static>
     */
    public function row(): TableRow
    {
        /** @var TableRow<static> $node */
        $node = new TableRow();
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

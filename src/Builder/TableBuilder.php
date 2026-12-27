<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\TableDisplayMode;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Node;

trait TableBuilder
{
    /**
     * Adds a table.
     *
     * @param null|string|TableLayout      $layout                Layout of the table
     * @param null|bool                    $isNumberColumnEnabled Whether the rows are numbered
     * @param null|float|int               $width                 Width of the table, in pixels
     * @param null|string                  $localId               Identifier of the node in the document
     * @param null|string|TableDisplayMode $displayMode           Whether the columns shrink on a narrow screen
     *
     * @return Table<static>
     */
    public function table(
        string|TableLayout|null $layout = null,
        ?bool $isNumberColumnEnabled = null,
        float|int|null $width = null,
        ?string $localId = null,
        string|TableDisplayMode|null $displayMode = null,
    ): Table {
        /** @var Table<static> $node */
        $node = new Table($layout, $isNumberColumnEnabled, $width, $localId, $displayMode);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\VerticalAlignment;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Node;

trait TableCellBuilder
{
    /**
     * Adds a cell.
     *
     * @param null|string                   $background Background color, such as `#deebff`
     * @param null|int                      $colspan    Number of columns the cell spans
     * @param null|int                      $rowspan    Number of rows the cell spans
     * @param null|list<float|int>          $colwidth   Width of each spanned column, in pixels
     * @param null|string|VerticalAlignment $valign     Vertical alignment of the content
     *
     * @return TableCell<static>
     */
    public function cell(
        ?string $background = null,
        ?int $colspan = null,
        ?int $rowspan = null,
        ?array $colwidth = null,
        string|VerticalAlignment|null $valign = null,
    ): TableCell {
        /** @var TableCell<static> $node */
        $node = new TableCell($background, $colspan, $rowspan, $colwidth, $valign);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

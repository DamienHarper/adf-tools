<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\VerticalAlignment;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Node;

trait TableHeaderBuilder
{
    /**
     * Adds a header cell.
     *
     * @param null|string                   $background Background color, such as `#deebff`
     * @param null|int                      $colspan    Number of columns the cell spans
     * @param null|int                      $rowspan    Number of rows the cell spans
     * @param null|list<float|int>          $colwidth   Width of each spanned column, in pixels
     * @param null|string|VerticalAlignment $valign     Vertical alignment of the content
     *
     * @return TableHeader<static>
     */
    public function header(
        ?string $background = null,
        ?int $colspan = null,
        ?int $rowspan = null,
        ?array $colwidth = null,
        string|VerticalAlignment|null $valign = null,
    ): TableHeader {
        /** @var TableHeader<static> $node */
        $node = new TableHeader($background, $colspan, $rowspan, $colwidth, $valign);
        $this->append($node);

        return $node;
    }

    abstract public function append(Node ...$nodes): static;
}

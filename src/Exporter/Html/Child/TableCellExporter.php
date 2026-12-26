<?php

declare(strict_types=1);

namespace DH\Adf\Exporter\Html\Child;

use DH\Adf\Exporter\Html\HtmlExporter;
use DH\Adf\Node\Child\TableCell;

class TableCellExporter extends HtmlExporter
{
    protected const TAG = 'td';

    public function __construct(TableCell $node)
    {
        parent::__construct($node);

        $attributes = [];
        if (null !== $node->getBackground() && self::isSafeColor($node->getBackground())) {
            $attributes[] = \sprintf(' style="background-color: %s"', $node->getBackground());
        }
        if (null !== $node->getColspan()) {
            $attributes[] = \sprintf(' colspan="%d"', $node->getColspan());
        }
        if (null !== $node->getRowspan()) {
            $attributes[] = \sprintf(' rowspan="%d"', $node->getRowspan());
        }
        // TODO: support colwidth

        $this->tags = [
            \sprintf('<%s%s>', static::TAG, implode('', $attributes)),
            \sprintf('</%s>', static::TAG),
        ];
    }
}

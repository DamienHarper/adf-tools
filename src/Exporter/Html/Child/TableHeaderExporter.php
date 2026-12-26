<?php

declare(strict_types=1);

namespace DH\Adf\Exporter\Html\Child;

use DH\Adf\Node\Child\TableHeader;

class TableHeaderExporter extends TableCellExporter
{
    protected const TAG = 'th';

    public function __construct(TableHeader $node)
    {
        parent::__construct($node);
    }
}

<?php

declare(strict_types=1);

namespace DH\Adf\Exporter\Html\Block;

use DH\Adf\Exporter\Html\HtmlExporter;
use DH\Adf\Node\Block\OrderedList;

class OrderedListExporter extends HtmlExporter
{
    public function __construct(OrderedList $node)
    {
        parent::__construct($node);
        $order = $node->getOrder();
        $this->tags = [null === $order || 1 === $order ? '<ol>' : \sprintf('<ol start="%d">', $order), '</ol>'];
    }
}

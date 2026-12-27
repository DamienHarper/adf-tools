<?php

declare(strict_types=1);

namespace DH\Adf\Exporter\Html\Mark;

use DH\Adf\Exporter\Html\HtmlExporter;
use DH\Adf\Node\Mark\Strong;

class StrongExporter extends HtmlExporter
{
    public function __construct(Strong $node, private readonly string $text)
    {
        parent::__construct($node);
        $this->tags = ['<strong>', '</strong>'];
    }

    public function export(): string
    {
        return $this->tags[0].$this->text.$this->tags[1];
    }
}

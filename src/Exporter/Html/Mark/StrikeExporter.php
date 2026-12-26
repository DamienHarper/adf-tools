<?php

declare(strict_types=1);

namespace DH\Adf\Exporter\Html\Mark;

use DH\Adf\Exporter\Html\HtmlExporter;
use DH\Adf\Node\Mark\Strike;

class StrikeExporter extends HtmlExporter
{
    public function __construct(Strike $node, private readonly string $text)
    {
        parent::__construct($node);
        $this->tags = ['<s>', '</s>'];
    }

    public function export(): string
    {
        return $this->tags[0].$this->text.$this->tags[1];
    }
}

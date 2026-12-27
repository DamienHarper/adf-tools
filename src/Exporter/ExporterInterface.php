<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Node\Node;

/**
 * Turns a document, or any node of a document, into another format.
 */
interface ExporterInterface
{
    public function export(Node $node): string;
}

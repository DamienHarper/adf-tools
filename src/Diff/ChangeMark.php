<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Mark of what changed in the document of a comparison. It is for the exporters: ADF has no such mark.
 */
abstract class ChangeMark extends MarkNode
{
    final public function __construct() {}

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new static();
    }
}

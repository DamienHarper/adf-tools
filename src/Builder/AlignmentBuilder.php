<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\Alignment as AlignmentValue;
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\MarkNode;

trait AlignmentBuilder
{
    /**
     * Centers the text, or aligns it with the end of the line.
     */
    public function align(AlignmentValue|string $alignment): static
    {
        return $this->mark(new Alignment($alignment));
    }

    /**
     * Indents the text.
     *
     * @param int $level Level, from 1 to 6
     */
    public function indent(int $level = 1): static
    {
        return $this->mark(new Indentation($level));
    }

    abstract public function mark(MarkNode ...$marks): static;
}

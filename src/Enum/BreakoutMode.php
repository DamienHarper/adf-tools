<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Width of a block that goes beyond the text.
 */
enum BreakoutMode: string
{
    case Wide = 'wide';
    case FullWidth = 'full-width';
}

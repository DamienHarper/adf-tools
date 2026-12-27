<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Layout of a table.
 */
enum TableLayout: string
{
    case Wide = 'wide';
    case FullWidth = 'full-width';
    case Center = 'center';
    case AlignEnd = 'align-end';
    case AlignStart = 'align-start';
    case Default = 'default';
}

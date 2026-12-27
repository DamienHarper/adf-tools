<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Vertical alignment of a table cell or of a layout column.
 */
enum VerticalAlignment: string
{
    case Top = 'top';
    case Middle = 'middle';
    case Bottom = 'bottom';
}

<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Whether the columns of a table shrink on a narrow screen.
 */
enum TableDisplayMode: string
{
    case Default = 'default';
    case Fixed = 'fixed';
}

<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Unit of the width of a single media.
 */
enum MediaWidthType: string
{
    case Percentage = 'percentage';
    case Pixel = 'pixel';
}

<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Named colors of a status, which also accepts a "#rrggbb" color.
 */
enum StatusColor: string
{
    case Neutral = 'neutral';
    case Purple = 'purple';
    case Blue = 'blue';
    case Red = 'red';
    case Yellow = 'yellow';
    case Green = 'green';
}

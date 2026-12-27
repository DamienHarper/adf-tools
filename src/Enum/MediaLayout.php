<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Layout of a single media.
 */
enum MediaLayout: string
{
    case Wide = 'wide';
    case FullWidth = 'full-width';
    case Center = 'center';
    case WrapRight = 'wrap-right';
    case WrapLeft = 'wrap-left';
    case AlignEnd = 'align-end';
    case AlignStart = 'align-start';
}

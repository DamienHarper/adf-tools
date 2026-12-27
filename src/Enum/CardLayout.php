<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Layout of a block card or of an embed card.
 */
enum CardLayout: string
{
    case Wide = 'wide';
    case FullWidth = 'full-width';
    case Center = 'center';
    case WrapRight = 'wrap-right';
    case WrapLeft = 'wrap-left';
    case AlignEnd = 'align-end';
    case AlignStart = 'align-start';
}

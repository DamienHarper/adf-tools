<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Layout of an extension.
 */
enum ExtensionLayout: string
{
    case Wide = 'wide';
    case FullWidth = 'full-width';
    case Default = 'default';
}

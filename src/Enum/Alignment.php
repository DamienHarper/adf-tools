<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Alignment of a paragraph or of a heading. The start alignment is the default one: it has no mark.
 */
enum Alignment: string
{
    case Center = 'center';
    case End = 'end';
}

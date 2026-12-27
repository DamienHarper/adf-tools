<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Type of an inline media.
 */
enum MediaInlineType: string
{
    case Link = 'link';
    case File = 'file';
    case Image = 'image';
}

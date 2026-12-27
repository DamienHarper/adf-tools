<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Type of a media.
 */
enum MediaType: string
{
    case Link = 'link';
    case File = 'file';
    case External = 'external';
}

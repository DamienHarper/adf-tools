<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Type of a mentioned user.
 */
enum UserType: string
{
    case Default = 'DEFAULT';
    case Special = 'SPECIAL';
    case App = 'APP';
}

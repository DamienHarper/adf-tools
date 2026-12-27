<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * Type of a panel.
 */
enum PanelType: string
{
    case Info = 'info';
    case Note = 'note';
    case Tip = 'tip';
    case Warning = 'warning';
    case Error = 'error';
    case Success = 'success';
    case Custom = 'custom';
}

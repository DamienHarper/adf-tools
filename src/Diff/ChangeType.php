<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

/**
 * What happened to a node between two versions of a document.
 */
enum ChangeType: string
{
    case Added = 'added';
    case Removed = 'removed';
    case Changed = 'changed';
}

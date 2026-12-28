<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

/**
 * What the old version of a document has, and not the new one.
 */
final class Deleted extends ChangeMark
{
    public const string TYPE = 'deleted';
}

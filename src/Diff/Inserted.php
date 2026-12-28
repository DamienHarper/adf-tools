<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

/**
 * What the new version of a document has, and not the old one.
 */
final class Inserted extends ChangeMark
{
    public const string TYPE = 'inserted';
}

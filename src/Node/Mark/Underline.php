<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Underline.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/underline
 */
final class Underline extends MarkNode
{
    public const string TYPE = 'underline';

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}

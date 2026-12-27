<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Strikethrough.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/strike
 */
final class Strike extends MarkNode
{
    public const string TYPE = 'strike';

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}

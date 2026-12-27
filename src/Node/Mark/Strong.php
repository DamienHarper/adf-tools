<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Strong (bold).
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/strong
 */
final class Strong extends MarkNode
{
    public const string TYPE = 'strong';

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}

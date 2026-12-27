<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\Node;

/**
 * Horizontal rule.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/rule
 */
final class Rule extends Node
{
    public const string TYPE = 'rule';

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }
}

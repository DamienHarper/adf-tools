<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Node;

/**
 * Content synchronized from another document.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 */
final class SyncBlock extends Node
{
    public const string TYPE = 'syncBlock';

    protected const array ALLOWED_MARKS = [
        Breakout::class,
    ];

    protected const bool REQUIRES_LOCAL_ID = true;

    /**
     * @param string      $resourceId Identifier of the synchronized content
     * @param null|string $localId    Identifier of the node in the document
     */
    public function __construct(
        private readonly string $resourceId,
        ?string $localId = null,
    ) {
        $this->setLocalId($localId);
    }

    public function getResourceId(): string
    {
        return $this->resourceId;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'resourceId' => $this->resourceId,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('resourceId'));
    }
}

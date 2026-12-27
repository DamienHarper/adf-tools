<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Name of a node, for the extensions that read its data.
 */
final class Fragment extends MarkNode
{
    public const string TYPE = 'fragment';

    /**
     * @param string      $localId Identifier of the fragment
     * @param null|string $name    Name of the fragment
     */
    public function __construct(
        private readonly string $localId,
        private readonly ?string $name = null,
    ) {}

    public function getLocalId(): string
    {
        return $this->localId;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'localId' => $this->localId,
            'name' => $this->name,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('localId'), $attributes->string('name'));
    }
}

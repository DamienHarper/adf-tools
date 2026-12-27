<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Extension that reads the data of other nodes.
 */
final class DataConsumer extends MarkNode
{
    public const string TYPE = 'dataConsumer';

    /**
     * @param list<string> $sources Local IDs of the nodes
     */
    public function __construct(
        private readonly array $sources,
    ) {}

    /**
     * @return list<string>
     */
    public function getSources(): array
    {
        return $this->sources;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'sources' => $this->sources,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredStrings('sources'));
    }
}

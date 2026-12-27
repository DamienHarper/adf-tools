<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Enum\SubsupType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\MarkNode;

/**
 * Subscript or superscript.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/subsup
 */
final class Subsup extends MarkNode
{
    public const string TYPE = 'subsup';

    private readonly SubsupType $subType;

    /**
     * @param string|SubsupType $subType Subscript or superscript
     */
    public function __construct(
        string|SubsupType $subType = SubsupType::Sup,
    ) {
        $this->subType = self::toEnum(SubsupType::class, $subType);
    }

    public function getSubType(): SubsupType
    {
        return $this->subType;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'type' => $this->subType,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self($attributes->requiredString('type'));
    }
}

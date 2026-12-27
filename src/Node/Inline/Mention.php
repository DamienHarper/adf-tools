<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Enum\UserType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;

/**
 * Mention of a user.
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mention
 */
final class Mention extends InlineNode
{
    public const string TYPE = 'mention';

    private readonly ?UserType $userType;

    /**
     * @param string               $id          Identifier of the user (Atlassian account ID)
     * @param null|string          $text        Name of the user, with its `@`
     * @param null|string          $accessLevel Access of the user to the document: `NONE`, `SITE`, `APPLICATION` or `CONTAINER`
     * @param null|string|UserType $userType    Type of the user
     */
    public function __construct(
        private readonly string $id,
        private readonly ?string $text = null,
        private readonly ?string $accessLevel = null,
        string|UserType|null $userType = null,
    ) {
        $this->userType = self::toEnum(UserType::class, $userType);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function getAccessLevel(): ?string
    {
        return $this->accessLevel;
    }

    public function getUserType(): ?UserType
    {
        return $this->userType;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'accessLevel' => $this->accessLevel,
            'userType' => $this->userType,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('id'),
            $attributes->string('text'),
            $attributes->string('accessLevel'),
            $attributes->string('userType'),
        );
    }
}

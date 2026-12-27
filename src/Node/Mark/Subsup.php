<?php

declare(strict_types=1);

namespace DH\Adf\Node\Mark;

use DH\Adf\Node\MarkNode;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/subsup
 */
class Subsup extends MarkNode
{
    protected string $type = 'subsup';

    public function __construct(
        private readonly string $subType = 'sup',
    ) {}

    public static function load(array $data): self
    {
        self::checkNodeData(static::class, $data, ['attrs']);
        self::checkRequiredKeys(['type'], $data['attrs']);

        return new self($data['attrs']['type'] ?? 'sup');
    }

    public function getType(): string
    {
        return $this->subType;
    }

    protected function attrs(): array
    {
        return [
            'type' => $this->subType,
        ];
    }
}

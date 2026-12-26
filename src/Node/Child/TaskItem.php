<?php

declare(strict_types=1);

namespace DH\Adf\Node\Child;

use DH\Adf\Builder\InlineNodeBuilder;
use DH\Adf\Builder\TextBuilder;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\InlineNode;
use JsonSerializable;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/taskItem
 */
class TaskItem extends BlockNode implements JsonSerializable
{
    use InlineNodeBuilder;
    use TextBuilder;

    protected string $type = 'taskItem';
    protected array $allowedContentTypes = [
        InlineNode::class,
    ];

    /** @var bool State of Task Item */
    private bool $todo;
    private ?string $localId;

    public function __construct(bool $todo, ?BlockNode $parent = null, ?string $localId = null)
    {
        parent::__construct($parent);
        $this->todo = $todo;
        $this->localId = $localId;
    }

    public static function load(array $data, ?BlockNode $parent = null): self
    {
        self::checkNodeData(static::class, $data, ['attrs']);
        self::checkRequiredKeys(['state'], $data['attrs']); // task item needs state key

        $todo = 'TODO' === $data['attrs']['state'];
        $node = new self($todo, $parent, $data['attrs']['localId'] ?? null);

        $node->loadContent($data);

        return $node;
    }

    public function isOpen(): bool
    {
        return $this->todo;
    }

    public function getLocalId(): ?string
    {
        return $this->localId;
    }

    protected function attrs(): array
    {
        $attrs = parent::attrs();
        // the ADF schema requires a localId, which can be empty
        $attrs['localId'] = $this->localId ?? '';
        $attrs['state'] = $this->todo ? 'TODO' : 'DONE';

        return $attrs;
    }
}

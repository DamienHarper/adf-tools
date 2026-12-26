<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\TaskItemBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\TaskItem;
use JsonSerializable;

class TaskList extends BlockNode implements JsonSerializable
{
    use TaskItemBuilder;
    use TaskListBuilder;

    protected string $type = 'taskList';
    protected array $allowedContentTypes = [
        TaskItem::class,
        self::class,
    ];

    private ?string $localId;

    public function __construct(?BlockNode $parent = null, ?string $localId = null)
    {
        parent::__construct($parent);
        $this->localId = $localId;
    }

    public static function load(array $data, ?BlockNode $parent = null): self
    {
        self::checkNodeData(static::class, $data);

        $node = new self($parent, $data['attrs']['localId'] ?? null);

        $node->loadContent($data);

        return $node;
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

        return $attrs;
    }
}

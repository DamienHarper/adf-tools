<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\TableRowBuilder;
use DH\Adf\Enum\TableDisplayMode;
use DH\Adf\Enum\TableLayout;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Mark\Fragment;
use DH\Adf\Node\Node;

/**
 * Table.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table
 */
final class Table extends BlockNode
{
    use TableRowBuilder;

    public const string TYPE = 'table';

    protected const array ALLOWED_CONTENT = [
        TableRow::class,
    ];

    protected const array ALLOWED_MARKS = [
        Fragment::class,
    ];

    private readonly ?TableLayout $layout;

    private readonly ?TableDisplayMode $displayMode;

    /**
     * @param null|string|TableLayout      $layout                Layout of the table
     * @param null|bool                    $isNumberColumnEnabled Whether the rows are numbered
     * @param null|float|int               $width                 Width of the table, in pixels
     * @param null|string                  $localId               Identifier of the node in the document
     * @param null|string|TableDisplayMode $displayMode           Whether the columns shrink on a narrow screen
     */
    public function __construct(
        string|TableLayout|null $layout = null,
        private readonly ?bool $isNumberColumnEnabled = null,
        private readonly float|int|null $width = null,
        ?string $localId = null,
        string|TableDisplayMode|null $displayMode = null,
    ) {
        $this->layout = self::toEnum(TableLayout::class, $layout);
        $this->displayMode = self::toEnum(TableDisplayMode::class, $displayMode);
        $this->setLocalId($localId);
    }

    public function getLayout(): ?TableLayout
    {
        return $this->layout;
    }

    public function isNumberColumnEnabled(): bool
    {
        return $this->isNumberColumnEnabled ?? false;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    public function getDisplayMode(): ?TableDisplayMode
    {
        return $this->displayMode;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'layout' => $this->layout,
            'isNumberColumnEnabled' => $this->isNumberColumnEnabled,
            'width' => $this->width,
            'displayMode' => $this->displayMode,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('layout'),
            $attributes->bool('isNumberColumnEnabled'),
            $attributes->number('width'),
            displayMode: $attributes->string('displayMode'),
        );
    }
}

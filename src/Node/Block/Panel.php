<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeblockBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\HeadingBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\Extension;
use InvalidArgumentException;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/panel
 */
class Panel extends BlockNode
{
    use BulletListBuilder;
    use CodeblockBuilder;
    use ExtensionBuilder;
    use HeadingBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use TaskListBuilder;

    public const INFO = 'info';
    public const NOTE = 'note';
    public const WARNING = 'warning';
    public const SUCCESS = 'success';
    public const ERROR = 'error';
    public const TIP = 'tip';
    public const CUSTOM = 'custom';

    protected string $type = 'panel';
    protected array $allowedContentTypes = [
        BulletList::class,
        CodeBlock::class,
        Extension::class,
        Heading::class,
        MediaGroup::class,
        MediaSingle::class,
        OrderedList::class,
        Paragraph::class,
        Rule::class,
        TaskList::class,
    ];
    private string $panelType;

    /** @var array<string, string> color and icon of a custom panel */
    private array $customAttrs = [];

    public function __construct(string $type = self::INFO, ?BlockNode $parent = null)
    {
        if (!\in_array($type, [
            self::INFO,
            self::NOTE,
            self::WARNING,
            self::SUCCESS,
            self::ERROR,
            self::TIP,
            self::CUSTOM,
        ], true)) {
            throw new InvalidArgumentException('Invalid panel type');
        }

        parent::__construct($parent);
        $this->panelType = $type;
    }

    public static function load(array $data, ?BlockNode $parent = null): self
    {
        self::checkNodeData(static::class, $data, ['attrs']);
        self::checkRequiredKeys(['panelType'], $data['attrs']);

        $node = new self($data['attrs']['panelType'], $parent);

        $node->customAttrs = array_intersect_key($data['attrs'], array_flip(['panelIcon', 'panelIconId', 'panelIconText', 'panelColor']));

        $node->loadContent($data);

        return $node;
    }

    public function getPanelType(): string
    {
        return $this->panelType;
    }

    protected function attrs(): array
    {
        $attrs = parent::attrs();
        $attrs['panelType'] = $this->panelType;

        return $attrs + $this->customAttrs;
    }
}

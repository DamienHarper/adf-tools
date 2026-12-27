<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\TextBuilder;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\Text;

/**
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/codeBlock
 */
class CodeBlock extends BlockNode implements \JsonSerializable
{
    use TextBuilder;

    protected string $type = 'codeBlock';
    protected array $allowedContentTypes = [
        Text::class,
    ];

    public function __construct(private ?string $language = null, ?BlockNode $parent = null)
    {
        parent::__construct($parent);
    }

    public static function load(array $data, ?BlockNode $parent = null): self
    {
        self::checkNodeData(static::class, $data);

        $node = new self($data['attrs']['language'] ?? null, $parent);

        $node->loadContent($data);

        return $node;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    protected function attrs(): array
    {
        $attrs = parent::attrs();

        if (null !== $this->language) {
            $attrs['language'] = $this->language;
        }

        return $attrs;
    }
}

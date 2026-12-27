<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\TextBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Node;

/**
 * Block of code.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/codeBlock
 */
final class CodeBlock extends BlockNode
{
    use TextBuilder;

    public const string TYPE = 'codeBlock';

    protected const array ALLOWED_CONTENT = [
        Text::class,
    ];

    protected const array ALLOWED_MARKS = [
        Breakout::class,
    ];

    /**
     * @param null|string $language        Language of the code, such as `php`
     * @param null|string $uniqueId        Identifier of the block
     * @param null|bool   $wrap            Whether the long lines are wrapped
     * @param null|bool   $hideLineNumbers Whether the line numbers are hidden
     */
    public function __construct(
        private readonly ?string $language = null,
        private readonly ?string $uniqueId = null,
        private readonly ?bool $wrap = null,
        private readonly ?bool $hideLineNumbers = null,
    ) {}

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function getUniqueId(): ?string
    {
        return $this->uniqueId;
    }

    public function getWrap(): ?bool
    {
        return $this->wrap;
    }

    public function getHideLineNumbers(): ?bool
    {
        return $this->hideLineNumbers;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'language' => $this->language,
            'uniqueId' => $this->uniqueId,
            'wrap' => $this->wrap,
            'hideLineNumbers' => $this->hideLineNumbers,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('language'),
            $attributes->string('uniqueId'),
            $attributes->bool('wrap'),
            $attributes->bool('hideLineNumbers'),
        );
    }
}

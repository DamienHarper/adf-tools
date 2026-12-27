<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\Attributes;
use DH\Adf\Node\InlineNode;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Fragment;

/**
 * Extension (macro) inside a text.
 */
final class InlineExtension extends InlineNode
{
    public const string TYPE = 'inlineExtension';

    protected const array ALLOWED_MARKS = [
        DataConsumer::class,
        Fragment::class,
    ];

    private readonly mixed $parameters;

    /**
     * @param string      $extensionType Type of the extension, such as `com.atlassian.confluence.macro.core`
     * @param string      $extensionKey  Key of the extension, such as `status`
     * @param mixed       $parameters    Parameters of the extension
     * @param null|string $text          Text shown when the extension cannot be
     */
    public function __construct(
        private readonly string $extensionType,
        private readonly string $extensionKey,
        mixed $parameters = null,
        private readonly ?string $text = null,
    ) {
        // an empty array would be serialized as a list
        $this->parameters = [] === $parameters ? null : $parameters;
    }

    public function getExtensionType(): string
    {
        return $this->extensionType;
    }

    public function getExtensionKey(): string
    {
        return $this->extensionKey;
    }

    public function getParameters(): mixed
    {
        return $this->parameters;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'extensionType' => $this->extensionType,
            'extensionKey' => $this->extensionKey,
            'parameters' => $this->parameters,
            'text' => $this->text,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->requiredString('extensionType'),
            $attributes->requiredString('extensionKey'),
            $attributes->get('parameters'),
            $attributes->string('text'),
        );
    }
}

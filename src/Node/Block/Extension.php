<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Enum\ExtensionLayout;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Fragment;
use DH\Adf\Node\Node;

/**
 * Extension (macro) without content.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends Node<TParent>
 */
final class Extension extends Node
{
    public const string TYPE = 'extension';

    protected const array ALLOWED_MARKS = [
        DataConsumer::class,
        Fragment::class,
    ];

    private readonly ?ExtensionLayout $layout;

    private readonly mixed $parameters;

    /**
     * @param null|ExtensionLayout|string $layout        Layout of the extension
     * @param string                      $extensionType Type of the extension, such as `com.atlassian.confluence.macro.core`
     * @param string                      $extensionKey  Key of the extension, such as `toc`
     * @param mixed                       $parameters    Parameters of the extension
     * @param null|string                 $localId       Identifier of the node in the document
     * @param null|string                 $text          Text shown when the extension cannot be
     */
    public function __construct(
        ExtensionLayout|string|null $layout,
        private readonly string $extensionType,
        private readonly string $extensionKey,
        mixed $parameters = null,
        ?string $localId = null,
        private readonly ?string $text = null,
    ) {
        $this->layout = self::toEnum(ExtensionLayout::class, $layout);
        // an empty array would be serialized as a list
        $this->parameters = [] === $parameters ? null : $parameters;
        $this->setLocalId($localId);
    }

    public function getLayout(): ?ExtensionLayout
    {
        return $this->layout;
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
            'layout' => $this->layout,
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
            $attributes->string('layout'),
            $attributes->requiredString('extensionType'),
            $attributes->requiredString('extensionKey'),
            $attributes->get('parameters'),
            text: $attributes->string('text'),
        );
    }
}

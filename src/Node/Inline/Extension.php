<?php

declare(strict_types=1);

namespace DH\Adf\Node\Inline;

use DH\Adf\Node\InlineNode;

class Extension extends InlineNode
{
    protected string $type = 'extension';

    public function __construct(
        private readonly ?string $layout,
        private readonly string $extensionType,
        private readonly string $extensionKey,
        private readonly array $parameters,
        private readonly ?string $localId = null,
    ) {}

    public static function load(array $data): self
    {
        self::checkNodeData(static::class, $data, ['attrs']);
        self::checkRequiredKeys(['extensionType', 'extensionKey'], $data['attrs']);

        return new self(
            $data['attrs']['layout'] ?? null,
            $data['attrs']['extensionType'],
            $data['attrs']['extensionKey'],
            $data['attrs']['parameters'] ?? [],
            $data['attrs']['localId'] ?? null
        );
    }

    protected function attrs(): array
    {
        $attrs = parent::attrs();

        if (null !== $this->layout) {
            $attrs['layout'] = $this->layout;
        }
        $attrs['extensionType'] = $this->extensionType;
        $attrs['extensionKey'] = $this->extensionKey;
        if ($this->parameters) {
            $attrs['parameters'] = $this->parameters;
        }

        if (null !== $this->localId) {
            $attrs['localId'] = $this->localId;
        }

        return $attrs;
    }
}

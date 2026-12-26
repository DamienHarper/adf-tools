<?php

declare(strict_types=1);

namespace DH\Adf\Node;

use InvalidArgumentException;

abstract class BlockNode extends Node
{
    protected array $allowedContentTypes = [];
    protected array $content = [];

    public function jsonSerialize(): array
    {
        $result = parent::jsonSerialize();
        $result['content'] = $this->content;

        return $result;
    }

    public static function load(array $data, ?self $parent = null): self
    {
        self::checkNodeData(static::class, $data);

        $class = Node::NODE_MAPPING[$data['type']];
        $node = new $class($parent);
        \assert($node instanceof self);

        $node->loadContent($data);

        return $node;
    }

    public function getContent(): array
    {
        return $this->content;
    }

    /**
     * @return $this
     */
    public function append(Node ...$nodes): self
    {
        foreach ($nodes as $node) {
            if ($this->isAppendAllowed($node)) {
                $this->content[] = $node;
            } else {
                throw new InvalidArgumentException(
                    \sprintf('Invalid content type "%s" for block node "%s".', $node->getType(), $this->getType())
                );
            }
        }

        return $this;
    }

    protected function loadContent(array $data): void
    {
        foreach ($data['content'] ?? [] as $nodeData) {
            $class = self::getNodeClass($nodeData);

            // the inline nodes have no parent and ignore the second argument
            $this->append($class::load($nodeData, $this)); // @phpstan-ignore-line
        }
    }

    protected function isAppendAllowed(Node $node): bool
    {
        foreach ($this->allowedContentTypes as $allowedContentType) {
            if ($node instanceof $allowedContentType) {
                return true;
            }
        }

        return false;
    }
}

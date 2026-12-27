<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\ExtensionLayout;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Node;

trait ExtensionBuilder
{
    /**
     * Adds an extension (macro) without content.
     *
     * @param null|ExtensionLayout|string $layout        Layout of the extension
     * @param string                      $extensionType Type of the extension, such as `com.atlassian.confluence.macro.core`
     * @param string                      $extensionKey  Key of the extension, such as `toc`
     * @param mixed                       $parameters    Parameters of the extension
     * @param null|string                 $localId       Identifier of the node in the document
     * @param null|string                 $text          Text shown when the extension cannot be
     */
    public function extension(
        ExtensionLayout|string|null $layout,
        string $extensionType,
        string $extensionKey,
        mixed $parameters = null,
        ?string $localId = null,
        ?string $text = null,
    ): static {
        return $this->append(new Extension($layout, $extensionType, $extensionKey, $parameters, $localId, $text));
    }

    abstract public function append(Node ...$nodes): static;
}

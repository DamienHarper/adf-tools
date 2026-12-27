<?php

declare(strict_types=1);

namespace DH\Adf\Node;

/**
 * Mark of a node: formatting of a text, alignment of a paragraph...
 */
abstract class MarkNode extends Element
{
    /**
     * Loads any mark, whatever its type.
     *
     * @param array<array-key, mixed> $data
     *
     * @internal
     */
    public static function loadMark(array $data, bool $strict): self
    {
        $type = self::typeOf($data);
        $class = Schema::MARKS[$type] ?? null;

        if ($strict) {
            return null === $class ? throw new \InvalidArgumentException(\sprintf('Unknown mark type "%s".', $type)) : $class::load($data, true);
        }

        try {
            return null === $class ? UnknownMark::load($data) : $class::load($data);
        } catch (\InvalidArgumentException) {
            return UnknownMark::load($data);
        }
    }
}

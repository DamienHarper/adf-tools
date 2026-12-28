<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

use DH\Adf\Node\Block\Document;

/**
 * Differences between two versions of a document.
 */
final readonly class Diff
{
    /**
     * @param list<Change> $changes
     *
     * @internal use the Differ
     */
    public function __construct(
        private Document $document,
        private array $changes,
    ) {}

    /**
     * Tells whether the two versions are the same.
     */
    public function isEmpty(): bool
    {
        return [] === $this->changes;
    }

    /**
     * Returns the blocks which are not the same, in the order of the document.
     *
     * @return list<Change>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    /**
     * Returns a document with the content of both versions, where what changed has an `Inserted` or a `Deleted` mark. It is
     * made to be exported: Jira and Confluence do not know these marks.
     */
    public function getDocument(): Document
    {
        return $this->document;
    }
}

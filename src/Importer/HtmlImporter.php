<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Node\Block\Document;

/**
 * Turns HTML into a document: the output of a rich text editor, a web page, an email... It reads back what the
 * HtmlExporter writes.
 *
 * What ADF has no node for is left out, but its text stays. What the ADF schema does not allow somewhere, such as a table
 * in a list, is adapted: the document is always valid.
 */
final readonly class HtmlImporter implements ImporterInterface
{
    private HtmlReader $reader;

    /**
     * @param bool                    $includeMedia Whether the images are imported. Otherwise, their alternative text is.
     * @param array<string, \Closure> $readers      Custom readers, by CSS selector:
     *                                              `fn (\Dom\Element $element): null|Node|array`. The node, or the list of
     *                                              nodes, replaces the element; null leaves it to the importer.
     */
    public function __construct(bool $includeMedia = true, array $readers = [])
    {
        $this->reader = new HtmlReader($includeMedia, $readers);
    }

    #[\Override]
    public function import(string $content): Document
    {
        return $this->reader->read($content);
    }
}

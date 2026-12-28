<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Node\Block\Document;
use League\CommonMark\ConverterInterface;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Turns GitHub Flavored Markdown into a document, the HTML it contains included. It reads back what the MarkdownExporter
 * writes. It needs the package league/commonmark.
 *
 * What the ADF schema does not allow somewhere, such as a table in a list, is adapted: the document is always valid.
 */
final readonly class MarkdownImporter implements ImporterInterface
{
    private ConverterInterface $converter;

    private HtmlReader $reader;

    /**
     * @param null|ConverterInterface $converter    Converter of Markdown to HTML, to add extensions or to change its
     *                                              options; GitHub Flavored Markdown by default
     * @param bool                    $includeMedia Whether the images are imported. Otherwise, their alternative text is.
     * @param array<string, \Closure> $readers      Custom readers of the converted HTML, by CSS selector:
     *                                              `fn (\Dom\Element $element): null|Node|array`. The node, or the list of
     *                                              nodes, replaces the element; null leaves it to the importer.
     */
    public function __construct(?ConverterInterface $converter = null, bool $includeMedia = true, array $readers = [])
    {
        if (!interface_exists(ConverterInterface::class)) {
            throw new \LogicException('The Markdown importer needs the package league/commonmark: run "composer require league/commonmark".');
        }

        // the limits protect from a Markdown written to exhaust the parser
        $this->converter = $converter ?? new GithubFlavoredMarkdownConverter(['max_nesting_level' => 100, 'max_delimiters_per_line' => 1_000]);
        $this->reader = new HtmlReader($includeMedia, $readers, true);
    }

    #[\Override]
    public function import(string $content): Document
    {
        $content = mb_scrub($content, 'UTF-8');
        // the HTML does not tell an escaped "[!NOTE]", which is a text, from the marker of an alert
        $content = preg_replace('/^([^\[\n]*>[ \t]*\\\\\[)(?=!\w+\\\?\][ \t]*\\\?\r?$)/m', '$1'.HtmlReader::ESCAPE, $content) ?? $content;

        return $this->reader->read($this->converter->convert($content)->getContent());
    }
}

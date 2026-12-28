<?php

declare(strict_types=1);

namespace DH\Adf\Demo;

use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Block\Document;

/**
 * Turns the JSON pasted in the demo into everything the page shows.
 */
final class Converter
{
    /**
     * @param string $json     Document, or a response of the API of Jira or Confluence that contains some
     * @param bool   $media    Whether to export the images
     * @param bool   $localIds Whether the PHP code has the local identifiers
     *
     * @return array{
     *     documents: int,
     *     html: string,
     *     formattedHtml: string,
     *     highlightedHtml: string,
     *     markdown: string,
     *     text: string,
     *     php: string,
     *     highlightedPhp: string,
     *     omissions: list<string>,
     *     warning: null|string,
     * }
     *
     * @throws \InvalidArgumentException when there is no document in the JSON
     * @throws \JsonException            when the JSON is not valid
     */
    public function convert(string $json, bool $media = false, bool $localIds = false): array
    {
        $documents = $this->findDocuments(json_decode($json, false, 512, JSON_THROW_ON_ERROR));
        $json = $documents[0] ?? throw new \InvalidArgumentException('There is no ADF document in this JSON: a document is an object whose "type" is "doc".');
        $document = Document::fromJson($json);
        $generator = new CodeGenerator($localIds);
        $php = $generator->generate($document);
        $html = new HtmlExporter(includeMedia: $media)->export($document);
        $formatter = new HtmlFormatter();
        $formattedHtml = $formatter->format($html);

        return [
            'documents' => \count($documents),
            'html' => $html,
            'formattedHtml' => $formattedHtml,
            'highlightedHtml' => $formatter->highlight($formattedHtml),
            'markdown' => new MarkdownExporter(includeMedia: $media)->export($document),
            'text' => new PlainTextExporter()->export($document),
            'php' => $php,
            'highlightedPhp' => $this->highlight($php),
            'omissions' => $generator->getOmissions(),
            'warning' => $this->check($json),
        ];
    }

    /**
     * Returns what the strict mode refuses in a document, if anything.
     */
    private function check(string $json): ?string
    {
        try {
            Document::fromJson($json, strict: true);
        } catch (\InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    /**
     * Finds the documents of a value: itself, the descriptions and the comments of a Jira issue, the body of a Confluence
     * page, which is JSON in a string...
     *
     * @return list<string> JSON of the documents
     */
    private function findDocuments(mixed $value): array
    {
        if (\is_string($value) && str_starts_with($value, '{') && json_validate($value)) {
            $value = json_decode($value);
        }

        if ($value instanceof \stdClass && 'doc' === ($value->type ?? null)) {
            return [json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)];
        }

        if (!$value instanceof \stdClass && !\is_array($value)) {
            return [];
        }

        return array_merge(...array_map($this->findDocuments(...), array_values((array) $value)));
    }

    private function highlight(string $php): string
    {
        // the page gives their values to these properties
        foreach (['comment', 'default', 'html', 'keyword', 'string'] as $token) {
            ini_set('highlight.'.$token, 'var(--php-'.$token.')');
        }

        return highlight_string($php, true);
    }
}

<?php

declare(strict_types=1);

namespace DH\Adf\Exporter;

use DH\Adf\Node\Block\MediaGroup;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Element;
use DH\Adf\Node\Inline\MediaInline;
use DH\Adf\Node\MarkNode;
use DH\Adf\Node\Node;

/**
 * Base of the exporters: walks through a document and applies the custom renderers.
 */
abstract class AbstractExporter implements ExporterInterface
{
    /**
     * URL schemes allowed in the exported links and images: the ones the Atlassian editor allows. A URL without scheme
     * (relative, anchor) is allowed too.
     *
     * @see https://unpkg.com/@atlaskit/adf-schema/dist/esm/utils/is-safe-url.js
     */
    private const array SAFE_URL_SCHEMES = [
        'http', 'https', 'ftp', 'ftps', 'gopher', 'integrity', 'file', 'smb', 'dynamicsnav', 'jamfselfservice', 'mailto',
        'skype', 'callto', 'facetime', 'git', 'irc', 'irc6', 'news', 'nntp', 'feed', 'cvs', 'svn', 'mvn', 'ssh', 'scp',
        'sftp', 'itms', 'notes', 'hipchat', 'sourcetree', 'urn', 'tel', 'xmpp', 'telnet', 'vnc', 'rdp', 'whatsapp',
        'slack', 'sip', 'sips', 'magnet',
    ];

    /**
     * @param bool                                   $includeMedia whether the media are exported
     * @param null|\Closure                          $mediaUrl     returns the URL of a media hosted by Atlassian, which its
     *                                                             document does not have, or null to leave it out:
     *                                                             `fn (Media|MediaInline $media): ?string`
     * @param array<class-string<Element>, \Closure> $renderers    Custom renderers, by class of node or of mark:
     *                                                             `fn (Node $node, string $content, ExporterInterface $exporter): string`.
     *                                                             The content is the exported one, and the result is written
     *                                                             as is: escape the values of the node.
     */
    public function __construct(
        private readonly bool $includeMedia = false,
        private readonly ?\Closure $mediaUrl = null,
        private readonly array $renderers = [],
    ) {}

    /**
     * Exports a node which is a part of the document, with its marks.
     */
    protected function render(Node $node): string
    {
        if (!$this->includeMedia && ($node instanceof MediaSingle || $node instanceof MediaGroup || $node instanceof Media || $node instanceof MediaInline)) {
            return '';
        }

        return $this->renderWithContent($node, $node instanceof BlockNode ? $this->renderContent($node) : '');
    }

    /**
     * Exports the children of a node.
     */
    protected function renderContent(BlockNode $node): string
    {
        return implode('', array_map($this->render(...), $node->getContent()));
    }

    /**
     * Exports a node whose children are already exported.
     */
    protected function renderWithContent(Node $node, string $content): string
    {
        $output = $this->renderCustom($node, $content) ?? $this->renderNode($node, $content);

        return '' === $output ? '' : $this->renderMarks($node->getMarks(), $output, $node);
    }

    /**
     * @param list<MarkNode> $marks
     */
    protected function renderMarks(array $marks, string $content, Node $node): string
    {
        foreach ($marks as $mark) {
            $content = $this->renderCustom($mark, $content) ?? $this->renderMark($mark, $content, $node);
        }

        return $content;
    }

    abstract protected function renderNode(Node $node, string $content): string;

    /**
     * Applies a mark of a node to its exported content.
     */
    abstract protected function renderMark(MarkNode $mark, string $content, Node $node): string;

    /**
     * Returns the URL of a media, or null when it is unknown or not safe.
     */
    protected function getMediaUrl(Media|MediaInline $media): ?string
    {
        $url = $media instanceof Media ? $media->getUrl() : null;

        if (null === $url && $this->mediaUrl instanceof \Closure) {
            $url = ($this->mediaUrl)($media);
        }

        return \is_string($url) && self::isSafeUrl($url) ? $url : null;
    }

    /**
     * Tells whether a URL can be exported: a "javascript:" URL, for example, would run a script.
     */
    protected static function isSafeUrl(string $url): bool
    {
        // browsers ignore the control characters and the spaces around and inside the scheme
        $url = (string) preg_replace('/[\x00-\x20]+/', '', $url);

        if (1 !== preg_match('/^([^\/?#:]*):/', $url, $matches)) {
            return true;
        }

        return \in_array(mb_strtolower($matches[1]), self::SAFE_URL_SCHEMES, true);
    }

    private function renderCustom(Element $element, string $content): ?string
    {
        $renderer = $this->renderers[$element::class] ?? null;

        if (null === $renderer) {
            return null;
        }

        $output = $renderer($element, $content, $this);

        return \is_string($output) ? $output : throw new \UnexpectedValueException(\sprintf('The renderer of "%s" has to return a string.', $element::class));
    }
}
